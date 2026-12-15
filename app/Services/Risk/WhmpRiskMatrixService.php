<?php

namespace App\Services\Risk;

use App\Models\DetailSatwa;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Matriks risiko satwa liar WHMP Juanda 2025 (Tabel 2.5–2.11). Nilai resmi Tabel 2.11 dipakai lebih dulu;
 * satwa di luar tabel dihitung dari massa × kawanan dan jumlah hari teramati.
 *
 * @phpstan-type Penilaian array{satwa: string, kemungkinan: int, dampak: int, skor: int, kelas: string, sumber: string}
 */
class WhmpRiskMatrixService
{
    public const SOURCE_TABLE = 'tabel';

    public const SOURCE_GROUP = 'kelompok';

    public const SOURCE_ESTIMATE = 'estimasi';

    public const SOURCE_LABELS = [
        self::SOURCE_TABLE => 'WHMP Tabel 2.11',
        self::SOURCE_GROUP => 'WHMP Tabel 2.11, nilai kelompok',
        self::SOURCE_ESTIMATE => 'Estimasi massa × kawanan',
    ];

    /**
     * @var array<string, int>
     */
    private array $observedDaysCache = [];

    /**
     * Kolom risiko laporan; satu laporan memakai satwa dengan skor tertinggi.
     *
     * @param  list<string>  $speciesNames
     * @return array{risk_score: int, risk_level: string, risk_matrix: string, risk_detail: Penilaian|null}
     */
    public function reportAttributes(array $speciesNames, ?CarbonInterface $date = null): array
    {
        $highest = null;
        foreach (array_unique(array_filter(array_map(trim(...), $speciesNames))) as $name) {
            $assessment = $this->assess($name, $date);
            if ($highest === null || $assessment['skor'] > $highest['skor']) {
                $highest = $assessment;
            }
        }

        $score = $highest['skor'] ?? self::score(1, 1);

        return [
            'risk_score' => $score,
            'risk_level' => $highest['kelas'] ?? self::classify($score),
            'risk_matrix' => config('whmp.versi'),
            'risk_detail' => $highest,
        ];
    }

    /**
     * @return Penilaian
     */
    public function assess(string $speciesName, ?CarbonInterface $date = null): array
    {
        [$source, $values] = self::lookup($speciesName);

        [$likelihood, $impact] = $source === self::SOURCE_ESTIMATE
            ? [self::likelihoodFromDays($this->observedDays($speciesName, $date)), self::impactFromMassAndFlock(...$values)]
            : $values;

        $score = self::score($likelihood, $impact);

        return [
            'satwa' => $speciesName,
            'kemungkinan' => $likelihood,
            'dampak' => $impact,
            'skor' => $score,
            'kelas' => self::classify($score),
            'sumber' => $source,
        ];
    }

    public static function score(int $likelihood, int $impact): int
    {
        return config('whmp.matriks')[$likelihood][$impact];
    }

    public static function classify(int $score): string
    {
        foreach (config('whmp.batas_kelas') as $level => $maximum) {
            if ($score <= $maximum) {
                return $level;
            }
        }

        return 'high';
    }

    public static function likelihoodFromDays(int $days): int
    {
        return self::levelFor($days, config('whmp.batas_hari_teramati'));
    }

    /**
     * Nilai [massa, kawanan] Tabel 2.7–2.8 untuk satwa di luar Tabel 2.11 (nilai bawaan bila tidak dikenali);
     * null untuk satwa Tabel 2.11, yang di dokumen hanya punya nilai kemungkinan dan dampak.
     *
     * @return array{0: int, 1: int}|null
     */
    public static function massAndFlock(string $speciesName): ?array
    {
        [$source, $values] = self::lookup($speciesName);

        return $source === self::SOURCE_ESTIMATE ? $values : null;
    }

    public static function impactFromMassAndFlock(int $mass, int $flock): int
    {
        return self::levelFor($mass * $flock, config('whmp.batas_massa_kawanan'));
    }

    /**
     * @param  array<int, int>  $limits
     */
    private static function levelFor(int $value, array $limits): int
    {
        foreach ($limits as $level => $maximum) {
            if ($value <= $maximum) {
                return $level;
            }
        }

        return 5;
    }

    /**
     * Cari kata kunci terpanjang yang cocok per kata, mis. "elang tikus" menang atas "tikus"
     * dan "kera" tidak cocok dengan "kerak".
     *
     * @return array{0: string, 1: array{0: int, 1: int}}
     */
    private static function lookup(string $speciesName): array
    {
        $name = ' '.trim((string) preg_replace('/[^a-z]+/', ' ', mb_strtolower($speciesName))).' ';
        $match = [self::SOURCE_ESTIMATE, config('whmp.massa_kawanan_bawaan')];
        $matchedLength = 0;

        $lists = [
            self::SOURCE_TABLE => config('whmp.spesies'),
            self::SOURCE_GROUP => config('whmp.kelompok'),
            self::SOURCE_ESTIMATE => config('whmp.massa_kawanan'),
        ];
        foreach ($lists as $source => $entries) {
            foreach ($entries as $keyword => $values) {
                if (strlen($keyword) > $matchedLength && str_contains($name, " {$keyword} ")) {
                    $match = [$source, $values];
                    $matchedLength = strlen($keyword);
                }
            }
        }

        return $match;
    }

    /**
     * Jumlah hari satwa teramati dalam 12 bulan sampai tanggal penilaian (hari itu dihitung satu); data demo diabaikan.
     */
    private function observedDays(string $speciesName, ?CarbonInterface $date): int
    {
        $until = CarbonImmutable::parse(($date ?? now(config('whms_risk.zona_waktu')))->toDateString());

        return $this->observedDaysCache[mb_strtolower($speciesName).'|'.$until->toDateString()] ??= 1 + DetailSatwa::query()
            ->join('laporan', 'detail_satwa.laporan_id', '=', 'laporan.id')
            ->where('detail_satwa.nama_satwa', $speciesName)
            ->where('laporan.tanggal', '>', $until->subYear()->toDateString())
            ->where('laporan.tanggal', '<', $until->toDateString())
            ->whereNull('laporan.extra_data->data_demo')
            ->distinct()
            ->count('laporan.tanggal');
    }
}
