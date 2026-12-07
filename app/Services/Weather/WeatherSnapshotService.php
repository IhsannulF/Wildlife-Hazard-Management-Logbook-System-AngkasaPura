<?php

namespace App\Services\Weather;

use App\Models\CuacaSnapshot;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Mengambil kondisi cuaca terkini bandara dari Open-Meteo dan menyimpannya sebagai snapshot 15 menit
 * (PRD v2.1 FR-0.5). Nilai yang tidak dikirim API disimpan null, bukan diisi angka perkiraan.
 */
class WeatherSnapshotService
{
    public const SOURCE = 'Open-Meteo';

    public const FORECAST_CACHE_KEY = 'whms_risk_prakiraan_cuaca_per_jam';

    private const CURRENT_VARIABLES = [
        'temperature_2m',
        'relative_humidity_2m',
        'precipitation',
        'weather_code',
        'cloud_cover',
        'wind_speed_10m',
        'wind_direction_10m',
        'wind_gusts_10m',
        'visibility',
    ];

    /**
     * Ambil cuaca terkini dan simpan; snapshot untuk waktu yang sama diperbarui, bukan diduplikasi.
     *
     * @throws RuntimeException bila Open-Meteo gagal dihubungi atau responsnya tidak lengkap
     */
    public function capture(): CuacaSnapshot
    {
        $response = Http::connectTimeout(5)
            ->timeout(10)
            ->retry([500, 2000])
            ->get(config('whms_risk.cuaca.url'), [
                'latitude' => config('whms_ai.airport.lat'),
                'longitude' => config('whms_ai.airport.lng'),
                'current' => implode(',', self::CURRENT_VARIABLES),
                'wind_speed_unit' => 'kn',
                'timezone' => config('whms_risk.zona_waktu'),
            ]);

        $current = $response->json('current');
        if (! is_array($current) || empty($current['time'])) {
            throw new RuntimeException('Respons Open-Meteo tidak memuat data cuaca terkini.');
        }

        $attributes = $this->mapCurrent($current);

        return CuacaSnapshot::updateOrCreate(['waktu' => $attributes['waktu']], $attributes);
    }

    /**
     * Prakiraan per jam untuk slot prediksi ke depan, kunci "Y-m-d H" (WIB). Disimpan di cache agar perhitungan
     * setelah laporan disimpan tidak perlu menghubungi Open-Meteo; `$fetch = false` hanya membaca cache.
     * Kegagalan API menghasilkan array kosong (variabel cuaca netral), tidak pernah angka perkiraan.
     *
     * @return array<string, array{hujan_mm: float|null, angin_silang_kt: float|null}>
     */
    public function hourlyForecast(bool $fetch = true): array
    {
        $cached = Cache::get(self::FORECAST_CACHE_KEY);
        if (is_array($cached) || ! $fetch) {
            return is_array($cached) ? $cached : [];
        }

        try {
            $hourly = Http::connectTimeout(5)
                ->timeout(10)
                ->get(config('whms_risk.cuaca.url'), [
                    'latitude' => config('whms_ai.airport.lat'),
                    'longitude' => config('whms_ai.airport.lng'),
                    'hourly' => 'precipitation,wind_speed_10m,wind_direction_10m',
                    'wind_speed_unit' => 'kn',
                    'forecast_days' => 2,
                    'timezone' => config('whms_risk.zona_waktu'),
                ])
                ->throw()
                ->json('hourly');
        } catch (Throwable $e) {
            Log::warning('Prakiraan cuaca Open-Meteo gagal', ['error' => $e->getMessage()]);

            return [];
        }

        $forecast = [];
        foreach ((array) ($hourly['time'] ?? []) as $index => $time) {
            $speed = $hourly['wind_speed_10m'][$index] ?? null;
            $direction = $hourly['wind_direction_10m'][$index] ?? null;
            $rain = $hourly['precipitation'][$index] ?? null;

            $forecast[Carbon::parse($time)->format('Y-m-d H')] = [
                'hujan_mm' => is_numeric($rain) ? (float) $rain : null,
                'angin_silang_kt' => self::crosswindKnots(
                    is_numeric($speed) ? (float) $speed : null,
                    is_numeric($direction) ? (int) round((float) $direction) : null,
                    (int) config('whms_risk.runway.heading_derajat')
                ),
            ];
        }

        if ($forecast !== []) {
            Cache::put(self::FORECAST_CACHE_KEY, $forecast, now()->addMinutes(30));
        }

        return $forecast;
    }

    /**
     * Komponen angin tegak lurus landasan (knot). Arah angin adalah arah datangnya angin.
     */
    public static function crosswindKnots(?float $speedKnots, ?int $directionDegrees, int $runwayHeadingDegrees): ?float
    {
        if ($speedKnots === null || $directionDegrees === null) {
            return null;
        }

        $angle = deg2rad($directionDegrees - $runwayHeadingDegrees);

        return round(abs($speedKnots * sin($angle)), 1);
    }

    /**
     * @param  array<string, mixed>  $current
     * @return array<string, mixed>
     */
    private function mapCurrent(array $current): array
    {
        $number = fn (string $key): ?float => isset($current[$key]) && is_numeric($current[$key]) ? (float) $current[$key] : null;
        $integer = fn (string $key): ?int => ($value = $number($key)) === null ? null : (int) round($value);

        $windSpeed = $number('wind_speed_10m');
        $windDirection = $integer('wind_direction_10m');
        $visibilityMeters = $number('visibility');

        return [
            'waktu' => Carbon::parse($current['time'])->format('Y-m-d H:i:s'),
            'kode_cuaca' => $integer('weather_code'),
            'hujan_mm' => $number('precipitation') ?? 0.0,
            'jarak_pandang_km' => $visibilityMeters === null ? null : round($visibilityMeters / 1000, 2),
            'arah_angin_derajat' => $windDirection,
            'kecepatan_angin_kt' => $windSpeed,
            'hembusan_kt' => $number('wind_gusts_10m'),
            'angin_silang_kt' => self::crosswindKnots($windSpeed, $windDirection, (int) config('whms_risk.runway.heading_derajat')),
            'suhu_c' => $number('temperature_2m'),
            'kelembapan_persen' => $integer('relative_humidity_2m'),
            'tutupan_awan_persen' => $integer('cloud_cover'),
            'sumber' => self::SOURCE,
        ];
    }
}
