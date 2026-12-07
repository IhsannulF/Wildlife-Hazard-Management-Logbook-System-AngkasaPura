<?php

namespace App\Services\Risk;

use App\Models\TitikPengamatan;
use App\Support\GridCode;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Titik pengamatan P1–P9 (PRD v2.1 F3): titik terdekat dari sebuah grid dan urutan prioritas
 * kunjungan menurut skor zonasi tertinggi di cakupan tiap titik.
 */
class ObservationPointService
{
    public function __construct(private GridRiskService $gridRisk) {}

    /**
     * Titik aktif untuk sebuah grid: titik yang mencakup grid itu, atau titik yang pusatnya paling dekat.
     * Bila beberapa titik mencakup grid yang sama, dipilih yang pusatnya paling dekat lalu urutan terkecil.
     */
    public function nearestFor(?string $grid): ?TitikPengamatan
    {
        $grid = GridCode::normalize($grid);
        if (! GridCode::isValid($grid)) {
            return null;
        }

        $points = TitikPengamatan::query()->aktif()->orderBy('urutan')->get();
        $covering = $points->filter(fn (TitikPengamatan $point): bool => $point->covers($grid));

        return ($covering->isNotEmpty() ? $covering : $points)
            ->sortBy([
                fn (TitikPengamatan $a, TitikPengamatan $b): int => (GridCode::cellDistance($grid, $a->grid) ?? INF) <=> (GridCode::cellDistance($grid, $b->grid) ?? INF),
                fn (TitikPengamatan $a, TitikPengamatan $b): int => $a->urutan <=> $b->urutan,
            ])
            ->first();
    }

    /**
     * Prioritas titik aktif dari skor zonasi: kelas dan skor tertinggi di cakupan, lalu total ekor.
     * Titik tanpa temuan burung di cakupannya berada di akhir dengan kelas null.
     *
     * @param  array<string, array{skor: float, kelas: string, total_ekor: int, pengamatan: int}>  $scores  hasil GridRiskService::scores()
     * @return list<array{titik: TitikPengamatan, kelas: string|null, skor: float|null, grid_terburuk: string|null, total_ekor: int, pengamatan: int, peringkat: int}>
     */
    public function priorities(array $scores): array
    {
        return TitikPengamatan::query()->aktif()->orderBy('urutan')->get()
            ->map(function (TitikPengamatan $point) use ($scores): array {
                $covered = collect($point->cakupan_grid)->map(fn (string $grid): ?array => $scores[$grid] ?? null)->filter();
                $worst = $covered->sortByDesc('skor')->first();

                return [
                    'titik' => $point,
                    'kelas' => $worst['kelas'] ?? null,
                    'skor' => $worst['skor'] ?? null,
                    'grid_terburuk' => $worst['grid'] ?? null,
                    'total_ekor' => (int) $covered->sum('total_ekor'),
                    'pengamatan' => (int) $covered->sum('pengamatan'),
                ];
            })
            ->sortBy([
                fn (array $a, array $b): int => ($b['skor'] ?? -1) <=> ($a['skor'] ?? -1),
                fn (array $a, array $b): int => $b['total_ekor'] <=> $a['total_ekor'],
                fn (array $a, array $b): int => $a['titik']->urutan <=> $b['titik']->urutan,
            ])
            ->values()
            ->map(fn (array $row, int $index): array => [...$row, 'peringkat' => $index + 1])
            ->all();
    }

    /**
     * Daftar "Kunjungi hari ini": prioritas titik dari temuan burung beberapa hari terakhir.
     *
     * @return list<array{titik: TitikPengamatan, kelas: string|null, skor: float|null, grid_terburuk: string|null, total_ekor: int, pengamatan: int, peringkat: int}>
     */
    public function visitToday(): array
    {
        $today = CarbonImmutable::now(config('whms_risk.zona_waktu'));
        $from = $today->subDays((int) config('whms_risk.titik_pengamatan.jendela_hari') - 1)->startOfDay();

        return $this->priorities($this->gridRisk->scores($from, $today));
    }

    /**
     * Grid dengan skor zonasi tertinggi (titik kumpul burung paling berisiko).
     *
     * @param  array<string, array<string, mixed>>  $scores  hasil GridRiskService::scores()
     * @return list<array<string, mixed>>
     */
    public static function hotspots(array $scores, int $limit = 10): array
    {
        return self::rankedGrids($scores)->sortByDesc('skor')->take($limit)->values()->all();
    }

    /**
     * Grid terpantau (ada temuan burung) dengan skor zonasi terendah.
     *
     * @param  array<string, array<string, mixed>>  $scores  hasil GridRiskService::scores()
     * @return list<array<string, mixed>>
     */
    public static function coldspots(array $scores, int $limit = 5): array
    {
        return self::rankedGrids($scores)->sortBy('skor')->take($limit)->values()->all();
    }

    /**
     * Urutan stabil (kode grid) agar grid berskor sama selalu tampil dalam urutan yang sama.
     *
     * @param  array<string, array<string, mixed>>  $scores
     * @return Collection<int, array<string, mixed>>
     */
    private static function rankedGrids(array $scores): Collection
    {
        return collect($scores)->sortKeys(SORT_NATURAL)->values();
    }
}
