<?php

namespace App\Support;

/**
 * Geometri sel gridmap A–L × 1–29 terhadap runway 10/28 (PRD v2.1 FR-1.1).
 * Koordinat dalam meter: x ke timur dari tepi kiri kolom 1, y ke selatan dari tepi atas baris A.
 */
class AirportGridGeometry
{
    public const ROWS = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L'];

    public const COLUMNS = 29;

    /** Meter per derajat lintang dan bujur di sekitar lintang 7,38° S. */
    private const METERS_PER_DEGREE = ['lat' => 110592.0, 'lng' => 110403.0];

    /**
     * Kode grid dari koordinat GPS (FR-0.8); null bila di luar gridmap.
     */
    public static function gridFromGps(float $lat, float $lng): ?string
    {
        $transform = self::gpsTransform();
        $position = fn (array $factors): int => (int) floor($factors[0] + $factors[1] * $lat + $factors[2] * $lng);

        return GridCode::fromCell($position($transform['baris']), $position($transform['kolom']));
    }

    /**
     * Koefisien [konstanta, × lat, × lng] yang memetakan GPS ke posisi sel (0 = tepi kiri kolom 1 / tepi atas baris A).
     * Gridmap diputar mengikuti arah runway, jadi kotak batas lintang–bujur biasa tidak berlaku.
     *
     * @return array{kolom: array{0: float, 1: float, 2: float}, baris: array{0: float, 1: float, 2: float}}
     */
    public static function gpsTransform(): array
    {
        $origin = config('whms_risk.runway.threshold.10');
        $end = config('whms_risk.runway.threshold.28');
        $east = ($end['lng'] - $origin['lng']) * self::METERS_PER_DEGREE['lng'];
        $north = ($end['lat'] - $origin['lat']) * self::METERS_PER_DEGREE['lat'];
        $length = hypot($east, $north);

        // Searah runway = kolom bertambah; tegak lurus ke kanan (selatan) = baris bertambah.
        $factors = function (float $start, float $cellSize, float $perEast, float $perNorth) use ($origin): array {
            $byLat = $perNorth * self::METERS_PER_DEGREE['lat'] / $cellSize;
            $byLng = $perEast * self::METERS_PER_DEGREE['lng'] / $cellSize;

            return [$start - $byLat * $origin['lat'] - $byLng * $origin['lng'], $byLat, $byLng];
        };

        return [
            'kolom' => $factors((float) config('whms_risk.runway.mulai_kolom'), (float) config('whms_risk.grid.lebar_sel_m'), $east / $length, $north / $length),
            'baris' => $factors((float) config('whms_risk.runway.garis_tengah_baris'), (float) config('whms_risk.grid.tinggi_sel_m'), $north / $length, -$east / $length),
        ];
    }

    /**
     * Atribut semua 348 sel untuk mengisi tabel `grid_cell`.
     *
     * @return list<array{grid: string, baris: string, kolom: int, zona: string, jarak_runway_m: int, di_approach: bool, runway_terdekat: string}>
     */
    public static function cells(): array
    {
        $cells = [];

        foreach (self::ROWS as $row) {
            for ($column = 1; $column <= self::COLUMNS; $column++) {
                $cells[] = self::cell($row, $column);
            }
        }

        return $cells;
    }

    /**
     * @return array{grid: string, baris: string, kolom: int, zona: string, jarak_runway_m: int, di_approach: bool, runway_terdekat: string}
     */
    public static function cell(string $row, int $column): array
    {
        [$x, $y] = self::cellCenter($row, $column);
        [$runwayStartX, $runwayEndX, $centerlineY] = self::runwayLine();

        $alongOutside = max($runwayStartX - $x, 0, $x - $runwayEndX);
        $lateral = abs($y - $centerlineY);
        $approach = config('whms_risk.zonasi.approach');

        return [
            'grid' => $row.'-'.$column,
            'baris' => $row,
            'kolom' => $column,
            'zona' => self::zone($row, $column),
            'jarak_runway_m' => (int) round(hypot($alongOutside, $lateral)),
            'di_approach' => $alongOutside > 0 && $lateral <= $approach['setengah_lebar_m'] + $approach['divergensi'] * $alongOutside,
            // RWY 10 menghadap timur: ujung barat adalah threshold 10, ujung timur threshold 28.
            'runway_terdekat' => $x <= ($runwayStartX + $runwayEndX) / 2 ? '10' : '28',
        ];
    }

    /**
     * Zona mengikuti pembagian gridmap yang sudah ada: G–H di bentang runway, E–F taxiway, D dan J apron.
     */
    public static function zone(string $row, int $column): string
    {
        [$x] = self::cellCenter($row, $column);
        [$runwayStartX, $runwayEndX] = self::runwayLine();
        $isRunwaySpan = $x >= $runwayStartX && $x <= $runwayEndX;

        return match (true) {
            in_array($row, ['G', 'H'], true) && $isRunwaySpan => 'runway',
            in_array($row, ['E', 'F'], true) => 'taxiway',
            in_array($row, ['D', 'J'], true) => 'apron',
            default => 'perimeter',
        };
    }

    /**
     * @return array{0: float, 1: float}
     */
    private static function cellCenter(string $row, int $column): array
    {
        $rowIndex = array_search($row, self::ROWS, true);

        return [
            ($column - 0.5) * (float) config('whms_risk.grid.lebar_sel_m'),
            ($rowIndex + 0.5) * (float) config('whms_risk.grid.tinggi_sel_m'),
        ];
    }

    /**
     * @return array{0: float, 1: float, 2: float} x awal, x akhir, y garis tengah
     */
    private static function runwayLine(): array
    {
        $startX = (float) config('whms_risk.runway.mulai_kolom') * (float) config('whms_risk.grid.lebar_sel_m');

        return [
            $startX,
            $startX + (float) config('whms_risk.runway.panjang_m'),
            (float) config('whms_risk.runway.garis_tengah_baris') * (float) config('whms_risk.grid.tinggi_sel_m'),
        ];
    }
}
