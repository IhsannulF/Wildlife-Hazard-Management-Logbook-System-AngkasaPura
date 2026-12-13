<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cuaca terstruktur dari widget Open-Meteo saat laporan dibuat (PRD v2.1 FR-4.3).
     */
    public function up(): void
    {
        Schema::table('laporan', function (Blueprint $table) {
            $table->decimal('cuaca_suhu_c', 4, 1)->nullable()->after('kondisi_cuaca');
            $table->unsignedTinyInteger('cuaca_kelembapan_persen')->nullable()->after('cuaca_suhu_c');
            $table->decimal('cuaca_angin_kmh', 5, 1)->nullable()->after('cuaca_kelembapan_persen');
            $table->unsignedTinyInteger('cuaca_kode')->nullable()->after('cuaca_angin_kmh');
        });
    }

    public function down(): void
    {
        Schema::table('laporan', function (Blueprint $table) {
            $table->dropColumn(['cuaca_suhu_c', 'cuaca_kelembapan_persen', 'cuaca_angin_kmh', 'cuaca_kode']);
        });
    }
};
