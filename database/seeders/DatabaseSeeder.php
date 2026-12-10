<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Data master yang dibutuhkan aplikasi agar bisa langsung dipakai setelah clone:
 * `php artisan migrate --seed`. Grid bandara, titik pengamatan P1–P9, dan master alat
 * dispersal sudah terisi oleh migrasinya masing-masing.
 *
 * Data contoh (laporan patroli & temuan burung) bersifat opsional:
 * `php artisan db:seed --class=DemoDataSeeder`.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            JenisSatwaSeeder::class,
            FormInspeksiSeeder::class,
        ]);
    }
}
