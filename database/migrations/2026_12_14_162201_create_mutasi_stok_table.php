<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mutasi_stok', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alat_id')->constrained('master_alat_dispersal')->cascadeOnDelete();
            $table->enum('jenis', ['masuk', 'keluar', 'penyesuaian']);
            $table->integer('jumlah');
            $table->integer('stok_sesudah');
            $table->foreignId('tindakan_pengusiran_id')->nullable()->unique()->constrained('tindakan_pengusiran')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();
        });

        // Stok yang sudah ada menjadi mutasi awal agar kartu stok cocok dengan angka saat ini.
        $now = now();

        foreach (DB::table('master_alat_dispersal')->where('stok_tersedia', '!=', 0)->get() as $alat) {
            DB::table('mutasi_stok')->insert([
                'alat_id' => $alat->id,
                'jenis' => 'penyesuaian',
                'jumlah' => $alat->stok_tersedia,
                'stok_sesudah' => $alat->stok_tersedia,
                'keterangan' => 'Stok awal',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mutasi_stok');
    }
};
