<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('mitigasi', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->foreignId('titik_pengamatan_id')->nullable()->constrained('titik_pengamatan')->nullOnDelete();
            $table->json('cakupan_grid');
            $table->enum('jenis', ['habitat', 'pembersihan', 'drainase', 'perimeter', 'lainnya']);
            $table->string('petugas', 100);
            $table->enum('hasil', ['selesai', 'sebagian', 'belum_berhasil']);
            $table->string('keterangan', 1000)->nullable();
            $table->string('foto_sebelum')->nullable();
            $table->string('foto_sesudah')->nullable();
            $table->foreignId('laporan_id')->nullable()->constrained('laporan')->nullOnDelete();
            $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('tanggal');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mitigasi');
    }
};
