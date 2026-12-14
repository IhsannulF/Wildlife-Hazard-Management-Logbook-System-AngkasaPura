<?php

namespace App\Services\Risk;

use App\Models\Mitigasi;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Status penanganan grid (PRD v2.1 FR-7.2) dan efektivitas mitigasi: ekor burung
 * beberapa hari sebelum dibanding sesudah tanggal pelaksanaan (FR-7.3).
 */
class MitigationService
{
    public const WINDOW_DAYS = 7;

    public const STATUS_OPEN = 'belum';

    public const STATUS_HANDLED = 'ditangani';

    public const STATUS_RECURRED = 'muncul_lagi';

    /**
     * @var array<string, string>
     */
    public const STATUS_LABELS = [
        self::STATUS_OPEN => 'Belum ditangani',
        self::STATUS_HANDLED => 'Ditangani',
        self::STATUS_RECURRED => 'Muncul lagi',
    ];

    public function __construct(private GridRiskService $gridRisk) {}

    /**
     * "Ditangani" bila ada mitigasi berhasil selesai dan belum ada temuan burung di hari-hari sesudahnya.
     *
     * @param  list<string>  $grids
     * @return array<string, string>
     */
    public function gridStatuses(array $grids): array
    {
        $handledSince = [];
        foreach (Mitigasi::query()->where('hasil', Mitigasi::HASIL_SELESAI)->orderBy('tanggal')->get() as $mitigation) {
            foreach ($mitigation->cakupan_grid as $grid) {
                $handledSince[$grid] = $mitigation->tanggal->toDateString();
            }
        }

        $relevant = array_intersect_key($handledSince, array_flip($grids));
        $observations = $relevant === []
            ? collect()
            : $this->gridRisk->birdObservations(CarbonImmutable::parse(min($relevant)), null)->groupBy('grid');

        $statuses = [];
        foreach ($grids as $grid) {
            $since = $handledSince[$grid] ?? null;
            $statuses[$grid] = match (true) {
                $since === null => self::STATUS_OPEN,
                $observations->get($grid, collect())->contains(fn (array $row): bool => $row['tanggal'] > $since) => self::STATUS_RECURRED,
                default => self::STATUS_HANDLED,
            };
        }

        return $statuses;
    }

    /**
     * Perbandingan sebelum–sesudah tiap mitigasi; hari pelaksanaan tidak dihitung.
     * "menunggu" sampai jendela sesudah genap, "data_kurang" bila salah satu sisi tanpa pengamatan.
     *
     * @param  Collection<int, Mitigasi>  $mitigations
     * @return array<int, array{status: string, sebelum_ekor: int, sebelum_pengamatan: int, sesudah_ekor: int, sesudah_pengamatan: int, perubahan_persen: int|null}>
     */
    public function effectiveness(Collection $mitigations): array
    {
        if ($mitigations->isEmpty()) {
            return [];
        }

        $dates = $mitigations->map(fn (Mitigasi $mitigation): string => $mitigation->tanggal->toDateString());
        $observations = $this->gridRisk->birdObservations(
            CarbonImmutable::parse($dates->min())->subDays(self::WINDOW_DAYS),
            CarbonImmutable::parse($dates->max())->addDays(self::WINDOW_DAYS),
        );
        $today = CarbonImmutable::now(config('whms_risk.zona_waktu'))->toDateString();

        return $mitigations->mapWithKeys(function (Mitigasi $mitigation) use ($observations, $today): array {
            $date = CarbonImmutable::parse($mitigation->tanggal->toDateString());
            $rows = $observations->whereIn('grid', $mitigation->cakupan_grid);
            $before = $rows->whereBetween('tanggal', [$date->subDays(self::WINDOW_DAYS)->toDateString(), $date->subDay()->toDateString()]);
            $lastDay = $date->addDays(self::WINDOW_DAYS)->toDateString();
            $after = $rows->whereBetween('tanggal', [$date->addDay()->toDateString(), $lastDay]);

            $status = match (true) {
                $today <= $lastDay => 'menunggu',
                $before->isEmpty() || $after->isEmpty() => 'data_kurang',
                default => 'terukur',
            };
            $beforeBirds = (int) $before->sum('jumlah');
            $afterBirds = (int) $after->sum('jumlah');

            return [$mitigation->id => [
                'status' => $status,
                'sebelum_ekor' => $beforeBirds,
                'sebelum_pengamatan' => $before->count(),
                'sesudah_ekor' => $afterBirds,
                'sesudah_pengamatan' => $after->count(),
                'perubahan_persen' => $status === 'terukur' && $beforeBirds > 0
                    ? (int) round(($afterBirds - $beforeBirds) / $beforeBirds * 100)
                    : null,
            ]];
        })->all();
    }

    /**
     * Kalimat ringkas hasil efektivitas untuk tabel admin dan panel peta.
     *
     * @param  array{status: string, sebelum_ekor: int, sebelum_pengamatan: int, sesudah_ekor: int, sesudah_pengamatan: int, perubahan_persen: int|null}  $result
     */
    public static function describe(array $result): string
    {
        $average = fn (int $birds, int $count): string => $count === 0 ? '0' : number_format($birds / $count, 1, ',', '.');
        $numbers = sprintf(
            '%d → %d ekor (rata-rata %s → %s per pengamatan)',
            $result['sebelum_ekor'],
            $result['sesudah_ekor'],
            $average($result['sebelum_ekor'], $result['sebelum_pengamatan']),
            $average($result['sesudah_ekor'], $result['sesudah_pengamatan']),
        );

        return match ($result['status']) {
            'menunggu' => 'Menunggu: '.self::WINDOW_DAYS.' hari sesudah belum genap',
            'data_kurang' => 'Data tidak cukup: '.$numbers,
            default => ($result['perubahan_persen'] > 0 ? '+' : '').$result['perubahan_persen'].'% · '.$numbers,
        };
    }

    /**
     * Status dan riwayat tiap grid yang pernah dimitigasi, terbaru lebih dulu.
     *
     * @return array<string, array{status: string, label: string, riwayat: list<array{tanggal: string, jenis: string, hasil: string, petugas: string, efektivitas: string}>}>
     */
    public function historiesByGrid(): array
    {
        $mitigations = Mitigasi::query()->latest('tanggal')->latest('id')->get();
        $results = $this->effectiveness($mitigations);

        $histories = [];
        foreach ($mitigations as $mitigation) {
            foreach ($mitigation->cakupan_grid as $grid) {
                $histories[$grid][] = [
                    'tanggal' => $mitigation->tanggal->translatedFormat('d M Y'),
                    'jenis' => Mitigasi::JENIS[$mitigation->jenis],
                    'hasil' => Mitigasi::HASIL[$mitigation->hasil],
                    'petugas' => $mitigation->petugas,
                    'efektivitas' => self::describe($results[$mitigation->id]),
                ];
            }
        }

        $statuses = $this->gridStatuses(array_keys($histories));

        return collect($histories)->map(fn (array $history, string $grid): array => [
            'status' => $statuses[$grid],
            'label' => self::STATUS_LABELS[$statuses[$grid]],
            'riwayat' => $history,
        ])->all();
    }
}
