<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_alat_dispersal', function (Blueprint $table) {
            $table->boolean('kelola_stok')->default(false)->after('stok_tersedia');
            $table->unsignedInteger('stok_minimum')->default(0)->after('kelola_stok');
        });

        // Dari data awal, hanya cartridge yang jelas habis pakai; alat lain bisa diaktifkan admin.
        DB::table('master_alat_dispersal')
            ->where('nama_alat', 'Bird Scaring Cartridge 12GA (Pyro)')
            ->update(['kelola_stok' => true]);
    }

    public function down(): void
    {
        Schema::table('master_alat_dispersal', function (Blueprint $table) {
            $table->dropColumn(['kelola_stok', 'stok_minimum']);
        });
    }
};
