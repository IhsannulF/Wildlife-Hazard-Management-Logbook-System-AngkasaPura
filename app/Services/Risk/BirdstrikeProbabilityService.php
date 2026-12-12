<?php

namespace App\Services\Risk;

use App\Http\Controllers\Admin\StatistikController;
use App\Models\CuacaSnapshot;
use App\Models\DetailSatwa;
use App\Models\GridCell;
use App\Models\KepadatanPenerbangan;
use App\Models\PrediksiRisikoSlot;
use App\Models\TindakanPengusiran;
use App\Services\Weather\WeatherSnapshotService;
use App\Support\GridCode;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Peluang bird strike 0–1 per (slot 30 menit, grid, runway) dengan rumus baseline logistik Pak Bagus
 * (PRD v2.1 §7.2–7.3). Deterministik: input sama selalu menghasilkan peluang sama; tanpa Gemini.
 *
 * Semua waktu lapangan (jam laporan, waktu pengusiran, snapshot cuaca) adalah waktu lokal bandara tanpa zona.
 */
class BirdstrikeProbabilityService
{
    public const CATEGORY_LOW = 'rendah';

    public const CATEGORY_MEDIUM = 'sedang';

    public const CATEGORY_HIGH = 'tinggi';

    /**
     * @var array<string, string>
     */
    public const CATEGORY_LABELS = [
        self::CATEGORY_LOW => 'Rendah',
        self::CATEGORY_MEDIUM => 'Sedang',
        self::CATEGORY_HIGH => 'Tinggi',
    ];

    /**
     * Aksi per kategori (§7.3, kerangka Pak Bagus).
     *
     * @var array<string, string>
     */
    public const CATEGORY_ACTIONS = [
        self::CATEGORY_LOW => 'Patroli rutin.',
        self::CATEGORY_MEDIUM => 'Vehicle sweep RWY/RESA dan pengusiran ringan.',
        self::CATEGORY_HIGH => 'Koordinasi ATC untuk runway inspection; tunda 5–10 menit bila kawanan aktif; pyro/laser terarah.',
    ];

    /**
     * Variabel rumus dan labelnya untuk panel faktor penyumbang.
     *
     * @var array<string, string>
     */
    public const VARIABLE_LABELS = [
        'konstanta' => 'Konstanta (β₀)',
        'hujan' => 'Hujan ringan–sedang',
        'angin' => 'Angin silang RWY 10/28',
        'traffic' => 'Traffic pesawat',
        'kawanan' => 'Kawanan burung 30 menit terakhir',
        'pengusiran' => 'Pengusiran 30 menit terakhir',
        'jam' => 'Jam aktif burung',
    ];

    public const WEATHER_SNAPSHOT = 'Snapshot Open-Meteo';

    public const WEATHER_FORECAST = 'Prakiraan Open-Meteo';

    public const WEATHER_MISSING = 'Tidak tersedia (netral)';

    /**
     * Pergerakan per jam yang sudah dihitung pada satu kali predict(), kunci "Y-m-d H".
     *
     * @var array<string, float>
     */
    private array $trafficCache = [];

    public function __construct(private WeatherSnapshotService $weather) {}

    /**
     * logit, peluang, kategori, dan kontribusi β·x tiap variabel dari nilai x.
     *
     * @param  array{hujan: float, angin: float, traffic: float, kawanan: float, pengusiran: float, jam: float}  $x
     * @return array{logit: float, peluang: float, kategori: string, kontribusi: array<string, float>}
     */
    public static function evaluate(array $x): array
    {
        $beta = config('whms_risk.peluang.beta');
        $contributions = ['konstanta' => (float) $beta['konstanta']];

        foreach (array_keys(self::VARIABLE_LABELS) as $name) {
            if ($name !== 'konstanta') {
                $contributions[$name] = round((float) $beta[$name] * (float) $x[$name], 4);
            }
        }

        $logit = array_sum($contributions);
        $probability = 1 / (1 + exp(-$logit));

        return [
            'logit' => round($logit, 4),
            'peluang' => round($probability, 4),
            'kategori' => self::categorize($probability),
            'kontribusi' => $contributions,
        ];
    }

    /**
     * < 0,10 Rendah; 0,10–0,25 Sedang; > 0,25 Tinggi.
     */
    public static function categorize(float $probability): string
    {
        $thresholds = config('whms_risk.peluang.ambang');

        return match (true) {
            $probability > $thresholds['tinggi'] => self::CATEGORY_HIGH,
            $probability >= $thresholds['sedang'] => self::CATEGORY_MEDIUM,
            default => self::CATEGORY_LOW,
        };
    }

