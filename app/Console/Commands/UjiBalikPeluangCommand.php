<?php

namespace App\Console\Commands;

use App\Models\Pengaturan;
use App\Services\Risk\BirdstrikeBacktestService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class UjiBalikPeluangCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'birdstrike:uji-balik
        {bulan? : Bulan yang diuji (YYYY-MM); bawaan bulan lalu}
        {--langkah=60 : Selang replay sebulan untuk menghitung alarm palsu, dalam menit (15–1440)}';

    /**
     * @var string
     */
    protected $description = 'Uji balik bulanan peluang bird strike terhadap kejadian aktual (PRD v2.1 FR-2.8)';

    public function handle(BirdstrikeBacktestService $backtest): int
    {
        $timezone = config('whms_risk.zona_waktu');
        $monthInput = $this->argument('bulan');

        if ($monthInput !== null && ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $monthInput)) {
            $this->error('Format bulan harus YYYY-MM.');

            return self::INVALID;
        }

        $month = $monthInput !== null
            ? CarbonImmutable::createFromFormat('Y-m-d', $monthInput.'-01', $timezone)
            : CarbonImmutable::now($timezone)->startOfMonth()->subMonth();

        $result = $backtest->run($month, (int) $this->option('langkah'));

        Pengaturan::query()->updateOrCreate(
            ['kunci' => Pengaturan::UJI_BALIK_PREFIX.$result['bulan']],
            ['nilai' => $result],
        );

        $format = fn (?float $value, string $suffix = ''): string => $value === null ? '–' : number_format($value, 2, ',', '.').$suffix;

        $this->table(['Metrik', 'Nilai'], [
            ['Bulan', $result['bulan']],
            ['Kejadian (diuji / total)', "{$result['kejadian_diuji']} / {$result['jumlah_kejadian']}"],
            ['Kejadian di 10% grid teratas', $format($result['persen_top10'], '%')],
            ['Median jeda alarm → kejadian', $format($result['median_jeda_menit'], ' menit')],
            ['Alarm palsu per jam', $format($result['alarm_palsu_per_jam'])],
        ]);

        if ($result['kejadian_dilewati'] > 0) {
            $this->warn("{$result['kejadian_dilewati']} kejadian dilewati karena grid atau jam kejadian kosong.");
        }

        return self::SUCCESS;
    }
}
