<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Data contoh untuk melihat dashboard, heatmap, dan statistik terisi:
 * `php artisan db:seed --class=DemoDataSeeder` (jalankan setelah DatabaseSeeder).
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SafetyJuandaRealSeeder::class,
            DemoTemuanBurungSeeder::class,
            RiskScoreBackfillSeeder::class,
        ]);
    }
}