    /**
     * x_hujan: 1 bila hujan ringan–sedang; hujan lebat dan data kosong bernilai 0.
     */
    public static function rainIndicator(?float $rainMillimeters): float
    {
        $config = config('whms_risk.peluang');

        return $rainMillimeters !== null
            && $rainMillimeters >= $config['hujan_min_mm']
            && $rainMillimeters <= $config['hujan_maks_mm'] ? 1.0 : 0.0;
    }

    public static function isActiveHour(int $hour): bool
    {
        foreach (config('whms_risk.peluang.jam_aktif') as [$start, $end]) {
            if ($hour >= $start && $hour < $end) {
                return true;
            }
        }

        return false;
    }

    /**
     * Hitung peluang semua grid untuk slot sekarang sampai horizon ke depan, relatif terhadap waktu acuan.
     * `$withForecast` menghubungi Open-Meteo bila cache prakiraan kosong; tanpa itu hanya cache yang dibaca.
     * `$slotCount` membatasi jumlah slot yang dihitung (uji balik cukup slot sekarang).
     *
     * @return array{waktu_acuan: string, slot: list<string>, baris: list<array<string, mixed>>}
     */
    public function predict(?CarbonInterface $reference = null, bool $withForecast = false, ?int $slotCount = null): array
    {
        $timezone = config('whms_risk.zona_waktu');
        $config = config('whms_risk.peluang');
        $now = $reference
            ? CarbonImmutable::parse($reference->format('Y-m-d H:i:s'), $timezone)
            : CarbonImmutable::now($timezone)->startOfMinute();

        $slotMinutes = (int) $config['slot_menit'];
        $firstSlot = $now->setTime($now->hour, intdiv($now->minute, $slotMinutes) * $slotMinutes);
        $lastSlotIndex = $slotCount !== null ? max(0, $slotCount - 1) : intdiv((int) $config['horizon_jam'] * 60, $slotMinutes);
        $slots = collect(range(0, $lastSlotIndex))
            ->map(fn (int $index): CarbonImmutable => $firstSlot->addMinutes($index * $slotMinutes));

        $this->trafficCache = [];
        $cells = GridCell::query()->get()->keyBy('grid');
        $flockScores = $this->recentFlockScores($now, $cells);
        $dispersals = $this->recentDispersals($now);
        $snapshot = $this->recentSnapshot($now);
        $forecast = $this->weather->hourlyForecast($withForecast);

        $rows = [];
        foreach ($slots as $index => $slotStart) {
            // Slot sekarang memakai waktu acuan; slot berikutnya memakai awal slot (30 menit sebelumnya = jendela pengusiran).
            $slotReference = $index === 0 ? $now : $slotStart;
            $weather = $this->weatherFor($slotStart, $index === 0 ? $snapshot : null, $forecast);
            $decay = 0.5 ** ($now->diffInMinutes($slotReference) / (float) $config['waktu_paruh_kawanan_menit']);
            $shared = [
                'hujan' => self::rainIndicator($weather['hujan_mm']),
                'angin' => round(($weather['angin_silang_kt'] ?? 0.0) / $config['pembagi_angin_kt'], 4),
                'traffic' => round($this->trafficFor($slotStart) / $config['pembagi_traffic'], 4),
                'jam' => self::isActiveHour($slotStart->hour) ? 1.0 : 0.0,
            ];

            foreach ($cells as $grid => $cell) {
                $x = [
                    ...$shared,
                    'kawanan' => round(log(1 + ($flockScores[$grid] ?? 0.0) * $decay), 4),
                    'pengusiran' => $this->hasDispersal($dispersals[$grid] ?? [], $slotReference, $now) ? 1.0 : 0.0,
                ];

                $rows[] = [
                    'slot_mulai' => $slotStart->format('Y-m-d H:i:s'),
                    'grid' => $grid,
                    'runway' => $cell->runway_terdekat,
                    ...self::evaluate($x),
                    'variabel' => $x,
                    'sumber_cuaca' => $weather['sumber'],
                ];
            }
        }

        return [
            'waktu_acuan' => $now->format('Y-m-d H:i:s'),
            'slot' => $slots->map(fn (CarbonImmutable $slot): string => $slot->format('Y-m-d H:i:s'))->all(),
            'baris' => $rows,
        ];
    }

