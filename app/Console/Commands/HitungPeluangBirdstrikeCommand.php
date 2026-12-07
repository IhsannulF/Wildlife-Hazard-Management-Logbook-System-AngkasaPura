<?php

namespace App\Console\Commands;

use App\Services\Risk\BirdstrikeProbabilityService;
use Illuminate\Console\Command;

class HitungPeluangBirdstrikeCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'birdstrike:hitung-peluang';

    /**
     * @var string
     */
    protected $description = 'Menghitung ulang peluang bird strike per grid per slot 30 menit (rumus logistik PRD v2.1 F2)';

    public function handle(BirdstrikeProbabilityService $service): int
    {
        $rows = $service->refresh(withForecast: true);

        $this->info("{$rows} baris peluang (grid × slot) dihitung ulang.");

        return self::SUCCESS;
    }
}
