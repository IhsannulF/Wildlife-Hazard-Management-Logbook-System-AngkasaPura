<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cache hasil perhitungan peluang bird strike terakhir (PRD v2.1 F2): satu baris per (slot 30 menit, grid).
     * Setiap perhitungan ulang mengganti seluruh isi tabel; rumusnya deterministik sehingga histori bisa dihitung ulang.
     * Semua waktu disimpan sebagai waktu lokal bandara (WIB) tanpa zona.
     */
    public function up(): void
    {
        Schema::create('prediksi_risiko_slot', function (Blueprint $table) {
            $table->id();
            $table->dateTime('dihitung_pada');
            $table->dateTime('waktu_acuan');
            $table->dateTime('slot_mulai');
            $table->string('grid', 20);
            $table->string('runway', 5);
            $table->decimal('logit', 8, 4);
            $table->decimal('peluang', 6, 4);
            $table->string('kategori', 10);
            $table->json('variabel');
            $table->json('kontribusi');
            $table->string('sumber_cuaca', 40);

            $table->index(['slot_mulai', 'grid']);
            $table->index('peluang');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prediksi_risiko_slot');
    }
};
