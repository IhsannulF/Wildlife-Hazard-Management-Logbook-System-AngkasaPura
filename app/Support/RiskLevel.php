<?php

namespace App\Support;

/**
 * Label, skala, dan warna kelas risiko laporan. Kode WHMP (low–high, skor 1–25) dan kode matriks lama
 * (rendah–kritis, skor 1–12) sengaja berbeda agar laporan lama tetap terbaca apa adanya.
 */
class RiskLevel
{
    public const WHMP_LEVELS = ['high', 'moderate_to_high', 'moderate', 'low_to_moderate', 'low'];

    public const LEGACY_LEVELS = ['kritis', 'tinggi', 'sedang', 'rendah'];

    /** Urutan penanganan di antrean verifikasi untuk kedua matriks. */
    private const PRIORITIES = [
        1 => ['high', 'kritis'],
        2 => ['moderate_to_high', 'tinggi'],
        3 => ['moderate', 'sedang'],
        4 => ['low_to_moderate'],
    ];

    public static function isWhmp(?string $level): bool
    {
        return in_array($level, self::WHMP_LEVELS, true);
    }

    public static function label(?string $level): string
    {
        return match ($level) {
            'high' => 'High',
            'moderate_to_high' => 'Moderate to High',
            'moderate' => 'Moderate',
            'low_to_moderate' => 'Low to Moderate',
            'low' => 'Low',
            'kritis' => 'Kritis',
            'tinggi' => 'Tinggi',
            'sedang' => 'Sedang',
            default => 'Rendah',
        };
    }

    public static function maxScore(?string $level): int
    {
        return self::isWhmp($level) ? 25 : 12;
    }

    public static function matrixName(?string $level): string
    {
        return self::isWhmp($level) ? 'WHMP Juanda 2025' : 'ICAO Doc 9137 (matriks lama)';
    }

    /**
     * Dua kelas teratas pada masing-masing matriks.
     */
    public static function isHighPriority(?string $level): bool
    {
        return in_array($level, [...self::PRIORITIES[1], ...self::PRIORITIES[2]], true);
    }

    public static function badgeClass(?string $level): string
    {
        return match ($level) {
            'high', 'kritis' => 'font-extrabold bg-rose-600 text-white shadow-xs ring-2 ring-rose-300 animate-pulse',
            'moderate_to_high', 'tinggi' => 'font-extrabold bg-amber-600 text-white shadow-xs ring-1 ring-amber-300',
            'moderate', 'sedang' => 'font-bold bg-amber-100 text-amber-900 border border-amber-300',
            'low_to_moderate' => 'font-bold bg-emerald-100 text-emerald-800 border border-emerald-300',
            'low' => 'font-bold bg-emerald-50 text-emerald-800 border border-emerald-200',
            default => 'font-bold bg-emerald-100 text-emerald-800 border border-emerald-300',
        };
    }

    /**
     * Warna untuk dokumen PDF.
     *
     * @return array{bg: string, border: string, text: string, badge_bg: string}
     */
    public static function pdfStyle(?string $level): array
    {
        return match ($level) {
            'high', 'kritis' => ['bg' => '#fff1f2', 'border' => '#e11d48', 'text' => '#9f1239', 'badge_bg' => '#be123c'],
            'moderate_to_high', 'tinggi' => ['bg' => '#fffbeb', 'border' => '#d97706', 'text' => '#92400e', 'badge_bg' => '#d97706'],
            'moderate', 'sedang' => ['bg' => '#fefce8', 'border' => '#ca8a04', 'text' => '#854d0e', 'badge_bg' => '#a16207'],
            'low_to_moderate' => ['bg' => '#f7fee7', 'border' => '#65a30d', 'text' => '#3f6212', 'badge_bg' => '#4d7c0f'],
            default => ['bg' => '#ecfdf5', 'border' => '#16a34a', 'text' => '#166534', 'badge_bg' => '#15803d'],
        };
    }

    /**
     * Ekspresi SQL urutan prioritas kolom `risk_level`; 1 = paling mendesak.
     */
    public static function prioritySql(): string
    {
        $cases = '';
        foreach (self::PRIORITIES as $priority => $levels) {
            $cases .= sprintf(" WHEN risk_level IN ('%s') THEN %d", implode("', '", $levels), $priority);
        }

        return "CASE{$cases} ELSE 5 END";
    }

    /**
     * Ekspresi SQL skor sebagai persen dari skor maksimum matriksnya, agar kedua skala bisa dirata-ratakan.
     */
    public static function scorePercentSql(): string
    {
        return sprintf(
            "risk_score * 100 / CASE WHEN risk_level IN ('%s') THEN 25 ELSE 12 END",
            implode("', '", self::WHMP_LEVELS)
        );
    }
}
