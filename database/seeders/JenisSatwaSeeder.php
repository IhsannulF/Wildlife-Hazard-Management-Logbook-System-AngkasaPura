<?php

namespace Database\Seeders;

use App\Models\JenisSatwa;
use Illuminate\Database\Seeder;

/**
 * Katalog awal jenis satwa liar yang sering ditemukan di sisi udara Juanda.
 * Data yang sudah diubah admin tidak ditimpa saat seeder dijalankan ulang.
 */
class JenisSatwaSeeder extends Seeder
{
    /**
     * Jam puncak mengikuti WHMP Juanda 2025 Gambar 2.3 (hlm. 14).
     *
     * @var list<array{nama: string, kategori: string, foto_path: string, jam_puncak?: string}>
     */
    private const SPECIES = [
        ['nama' => 'Biawak', 'kategori' => 'reptil', 'foto_path' => 'biawak.jpeg'],
        ['nama' => 'Burung Blekok Sawah', 'kategori' => 'burung', 'foto_path' => 'blekok_sawah.jpeg', 'jam_puncak' => '07:00 - 10:00 WIB & 16:30 - 17:30 WIB'],
        ['nama' => 'Burung Cangak Abu', 'kategori' => 'burung', 'foto_path' => 'cangak_abu.jpeg', 'jam_puncak' => '06:00 - 08:00 WIB & 16:30 - 17:30 WIB'],
        ['nama' => 'Burung Cangak Merah', 'kategori' => 'burung', 'foto_path' => 'cangak_merah.jpeg', 'jam_puncak' => '06:00 - 08:00 WIB & 16:30 - 17:30 WIB'],
        ['nama' => 'Burung Kuntul Kecil', 'kategori' => 'burung', 'foto_path' => 'kuntul_kecil.jpeg', 'jam_puncak' => '08:00 - 10:00 WIB & 16:30 - 17:30 WIB'],
        ['nama' => 'Burung Kuntul Kerbau', 'kategori' => 'burung', 'foto_path' => 'kuntul_kerbau.jpeg', 'jam_puncak' => '08:00 - 10:00 WIB & 16:30 - 17:30 WIB'],
        ['nama' => 'Burung Pecuk Padi Kecil', 'kategori' => 'burung', 'foto_path' => 'pecuk_padi_kecil.jpeg'],
        ['nama' => 'Ular', 'kategori' => 'reptil', 'foto_path' => 'ular.jpeg'],
    ];

    public function run(): void
    {
        foreach (self::SPECIES as $species) {
            JenisSatwa::firstOrCreate(['nama' => $species['nama']], $species);
        }
    }
}
