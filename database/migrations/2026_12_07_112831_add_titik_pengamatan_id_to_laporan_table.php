<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Titik pengamatan P1–P9 tempat inspeksi dilakukan (PRD v2.1 FR-3.2).
     */
    public function up(): void
    {
        Schema::table('laporan', function (Blueprint $table) {
            $table->foreignId('titik_pengamatan_id')->nullable()->after('grid_lokasi')
                ->constrained('titik_pengamatan')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('laporan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('titik_pengamatan_id');
        });
    }
};
