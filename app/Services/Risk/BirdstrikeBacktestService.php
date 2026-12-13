<?php

namespace App\Services\Risk;

use App\Models\HistoriBirdstrike;
use App\Support\GridCode;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Uji balik bulanan peluang bird strike (PRD v2.1 FR-2.8). Memutar ulang rumus pada data tersimpan
 * (laporan, pengusiran, snapshot cuaca, traffic) dan membandingkannya dengan kejadian aktual:
 *  - persentase kejadian yang grid-nya ada di 10% grid teratas pada slot kejadian,
 *  - median jeda dari alarm Tinggi pertama sampai kejadian,
 *  - alarm palsu per jam.
 *
 * Prakiraan cuaca masa lalu tidak tersimpan, sehingga slot dihitung dari snapshot cuaca bila ada
 * dan netral bila tidak. Hasil jadi pesimistis pada jam tanpa snapshot.
 */
class BirdstrikeBacktestService
{
    /**
     * Alarm dianggap benar bila kejadian di grid yang sama terjadi dalam jendela ini sesudahnya.
     */
    private const ALARM_WINDOW_MINUTES = 180;

    private const TOP_FRACTION = 0.10;

    public function __construct(private BirdstrikeProbabilityService $probability) {}

    /**
     * `$stepMinutes` adalah selang replay sebulan untuk menghitung alarm palsu (15–1440 menit);
     * peringkat dan jeda alarm per kejadian selalu dihitung per slot.
     *
     * @return array{
     *     bulan: string,
     *     langkah_menit: int,
     *     jumlah_kejadian: int,
     *     kejadian_diuji: int,
     *     kejadian_dilewati: int,
     *     kejadian_top10: int,
     *     persen_top10: float|null,
     *     kejadian_terdeteksi: int,
     *     median_jeda_menit: float|null,
     *     alarm_palsu: int,
     *     jam_diuji: float,
     *     alarm_palsu_per_jam: float|null,
     *     dihitung_pada: string,
     * }
     */
    public function run(CarbonInterface $month, int $stepMinutes = 60): array
    {
        $timezone = config('whms_risk.zona_waktu');
        $start = CarbonImmutable::parse($month->format('Y-m-01 00:00:00'), $timezone);
        $end = $start->addMonth();
        $stepMinutes = min(1440, max(15, $stepMinutes));
        $threshold = (float) config('whms_risk.peluang.ambang.tinggi');

        $events = $this->events($start, $end);
        $testable = $events->filter(fn (array $event): bool => $event['grid'] !== null)->values();

        $cache = [];
        $stateAt = function (CarbonImmutable $time) use (&$cache): array {
            $key = $time->format('Y-m-d H:i');

            return $cache[$key] ??= $this->currentSlotProbabilities($time);
        };

        $top10 = 0;
        $leads = [];
        foreach ($testable as $event) {
            if ($this->isInTopFraction($stateAt($event['waktu']), $event['grid'])) {
                $top10++;
            }

            $lead = $this->leadMinutes($event, $stateAt, $threshold);
            if ($lead !== null) {
                $leads[] = $lead;
            }
        }

        [$falseAlarms, $hours] = $this->falseAlarms($start, $end, $stepMinutes, $threshold, $stateAt, $testable);

        return [
            'bulan' => $start->format('Y-m'),
            'langkah_menit' => $stepMinutes,
            'jumlah_kejadian' => $events->count(),
            'kejadian_diuji' => $testable->count(),
            'kejadian_dilewati' => $events->count() - $testable->count(),
            'kejadian_top10' => $top10,
            'persen_top10' => $testable->isEmpty() ? null : round($top10 / $testable->count() * 100, 1),
            'kejadian_terdeteksi' => count($leads),
            'median_jeda_menit' => $leads === [] ? null : $this->median($leads),
            'alarm_palsu' => $falseAlarms,
            'jam_diuji' => round($hours, 1),
            'alarm_palsu_per_jam' => $hours > 0 ? round($falseAlarms / $hours, 3) : null,
            'dihitung_pada' => CarbonImmutable::now($timezone)->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Kejadian bulan itu dengan waktu lengkap; grid dinormalkan, null bila tidak dicatat.
     *
     * @return Collection<int, array{waktu: CarbonImmutable, grid: string|null}>
     */
    private function events(CarbonImmutable $start, CarbonImmutable $end): Collection
    {
        return HistoriBirdstrike::query()
            ->whereBetween('tanggal_kejadian', [$start->toDateString(), $end->subDay()->toDateString()])
            ->get()
            ->map(function (HistoriBirdstrike $event): array {
                $grid = GridCode::normalize($event->grid);
                $time = $event->jam_kejadian ?: '00:00:00';

                return [
                    'waktu' => CarbonImmutable::parse($event->tanggal_kejadian->format('Y-m-d').' '.$time, config('whms_risk.zona_waktu')),
                    'grid' => $event->grid && $event->jam_kejadian ? $grid : null,
                ];
            });
    }

    /**
     * Peluang tiap grid pada slot sekarang untuk waktu acuan tertentu.
     *
     * @return array<string, float>
     */
    private function currentSlotProbabilities(CarbonImmutable $time): array
    {
        $result = $this->probability->predict($time, slotCount: 1);

        return collect($result['baris'])->pluck('peluang', 'grid')->map(fn ($value): float => (float) $value)->all();
    }

    /**
     * Peringkat rata-rata grid kejadian (seri dibagi dua) harus berada dalam 10% teratas.
     *
     * @param  array<string, float>  $state
     */
    private function isInTopFraction(array $state, string $grid): bool
    {
        if (! array_key_exists($grid, $state) || $state === []) {
            return false;
        }

        $value = $state[$grid];
        $greater = count(array_filter($state, fn (float $other): bool => $other > $value));
        $equal = count(array_filter($state, fn (float $other): bool => $other === $value));
        $averageRank = $greater + ($equal + 1) / 2;

        return $averageRank <= max(1, ceil(count($state) * self::TOP_FRACTION));
    }

    /**
     * Menit dari alarm Tinggi pertama di grid kejadian (dalam 3 jam sebelumnya) sampai kejadian; null bila tidak ada alarm.
     * Dipindai tiap awal slot, ditambah waktu kejadian itu sendiri.
     *
     * @param  array{waktu: CarbonImmutable, grid: string|null}  $event
     * @param  callable(CarbonImmutable): array<string, float>  $stateAt
     */
    private function leadMinutes(array $event, callable $stateAt, float $threshold): ?int
    {
        $slotMinutes = (int) config('whms_risk.peluang.slot_menit');
        $windowStart = $event['waktu']->subMinutes(self::ALARM_WINDOW_MINUTES);

        $times = [];
        for ($time = $this->floorToSlot($windowStart)->addMinutes($slotMinutes); $time->lt($event['waktu']); $time = $time->addMinutes($slotMinutes)) {
            $times[] = $time;
        }
        $times[] = $event['waktu'];

        foreach ($times as $time) {
            if (($stateAt($time)[$event['grid']] ?? 0.0) > $threshold) {
                return (int) $time->diffInMinutes($event['waktu']);
            }
        }

        return null;
    }

    /**
     * Alarm baru (grid naik melewati ambang Tinggi) tanpa kejadian di grid itu dalam 3 jam sesudahnya.
     *
     * @param  callable(CarbonImmutable): array<string, float>  $stateAt
     * @param  Collection<int, array{waktu: CarbonImmutable, grid: string|null}>  $events
     * @return array{0: int, 1: float}
     */
    private function falseAlarms(CarbonImmutable $start, CarbonImmutable $end, int $stepMinutes, float $threshold, callable $stateAt, Collection $events): array
    {
        $falseAlarms = 0;
        $steps = 0;
        $previousHigh = [];

        for ($time = $start; $time->lt($end); $time = $time->addMinutes($stepMinutes)) {
            $high = array_keys(array_filter($stateAt($time), fn (float $value): bool => $value > $threshold));

            foreach (array_diff($high, $previousHigh) as $grid) {
                $hasEvent = $events->contains(fn (array $event): bool => $event['grid'] === $grid
                    && $event['waktu']->gte($time)
                    && $event['waktu']->lte($time->addMinutes(self::ALARM_WINDOW_MINUTES)));

                if (! $hasEvent) {
                    $falseAlarms++;
                }
            }

            $previousHigh = $high;
            $steps++;
        }

        return [$falseAlarms, $steps * $stepMinutes / 60];
    }

    private function floorToSlot(CarbonImmutable $time): CarbonImmutable
    {
        $slotMinutes = (int) config('whms_risk.peluang.slot_menit');

        return $time->setTime($time->hour, intdiv($time->minute, $slotMinutes) * $slotMinutes);
    }

    /**
     * @param  list<int|float>  $values
     */
    private function median(array $values): float
    {
        sort($values);
        $middle = intdiv(count($values), 2);

        return (float) (count($values) % 2 === 0 ? ($values[$middle - 1] + $values[$middle]) / 2 : $values[$middle]);
    }
}
