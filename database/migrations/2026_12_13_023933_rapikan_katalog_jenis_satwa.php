<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * PRD v2.2 FR-W0.3: gabungkan jenis ganda, isi kategori kosong, dan pakai foto lokal agar tampil offline.
 * Nama satwa pada laporan lama tidak diubah.
 */
return new class extends Migration
{
    /** Jenis ganda => jenis yang dipertahankan (nama yang dipakai JenisSatwaSeeder). */
    private const DUPLICATES = [
        'Biawak Air' => 'Biawak',
        'Kuntul Kerbau' => 'Burung Kuntul Kerbau',
    ];

    private const LOCAL_PHOTOS = [
        'Kera Ekor Panjang' => 'monyet_ekor_panjang.jpeg',
        'Anjing Liar' => 'anjing_liar.jpeg',
        'Burung Elang Tikus' => 'elang_tikus.jpeg',
        'Ular Sanca Kembang' => 'ular_sanca_kembang.jpeg',
        'Burung Layang-layang Api' => 'layang_layang_api.jpeg',
    ];

    private const DETAIL_COLUMNS = ['kategori', 'tingkat_risiko', 'grid_hotspot', 'deskripsi', 'sop_pengusiran', 'jam_puncak', 'bobot_rata_rata', 'foto_path'];

    public function up(): void
    {
        DB::transaction(function (): void {
            foreach (self::DUPLICATES as $duplicateName => $keptName) {
                $this->merge($duplicateName, $keptName);
            }

            DB::table('jenis_satwa')->whereNull('kategori')->where('nama', 'like', 'Burung %')->update(['kategori' => 'burung']);

            foreach (self::LOCAL_PHOTOS as $name => $photo) {
                DB::table('jenis_satwa')->where('nama', $name)->where('foto_path', 'like', 'http%')->update(['foto_path' => $photo]);
            }
        });
    }

    /**
     * Penggabungan data tidak dapat dikembalikan otomatis; pulihkan dari cadangan database bila diperlukan.
     */
    public function down(): void {}

    private function merge(string $duplicateName, string $keptName): void
    {
        $kept = DB::table('jenis_satwa')->where('nama', $keptName)->orderBy('id')->first();

        if ($kept === null) {
            return;
        }

        foreach (DB::table('jenis_satwa')->where('nama', $duplicateName)->orderBy('id')->get() as $duplicate) {
            foreach (self::DETAIL_COLUMNS as $column) {
                $kept->{$column} ??= $duplicate->{$column};
            }

            DB::table('jenis_satwa')->where('id', $duplicate->id)->delete();
        }

        DB::table('jenis_satwa')->where('id', $kept->id)->update(
            array_intersect_key((array) $kept, array_flip(self::DETAIL_COLUMNS))
        );
    }
};
