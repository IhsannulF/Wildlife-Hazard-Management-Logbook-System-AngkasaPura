<?php

use App\Support\GridCode;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Master titik pengamatan P1–P9 (PRD v2.1 FR-3.1). Grid dan cakupan masih placeholder dari gridmap
     * (runway kolom 5–25, garis tengah baris G/H) sampai dikonfirmasi Pak Bagus dengan aerodrome chart.
     */
    public function up(): void
    {
        Schema::create('titik_pengamatan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->string('nama', 150);
            $table->string('grid', 20);
            $table->string('fokus', 255)->nullable();
            $table->json('cakupan_grid');
            $table->unsignedTinyInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->boolean('terkonfirmasi')->default(false);
            $table->timestamps();
        });

        $points = [
            ['P1', 'Threshold RWY 10 (Barat)', 'G-5', 'Runway strip & kerucut approach/departure RWY 10'],
            ['P2', 'Taxiway Paralel Utara', 'F-13', 'Persimpangan taxiway dekat Apron C & kanal drainase'],
            ['P3', 'Runway Strip Tengah', 'H-15', 'Rumput antara runway 10/28 dan taxiway paralel'],
            ['P4', 'Threshold RWY 28 (Timur)', 'G-25', 'Runway strip & kerucut approach/departure RWY 28'],
            ['P5', 'Regulating Pond 1', 'F-10', 'Kolam retensi sisi utara taxiway (habitat burung air)'],
            ['P6', 'Regulating Pond 2 / Perimeter Utara', 'C-17', 'Kolam retensi & pagar perimeter utara'],
            ['P7', 'Apron A / Terminal 2', 'J-11', 'Pelataran parkir pesawat Terminal 2 & area GSE'],
            ['P8', 'Perimeter Selatan', 'K-18', 'Pagar perimeter selatan berdekatan kanal & tambak'],
            ['P9', 'Perimeter Timur (Approach RWY 28)', 'G-28', 'Perimeter di luar ujung RWY 28'],
        ];

        $now = now();
        DB::table('titik_pengamatan')->insert(array_map(fn (array $point, int $index): array => [
            'kode' => $point[0],
            'nama' => $point[1],
            'grid' => $point[2],
            'fokus' => $point[3],
            'cakupan_grid' => json_encode(GridCode::neighborhood($point[2])),
            'urutan' => $index + 1,
            'created_at' => $now,
            'updated_at' => $now,
        ], $points, array_keys($points)));
    }

    public function down(): void
    {
        Schema::dropIfExists('titik_pengamatan');
    }
};