    /**
     * Hitung pada waktu sekarang dan ganti isi cache `prediksi_risiko_slot` (FR-2.3).
     */
    public function refresh(bool $withForecast = false): int
    {
        $result = $this->predict(null, $withForecast);
        $computedAt = CarbonImmutable::now(config('whms_risk.zona_waktu'))->format('Y-m-d H:i:s');

        $records = array_map(fn (array $row): array => [
            'dihitung_pada' => $computedAt,
            'waktu_acuan' => $result['waktu_acuan'],
            'slot_mulai' => $row['slot_mulai'],
            'grid' => $row['grid'],
            'runway' => $row['runway'],
            'logit' => $row['logit'],
            'peluang' => $row['peluang'],
            'kategori' => $row['kategori'],
            'variabel' => json_encode($row['variabel']),
            'kontribusi' => json_encode($row['kontribusi']),
            'sumber_cuaca' => $row['sumber_cuaca'],
        ], $result['baris']);

        DB::transaction(function () use ($records): void {
            PrediksiRisikoSlot::query()->delete();
            foreach (array_chunk($records, 500) as $chunk) {
                PrediksiRisikoSlot::query()->insert($chunk);
            }
        });

        return count($records);
    }

    /**
     * Hitung ulang setelah laporan atau tindakan pengusiran tersimpan. Kegagalan dicatat ke log dan
     * tidak boleh menggagalkan penyimpanan data lapangan.
     */
    public function refreshQuietly(): void
    {
        try {
            $this->refresh();
        } catch (Throwable $e) {
            Log::warning('Perhitungan ulang peluang bird strike gagal', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Hasil tersimpan terakhir dalam bentuk yang sama dengan predict(), atau null bila belum pernah dihitung.
     *
     * @return array{waktu_acuan: string, dihitung_pada: string, slot: list<string>, baris: list<array<string, mixed>>}|null
     */
    public function latest(): ?array
    {
        $records = PrediksiRisikoSlot::query()->orderBy('slot_mulai')->orderBy('grid')->get();
        if ($records->isEmpty()) {
            return null;
        }

        $first = $records->first();

        return [
            'waktu_acuan' => $first->waktu_acuan->format('Y-m-d H:i:s'),
            'dihitung_pada' => $first->dihitung_pada->format('Y-m-d H:i:s'),
            'slot' => $records->pluck('slot_mulai')->map(fn ($slot): string => $slot->format('Y-m-d H:i:s'))->unique()->values()->all(),
            'baris' => $records->map(fn (PrediksiRisikoSlot $record): array => [
                'slot_mulai' => $record->slot_mulai->format('Y-m-d H:i:s'),
                'grid' => $record->grid,
                'runway' => $record->runway,
                'logit' => $record->logit,
                'peluang' => $record->peluang,
                'kategori' => $record->kategori,
                'kontribusi' => $record->kontribusi,
                'variabel' => $record->variabel,
                'sumber_cuaca' => $record->sumber_cuaca,
            ])->all(),
        ];
    }

    /**
     * S_30m per grid: Σ ekor × W_jarak × W_spesies dari temuan burung dalam jendela sebelum waktu acuan.
     *
     * @param  Collection<string, GridCell>  $cells
     * @return array<string, float>
     */
    private function recentFlockScores(CarbonImmutable $now, Collection $cells): array
    {
        $from = $now->subMinutes((int) config('whms_risk.peluang.jendela_menit'));

        $observations = DetailSatwa::query()
            ->join('laporan', 'laporan.id', '=', 'detail_satwa.laporan_id')
            ->whereBetween('laporan.tanggal', [$from->toDateString(), $now->toDateString()])
            ->whereNotNull('laporan.jam')
            ->where('detail_satwa.jumlah', '>', 0)
            ->toBase()
            ->get(['detail_satwa.nama_satwa', 'detail_satwa.jumlah', 'detail_satwa.grid', 'laporan.grid_lokasi', 'laporan.tanggal', 'laporan.jam']);

        $scores = [];
        foreach ($observations as $observation) {
            $seenAt = CarbonImmutable::parse(substr((string) $observation->tanggal, 0, 10).' '.$observation->jam, config('whms_risk.zona_waktu'));
            $grid = (string) GridCode::normalize($observation->grid ?: $observation->grid_lokasi);
            $cell = $cells->get($grid);

            if ($cell === null || $seenAt->lte($from) || $seenAt->gt($now) || ! StatistikController::isBirdSpecies($observation->nama_satwa)) {
                continue;
            }

            $scores[$grid] = ($scores[$grid] ?? 0.0)
                + (int) $observation->jumlah * GridRiskService::speciesWeight($observation->nama_satwa) * GridRiskService::distanceWeight($cell);
        }

        return $scores;
    }

    /**
     * Waktu tindakan pengusiran per grid dalam jendela sebelum waktu acuan.
     *
     * @return array<string, list<CarbonImmutable>>
     */
    private function recentDispersals(CarbonImmutable $now): array
    {
        $from = $now->subMinutes((int) config('whms_risk.peluang.jendela_menit'));

        return TindakanPengusiran::query()
            ->where('waktu', '>', $from->format('Y-m-d H:i:s'))
            ->where('waktu', '<=', $now->format('Y-m-d H:i:s'))
            ->get(['grid', 'waktu'])
            ->groupBy(fn (TindakanPengusiran $action): string => (string) GridCode::normalize($action->grid))
            ->map(fn (Collection $actions): array => $actions
                ->map(fn (TindakanPengusiran $action): CarbonImmutable => CarbonImmutable::parse($action->waktu->format('Y-m-d H:i:s'), config('whms_risk.zona_waktu')))
                ->all())
            ->all();
    }

    /**
     * x_pengusiran slot: ada tindakan dalam 30 menit sebelum acuan slot (tindakan setelah waktu acuan belum diketahui).
     *
     * @param  list<CarbonImmutable>  $actions
     */
    private function hasDispersal(array $actions, CarbonImmutable $slotReference, CarbonImmutable $now): bool
    {
        $from = $slotReference->subMinutes((int) config('whms_risk.peluang.jendela_menit'));

        foreach ($actions as $actionAt) {
            if ($actionAt->gt($from) && $actionAt->lte($slotReference) && $actionAt->lte($now)) {
                return true;
            }
        }

        return false;
    }

    private function recentSnapshot(CarbonImmutable $now): ?CuacaSnapshot
    {
        return CuacaSnapshot::query()
            ->where('waktu', '<=', $now->format('Y-m-d H:i:s'))
            ->where('waktu', '>=', $now->subMinutes((int) config('whms_risk.peluang.umur_snapshot_cuaca_menit'))->format('Y-m-d H:i:s'))
            ->latest('waktu')
            ->first();
    }

    /**
     * Cuaca slot: snapshot terkini untuk slot sekarang, lalu prakiraan per jam, selain itu netral.
     *
     * @param  array<string, array{hujan_mm: float|null, angin_silang_kt: float|null}>  $forecast
     * @return array{hujan_mm: float|null, angin_silang_kt: float|null, sumber: string}
     */
    private function weatherFor(CarbonImmutable $slotStart, ?CuacaSnapshot $snapshot, array $forecast): array
    {
        if ($snapshot !== null) {
            return ['hujan_mm' => $snapshot->hujan_mm, 'angin_silang_kt' => $snapshot->angin_silang_kt, 'sumber' => self::WEATHER_SNAPSHOT];
        }

        $hour = $forecast[$slotStart->format('Y-m-d H')] ?? null;
        if ($hour !== null) {
            return [...$hour, 'sumber' => self::WEATHER_FORECAST];
        }

        return ['hujan_mm' => null, 'angin_silang_kt' => null, 'sumber' => self::WEATHER_MISSING];
    }

    /**
     * Pergerakan per jam: data jam itu bila ada, selain itu rata-rata jam yang sama pada beberapa minggu
     * terakhir yang memiliki data (data traffic bisa tertinggal dari tanggal sekarang).
     */
    private function trafficFor(CarbonImmutable $slotStart): float
    {
        return $this->trafficCache[$slotStart->format('Y-m-d H')] ??= (function () use ($slotStart): float {
            $actual = KepadatanPenerbangan::query()
                ->whereDate('tanggal', $slotStart->toDateString())
                ->where('jam', $slotStart->hour)
                ->value('jumlah_pergerakan');
            if ($actual !== null) {
                return (float) $actual;
            }

            $latestDate = KepadatanPenerbangan::query()->whereDate('tanggal', '<=', $slotStart->toDateString())->max('tanggal');
            if ($latestDate === null) {
                return 0.0;
            }

            $latest = CarbonImmutable::parse($latestDate);

            return (float) KepadatanPenerbangan::query()
                ->whereBetween('tanggal', [$latest->subDays(7 * (int) config('whms_risk.peluang.traffic_minggu') - 1)->toDateString(), $latest->toDateString()])
                ->where('jam', $slotStart->hour)
                ->avg('jumlah_pergerakan');
        })();
    }
}
