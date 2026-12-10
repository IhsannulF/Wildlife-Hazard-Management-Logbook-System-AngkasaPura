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
     * @var list<array{nama: string, kategori: string, foto_path: string}>
     */
    private const SPECIES = [
        ['nama' => 'Biawak', 'kategori' => 'reptil', 'foto_path' => 'biawak.jpeg'],
        ['nama' => 'Burung Blekok Sawah', 'kategori' => 'burung', 'foto_path' => 'blekok_sawah.jpeg'],
        ['nama' => 'Burung Cangak Abu', 'kategori' => 'burung', 'foto_path' => 'cangak_abu.jpeg'],
        ['nama' => 'Burung Cangak Merah', 'kategori' => 'burung', 'foto_path' => 'cangak_merah.jpeg'],
        ['nama' => 'Burung Kuntul Kecil', 'kategori' => 'burung', 'foto_path' => 'kuntul_kecil.jpeg'],
        ['nama' => 'Burung Kuntul Kerbau', 'kategori' => 'burung', 'foto_path' => 'kuntul_kerbau.jpeg'],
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
