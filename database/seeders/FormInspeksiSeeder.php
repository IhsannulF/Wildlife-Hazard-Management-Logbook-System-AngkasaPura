<?php

namespace Database\Seeders;

use App\Models\FormField;
use App\Models\FormFieldOption;
use Illuminate\Database\Seeder;

/**
 * Field bawaan form inspeksi satwa liar beserta pilihan dropdown-nya. Label mengikuti teks form
 * inspeksi terkini; field yang sudah diatur admin tidak ditimpa saat seeder dijalankan ulang.
 */
class FormInspeksiSeeder extends Seeder
{
    /**
     * @var list<array{nama_field: string, tipe: string, label: string, placeholder: string, wajib: bool, keterangan: string, gridmap_path?: string}>
     */
    private const FIELDS = [
        ['nama_field' => 'nama_petugas', 'tipe' => 'text', 'label' => 'Nama Petugas', 'placeholder' => 'Nama lengkap petugas', 'wajib' => true, 'keterangan' => ''],
        ['nama_field' => 'tanggal', 'tipe' => 'date', 'label' => 'Tanggal Pemantauan', 'placeholder' => 'DD/MM/YY', 'wajib' => true, 'keterangan' => ''],
        ['nama_field' => 'kondisi_cuaca', 'tipe' => 'dropdown', 'label' => 'Kondisi Cuaca', 'placeholder' => 'Pilih kondisi cuaca', 'wajib' => true, 'keterangan' => ''],
        ['nama_field' => 'unit_kerja', 'tipe' => 'dropdown', 'label' => 'Unit Kerja', 'placeholder' => 'Unit atau divisi', 'wajib' => true, 'keterangan' => ''],
        ['nama_field' => 'area_inspeksi', 'tipe' => 'dropdown', 'label' => 'Area Inspeksi', 'placeholder' => 'Pilih area inspeksi', 'wajib' => true, 'keterangan' => ''],
        ['nama_field' => 'grid_lokasi', 'tipe' => 'grid', 'label' => 'Gambar lokasi pengamatan (Gridmap)', 'placeholder' => 'Isi format X-Y (ex: 10-B)', 'wajib' => true, 'keterangan' => 'Klik pada peta atau isi manual', 'gridmap_path' => 'gridmap_injourney.jpeg'],
        ['nama_field' => 'tanda_tangan', 'tipe' => 'textarea', 'label' => 'Tanda tangan', 'placeholder' => 'Tanda tangan / inisial', 'wajib' => true, 'keterangan' => ''],
        ['nama_field' => 'ciri_ukuran', 'tipe' => 'textarea', 'label' => 'Ciri-ciri & Ukuran Satwa Liar', 'placeholder' => 'Deskripsikan morfologi dan ukuran fisik satwa...', 'wajib' => false, 'keterangan' => ''],
        ['nama_field' => 'kondisi_apron', 'tipe' => 'dropdown', 'label' => 'Kondisi Ditemukan di Area Sisi Udara', 'placeholder' => 'Hidup, mati, tidak ditemukan', 'wajib' => true, 'keterangan' => ''],
        ['nama_field' => 'aktivitas_satwa', 'tipe' => 'text', 'label' => 'Aktivitas Satwa Liar di Lapangan', 'placeholder' => 'cth: Melintas taxiway, mencari makan', 'wajib' => false, 'keterangan' => ''],
        ['nama_field' => 'tindak_lanjut', 'tipe' => 'dropdown', 'label' => 'Tindak Lanjut Penanganan', 'placeholder' => 'Pilih tindak lanjut', 'wajib' => true, 'keterangan' => ''],
        ['nama_field' => 'detail_pengusiran', 'tipe' => 'textarea', 'label' => 'Detail Metode Pengusiran yang Dilakukan', 'placeholder' => "Sebutkan alat atau tindakan pengusiran yang diterapkan (isi '-' jika tidak ada)", 'wajib' => true, 'keterangan' => 'Diisi setelah memilih tindak lanjut'],
    ];

    /**
     * Pilihan dropdown per `nama_field`, berurutan sesuai tampilan.
     *
     * @var array<string, list<string>>
     */
    private const OPTIONS = [
        'kondisi_cuaca' => ['Cerah', 'Berawan', 'Hujan Ringan', 'Hujan Lebat', 'Berkabut'],
        'unit_kerja' => ['Apron Movement Control (AMC)', 'Airport Rescue & Fire Fighting (PK / ARFF)', 'Airport Security (Avsec)', 'Safety Management System (SMS)'],
        'area_inspeksi' => ['Apron', 'Taxiway', 'Runway', 'Perimeter', 'Terminal', 'Gedung Operasional', 'Area Parkir'],
        'kondisi_apron' => ['Hidup', 'Mati', 'Tidak Ditemukan'],
        'tindak_lanjut' => ['Belum ditangani', 'Telah ditangani'],
    ];

    public function run(): void
    {
        foreach (self::FIELDS as $index => $field) {
            $formField = FormField::firstOrCreate(
                ['nama_field' => $field['nama_field']],
                [...$field, 'urutan' => $index + 1, 'aktif' => true],
            );

            foreach (self::OPTIONS[$field['nama_field']] ?? [] as $order => $value) {
                FormFieldOption::firstOrCreate(
                    ['field_id' => $formField->id, 'nilai' => $value],
                    ['urutan' => $order + 1],
                );
            }
        }
    }
}
