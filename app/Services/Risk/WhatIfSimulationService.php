<?php

namespace App\Services\Risk;

use Carbon\CarbonInterface;

/**
 * Simulasi What-If indeks risiko satwa (silabus SIE): skor matriks WHMP 5×5 bila ukuran tubuh, ukuran kawanan,
 * atau lama penundaan potong rumput diubah. Hanya menghitung; tidak ada yang disimpan.
 *
 * @phpstan-import-type Penilaian from WhmpRiskMatrixService
 *
 * @phpstan-type Skenario array{kemungkinan: int, dampak: int, skor: int, kelas: string, massa: int|null, kawanan: int|null, dampak_dari_skenario: bool, kenaikan_kemungkinan: int, tunda_minggu: int}
 * @phpstan-type TitikProyeksi array{minggu: int, kemungkinan: int, skor: int, kelas: string}
 */
class WhatIfSimulationService
{
    /**
     * Nilai massa tubuh Tabel 2.7 dengan contoh satwa dari config/whmp.php.
     *
     * @var array<int, string>
     */
    public const MASS_OPTIONS = [
        2 => '2 · kecil (pipit, layang-layang, walet)',
        4 => '4 · sedang kecil (jalak, kerak)',
        8 => '8 · sedang, 201–1.000 g (merpati, elang tikus)',
        16 => '16 · besar (camar)',
        32 => '32 · sangat besar (anjing, sanca)',
    ];

    /**
     * Nilai ukuran kawanan Tabel 2.8 dengan contoh satwa dari config/whmp.php.
     *
     * @var array<int, string>
     */
    public const FLOCK_OPTIONS = [
        1 => '1 · soliter (elang tikus, sanca)',
        2 => '2 · kelompok kecil (merpati, camar)',
        4 => '4 · kawanan besar (jalak, kerak)',
    ];

    public function __construct(private WhmpRiskMatrixService $matrix) {}

    /**
     * @return array{dasar: Penilaian, skenario: Skenario, proyeksi: list<TitikProyeksi>}
     */
    public function simulate(string $speciesName, ?int $mass, ?int $flock, int $delayWeeks, ?CarbonInterface $date = null): array
    {
        $base = $this->matrix->assess($speciesName, $date);

        $impactFromScenario = $mass !== null || $flock !== null;
        $impact = $base['dampak'];
        if ($impactFromScenario) {
            [$knownMass, $knownFlock] = WhmpRiskMatrixService::massAndFlock($speciesName) ?? config('whmp.massa_kawanan_bawaan');
            $mass ??= $knownMass;
            $flock ??= $knownFlock;
            $impact = WhmpRiskMatrixService::impactFromMassAndFlock($mass, $flock);
        }

        $likelihood = self::likelihoodAfterDelay($base['kemungkinan'], $delayWeeks);
        $score = WhmpRiskMatrixService::score($likelihood, $impact);

        $projection = [];
        foreach (range(0, self::maxDelayWeeks()) as $week) {
            $weekLikelihood = self::likelihoodAfterDelay($base['kemungkinan'], $week);
            $weekScore = WhmpRiskMatrixService::score($weekLikelihood, $impact);
            $projection[] = [
                'minggu' => $week,
                'kemungkinan' => $weekLikelihood,
                'skor' => $weekScore,
                'kelas' => WhmpRiskMatrixService::classify($weekScore),
            ];
        }

        return [
            'dasar' => $base,
            'skenario' => [
                'kemungkinan' => $likelihood,
                'dampak' => $impact,
                'skor' => $score,
                'kelas' => WhmpRiskMatrixService::classify($score),
                'massa' => $impactFromScenario ? $mass : null,
                'kawanan' => $impactFromScenario ? $flock : null,
                'dampak_dari_skenario' => $impactFromScenario,
                'kenaikan_kemungkinan' => $likelihood - $base['kemungkinan'],
                'tunda_minggu' => $delayWeeks,
            ],
            'proyeksi' => $projection,
        ];
    }

    /**
     * Kemungkinan naik satu tingkat tiap kelipatan minggu penundaan yang diatur di config, maksimal 5.
     */
    public static function likelihoodAfterDelay(int $likelihood, int $delayWeeks): int
    {
        $weeksPerLevel = max(1, (int) config('whms_risk.simulasi.minggu_per_tingkat_kemungkinan'));

        return min(5, $likelihood + intdiv(max(0, $delayWeeks), $weeksPerLevel));
    }

    public static function maxDelayWeeks(): int
    {
        return (int) config('whms_risk.simulasi.maks_minggu_tunda');
    }
}
