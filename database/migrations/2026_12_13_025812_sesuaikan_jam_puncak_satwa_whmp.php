<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * PRD v2.2 T4: jam aktif cangak, blekok, dan kuntul mengikuti WHMP Gambar 2.3 (hlm. 14).
 * Hanya mengisi nilai kosong atau nilai bawaan lama; jam yang sudah diubah admin dibiarkan.
 */
return new class extends Migration
{
    private const HOURS = [
        'Burung Cangak Abu' => ['lama' => null, 'whmp' => '06:00 - 08:00 WIB & 16:30 - 17:30 WIB'],
        'Burung Cangak Merah' => ['lama' => null, 'whmp' => '06:00 - 08:00 WIB & 16:30 - 17:30 WIB'],
        'Burung Blekok Sawah' => ['lama' => '06:00 - 08:00 WIB & 16:30 - 18:00 WIB', 'whmp' => '07:00 - 10:00 WIB & 16:30 - 17:30 WIB'],
        'Burung Kuntul Kecil' => ['lama' => null, 'whmp' => '08:00 - 10:00 WIB & 16:30 - 17:30 WIB'],
        'Burung Kuntul Kerbau' => ['lama' => '07:00 - 10:00 WIB & 15:00 - 17:00 WIB', 'whmp' => '08:00 - 10:00 WIB & 16:30 - 17:30 WIB'],
    ];

    public function up(): void
    {
        foreach (self::HOURS as $name => $hours) {
            DB::table('jenis_satwa')
                ->where('nama', $name)
                ->where(fn ($query) => $query->whereNull('jam_puncak')->orWhere('jam_puncak', $hours['lama']))
                ->update(['jam_puncak' => $hours['whmp']]);
        }
    }

    public function down(): void
    {
        foreach (self::HOURS as $name => $hours) {
            DB::table('jenis_satwa')->where('nama', $name)->where('jam_puncak', $hours['whmp'])->update(['jam_puncak' => $hours['lama']]);
        }
    }
};
