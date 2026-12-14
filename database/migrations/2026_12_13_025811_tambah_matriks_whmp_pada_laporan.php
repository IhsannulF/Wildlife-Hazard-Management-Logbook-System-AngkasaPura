<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PRD v2.2 W2: kelas risiko WHMP (low–high) beserta versi matriks dan rincian nilainya.
 * Laporan lama tidak dihitung ulang: `risk_matrix` null berarti skor memakai matriks lama (1–12).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan', function (Blueprint $table) {
            $table->string('risk_level', 20)->default('rendah')->change();
            $table->string('risk_matrix', 20)->nullable()->after('risk_level');
            $table->json('risk_detail')->nullable()->after('risk_matrix');
        });
    }

    /**
     * `risk_level` tetap string karena kelas WHMP tidak muat di enum lama.
     */
    public function down(): void
    {
        Schema::table('laporan', function (Blueprint $table) {
            $table->dropColumn(['risk_matrix', 'risk_detail']);
        });
    }
};
