# Wildlife Hazard Management Logbook System
### PT Angkasa Pura (Persero)

[![Laravel 13](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel)](https://laravel.com)
[![Tailwind CSS v4](https://img.shields.io/badge/Tailwind_CSS-v4.0-38B2AC?style=for-the-badge&logo=tailwind-css)](https://tailwindcss.com)
[![PHP 8.3+](https://img.shields.io/badge/PHP-8.3+-777BB4?style=for-the-badge&logo=php)](https://php.net)
[![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://mysql.com)

Sistem pencatatan, pemantauan, analisis, dan pelaporan terpadu berbasis digital untuk mitigasi risiko bahaya satwa liar (*wildlife hazard*) di area sisi udara bandara (*airside operations*). Dikembangkan untuk memenuhi standar kepatuhan regulasi keselamatan penerbangan nasional dan internasional (**ICAO Annex 14** dan **ICAO Doc 9137**).

---

## 📋 Fitur Utama Sistem

1. **Autentikasi & Otorisasi Dinas Berbasis Peran**
   - Hak akses role-based: `admin` (Safety Manager / Airport Operation) dan `pegawai` (AMC, ARFF, Avsec, SMS & OHS).
   - Antarmuka login modern dengan brand identity resmi.

2. **Formulir Pelaporan Lapangan Interaktif (5 Bagian)**
   - **Bagian 1**: Data kondisi pemantauan (cuaca, unit kerja, waktu, area inspeksi).
   - **Bagian 2**: Inventarisasi satwa multi-select + input multi-titik sebaran (ekor & grid).
   - **Bagian 3**: Denah visual spasial **Airside Gridmap**.
   - **Bagian 4**: Detail morfologi, kondisi, aktivitas, dan tindakan pengusiran (*dispersal action*).
   - **Bagian 5**: Tanda tangan digital basah berbasis Canvas HTML5 (`SignaturePad`).

3. **Dashboard Operasional & Validasi Cepat**
   - Rekap metrik statistik status penanganan secara *real-time*.
   - Filter cepat berdasarkan status penanganan dan pencarian teks.
   - Modal pratinjau detail 2 halaman & validasi cepat satu klik.

4. **Visualisasi Statistik & Analisis Spasial**
   - Grafik batang bertumpuk (*Stacked Bar Chart*) tren kemunculan satwa bulanan.
   - Analisis Top 5 spesies satwa terbanyak per tahun.
   - Filter interaktif berbasis kode zona grid koordinat bandara.

5. **Manajemen Master Data & Dynamic Form Builder**
   - Pengaturan field formulir dinamis tanpa koding.
   - Manajemen katalog master satwa (nama, foto referensi).
   - Manajemen pengguna operasional.

6. **Pelaporan & Ekspor Berkas Formal**
   - Cetak Berita Acara resmi format A4 (dilengkapi kop dinas, rincian temuan, dan TTD digital) via browser print / PDF.
   - Ekspor rekapitulasi data ke format Spreadsheet Microsoft Excel (.xls).

---

## 🛠️ Tech Stack

- **Backend**: Laravel 13.x (PHP 8.3+)
- **Frontend**: Blade Templating, Tailwind CSS v4, Vite 8.x
- **Basis Data**: MySQL / MariaDB (InnoDB engine, foreign keys)
- **Komponen Interaktif**: Chart.js, SignaturePad.js

---

## 🚀 Panduan Instalasi & Menjalankan Lokal

### 1. Prasyarat
- PHP >= 8.3 dengan ekstensi `pdo_mysql`, `mbstring`, `gd`, `dom`, `fileinfo`
- Composer 2
- Node.js 20+ & NPM
- MySQL 8.0 / MariaDB 10.6+ (Laragon atau XAMPP sudah cukup di Windows)
- Git

### 2. Kloning Repository
```bash
git clone https://github.com/IhsannulF/Wildlife-Hazard-Management-Logbook-System-AngkasaPura.git
cd Wildlife-Hazard-Management-Logbook-System-AngkasaPura
```

### 3. Install Dependensi
```bash
composer install
npm install
```

### 4. Konfigurasi Lingkungan (.env)
```bash
cp .env.example .env        # Windows CMD: copy .env.example .env
php artisan key:generate
```

Sesuaikan koneksi database di `.env` dengan MySQL lokal Anda:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=logbook_project_baru
DB_USERNAME=root
DB_PASSWORD=
```

Fitur AI (prediksi birdstrike & identifikasi foto satwa) memerlukan `GEMINI_API_KEY`. Isi kuncinya, atau set `AI_ENABLED=false` bila fitur AI tidak dipakai.

### 5. Buat Database
Buat database kosong dengan nama yang sama seperti `DB_DATABASE`, misalnya lewat phpMyAdmin / HeidiSQL, atau dari terminal:
```bash
mysql -u root -e "CREATE DATABASE logbook_project_baru CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### 6. Migrasi & Seeding Basis Data
```bash
php artisan migrate --seed
```

Perintah ini membuat seluruh tabel sekaligus mengisi data master yang dibutuhkan aplikasi:

| Data | Diisi oleh |
| --- | --- |
| 5 akun dinas (admin, AMC, PK/ARFF, Safety, Security) | `UserSeeder` |
| Katalog jenis satwa liar | `JenisSatwaSeeder` |
| Field & pilihan dropdown form inspeksi | `FormInspeksiSeeder` |
| Grid bandara, titik pengamatan P1–P9, master alat dispersal | migrasi masing-masing |

**Opsional, data contoh** (laporan patroli & temuan burung 12 bulan terakhir) agar dashboard, heatmap, dan statistik langsung terisi:
```bash
php artisan db:seed --class=DemoDataSeeder
```
> Data contoh hanya untuk lingkungan lokal / demo. Jangan jalankan di server produksi.

Semua seeder aman dijalankan ulang (`php artisan db:seed`): data yang hilang akan dibuat kembali, sedangkan password dan pengaturan form yang sudah diubah admin tidak ditimpa.

### 7. Tautan Storage & Build Aset
```bash
php artisan storage:link    # agar foto bukti laporan yang diunggah dapat ditampilkan
npm run build
```

### 8. Jalankan Aplikasi
```bash
composer run dev
```
Perintah ini menjalankan server Laravel, queue worker, Vite, dan scheduler sekaligus. Alternatif minimal: `php artisan serve` (setelah `npm run build`).

Buka browser di: `http://127.0.0.1:8000`

### 🔑 Akun Bawaan

Password awal semua akun: **`juanda123`**. Sistem mewajibkan password ini diganti saat login pertama.

| Username | Peran |
| --- | --- |
| `admin` | Admin (Safety Manager / Airport Operation) |
| `amc` | Pegawai – Apron Movement Control |
| `pk` | Pegawai – PK / ARFF |
| `safety` | Pegawai – Safety Management System |
| `security` | Pegawai – Avsec |

### ⏱️ Tugas Terjadwal (Opsional)

Snapshot cuaca, peluang birdstrike per grid, dan prediksi AI harian berjalan lewat scheduler Laravel. `composer run dev` sudah menjalankannya; bila memakai `php artisan serve`, jalankan scheduler di terminal terpisah:
```bash
php artisan schedule:work
```

### 🔄 Setelah `git pull`

Setiap kali menarik perubahan terbaru dari repository:
```bash
composer install
npm install
php artisan migrate      # menjalankan migrasi baru saja, data lama tetap aman
php artisan db:seed      # opsional: melengkapi data master baru
npm run build
```

Untuk mengulang database dari nol (**seluruh data akan terhapus**):
```bash
php artisan migrate:fresh --seed
```

### 🧯 Kendala Umum

| Gejala | Solusi |
| --- | --- |
| `SQLSTATE[HY000] [2002]` / koneksi ditolak | Pastikan MySQL (Laragon/XAMPP) sudah berjalan dan isi `DB_*` di `.env` benar. |
| `Unknown database 'logbook_project_baru'` | Database belum dibuat; lihat langkah 5. |
| `Unable to locate file in Vite manifest` | Jalankan `npm run build` atau `composer run dev`. |
| Foto laporan tidak tampil | Jalankan `php artisan storage:link`. |
| Perubahan `.env` tidak terbaca | Jalankan `php artisan optimize:clear`. |

### 🧪 Menjalankan Tes

Tes memakai database MySQL dari `.env` dengan transaksi yang di-rollback, jadi pastikan database sudah dimigrasi dan di-seed terlebih dahulu:
```bash
php artisan test --compact
```

## 📖 Dokumentasi Lengkap (PRD)

Dokumentasi spesifikasi teknis dan fungsional lengkap dapat dilihat di berkas **[prd.md](prd.md)**.
