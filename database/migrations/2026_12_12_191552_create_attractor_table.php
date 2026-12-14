<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Master attractor (PRD v2.1 FR-8.1). Status aktif disimpan sebagai periode, bukan satu penanda,
     * agar skor zonasi bulan lalu memakai attractor yang memang aktif waktu itu.
     */
    public function up(): void
    {
        Schema::create('attractor', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->enum('jenis', ['wetland', 'tambak', 'rumput', 'sawah', 'sampah', 'pohon']);
            $table->json('cakupan_grid');
            $table->string('keterangan', 1000)->nullable();
            $table->string('foto')->nullable();
            $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('attractor_periode', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attractor_id')->constrained('attractor')->cascadeOnDelete();
            $table->date('aktif_sejak');
            $table->date('nonaktif_sejak')->nullable();
            $table->timestamps();

            $table->index(['aktif_sejak', 'nonaktif_sejak']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attractor_periode');
        Schema::dropIfExists('attractor');
    }
};
