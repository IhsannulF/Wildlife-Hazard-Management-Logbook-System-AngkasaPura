# Rancangan Implementasi Materi Sistem Enterprise

## Wildlife Hazard Management System, Bandara Internasional Juanda

| Informasi | Keterangan |
| :--- | :--- |
| Versi | 0.5 (langkah 1, 2, dan 4 selesai; langkah 5 siap diperiksa di server) |
| Tanggal | 14 Desember 2026 |
| Acuan | RPS Sistem Enterprise (OBE), Modul Odoo 17, Motiwalla & Thompson (2012) *Enterprise Systems for Management* |
| Kaitan dengan PRD project | Melengkapi `REQ-RISK-003` di `prd_v2.md` (stok alat pengusir) |
| Kegunaan | Kerangka laporan dan dasar implementasi |

---

## 1. Studi kasus dan lingkup

Studi kasusnya pengelolaan bahaya satwa liar di bandara: inspeksi lapangan, verifikasi, pengusiran satwa, mitigasi, dan ketersediaan bahan pengusir.

Aplikasi ini **bukan ERP lengkap**. Ia sistem informasi terintegrasi untuk satu proses bisnis, dibangun sendiri, yang menerapkan konsep Sistem Enterprise. Laporan harus menyatakannya dengan jelas.

**Prinsip:** fitur baru hanya ditambahkan bila mendukung pengelolaan satwa liar dan diperlukan oleh poin RPS.

| Dalam lingkup | Di luar lingkup |
| :--- | :--- |
| Stok bahan pengusir habis pakai | Stok alat tidak habis pakai (sirene, laser, kendaraan) |
| Permintaan restok yang sederhana | Pembelian penuh: penawaran harga, pesanan pembelian, tagihan, pembayaran |
| Rekap konsumsi bulanan | Akuntansi, penjualan, manufaktur, CRM |
| Tiket kendala ringkas | *Helpdesk* dengan SLA, penugasan, atau notifikasi |

Rumus zonasi risiko dan prediksi birdstrike **tidak diubah**.

RPS minggu 12–15 meminta implementasi ERP *open source* (purchase, warehouse, manufacturing, sales). Perlu dikonfirmasi ke dosen apakah aplikasi buatan sendiri diterima.

## 2. Enam poin yang dipilih

| No | Poin | Minggu RPS | Kondisi sekarang | Pekerjaan |
| :- | :--- | :-- | :--- | :--- |
| 1 | Integrasi sistem | 2 | Sebagian besar ada | Dokumen |
| 2 | Arsitektur sistem enterprise | 3 | Ada | Dokumen |
| 3 | Siklus hidup implementasi | 4 | Bahan ada | Dokumen |
| 4 | Business Process Reengineering | 9 | Alur baru sudah jalan | Dokumen |
| 5 | Manajemen rantai pasok | 10 | Baru ada angka stok | Kode |
| 6 | Operasi dan pasca implementasi | 7 | Belum ada | Kode (kecil) |

---

## 3. Rancangan per poin

### 3.1 Integrasi sistem

**Isi laporan:** pengertian integrasi, silo fungsional, dan mengapa integrasi penting.

**Bukti yang sudah ada**

| Integrasi | Cara | Lokasi di project |
| :--- | :--- | :--- |
| Petugas lapangan dan admin | Satu database, verifikasi laporan | `routes/web.php` |
| Cuaca | Otomatis dari Open-Meteo | `app/Services/Weather/` |
| Identifikasi satwa dan prediksi | Gemini API | `app/Services/Ai/` |
| Histori birdstrike dan kepadatan penerbangan | Impor berkas (bukan *real-time*) | `/admin/ai/histori`, `/admin/ai/lalu-lintas` |
| Pelaporan ke luar unit | Ekspor Excel dan PDF | `ReportController` |

Setelah poin 5 selesai, alurnya tersambung dari ujung ke ujung: inspeksi, pengusiran, stok berkurang, permintaan restok.

```mermaid
flowchart LR
  I[Inspeksi] --> V[Verifikasi]
  I --> P[Pengusiran] --> S[Stok bahan] --> B[Permintaan restok] --> S
  C[Cuaca] --> R[Peluang birdstrike]
  I --> R
  P --> R
```

### 3.2 Arsitektur

**Isi laporan:** arsitektur tiga lapis, manfaat dan kelemahan, perbandingan dengan ERP modular (Odoo).

```mermaid
flowchart TB
  K[Klien: browser desktop dan HP, PWA] -->|HTTP| A[Aplikasi: Laravel 13, PHP 8.5]
  A --> D[(Basis data: MySQL)]
  A --> E[Layanan luar: Open-Meteo, Gemini]
```

| Manfaat | Kelemahan |
| :--- | :--- |
| Data terpusat, tidak diketik ulang | Server menjadi satu titik kegagalan |
| Klien cukup browser | Bergantung pada jaringan (draf offline hanya untuk input laporan) |
| Disesuaikan dengan proses bandara | Dipelihara sendiri, tidak ada modul siap pakai seperti di ERP |

### 3.3 Siklus hidup implementasi

**Isi laporan:** lima tahap siklus hidup ERP menurut Motiwalla & Thompson (cocokkan dengan buku), dibandingkan dengan SDLC biasa.

| Tahap | Bukti di project |
| :--- | :--- |
| Lingkup dan komitmen | `prd.md` |
| Analisis dan desain | `prd_v2.md`, `spec.md`, `prd_revisi_birdstrike.md` |
| Akuisisi dan pengembangan | Riwayat git sejak 9 September 2026, test di `tests/Feature/` |
| Implementasi | **Diisi tim:** uji coba pengguna, pelatihan, migrasi data |
| Operasi | Poin 6 dokumen ini |

Jangan menulis uji coba atau pelatihan yang tidak pernah dilakukan.

### 3.4 Business Process Reengineering

**Isi laporan:** pengertian BPR, proses lama, proses baru, dan selisihnya.

Proses lama (dari latar belakang di `PRD_FINAL_MAGANG.md`; konfirmasikan ke petugas di tempat magang):

```mermaid
flowchart LR
  A[Inspeksi] --> B[Catat di kertas atau WhatsApp] --> C[Rekap manual] --> D[Analisis berhari-hari] --> E[Tindakan reaktif]
```

Proses baru:

```mermaid
flowchart LR
  A[Inspeksi] --> B[Input di HP: foto, grid, waktu] --> C[Verifikasi admin] --> D[Zonasi dan peluang otomatis] --> E[Mitigasi terarah]
```

Ukuran pembanding yang perlu dikumpulkan: waktu dari inspeksi sampai laporan diterima, waktu membuat rekap bulanan, dan jumlah laporan yang datanya tidak lengkap. Angkanya harus dari pengamatan, bukan perkiraan.

### 3.5 Manajemen rantai pasok (perlu kode)

**Isi laporan:** rantai pasok bahan pengusir (pemasok, gudang, pemakai), aliran barang dan informasi, serta integrasinya dengan operasional.

**Alur**

```mermaid
flowchart LR
  Pk[Dipakai saat pengusiran] --> M[Stok di bawah minimum] --> Aj[Diajukan] --> St[Disetujui] --> Tr[Diterima] --> G[Stok bertambah] --> Pk
  Aj --> Tl[Ditolak]
```

Proses pembelian ke pemasok terjadi di luar aplikasi. Aplikasi hanya mencatat permintaan dan penerimaannya.

**Perubahan data**

| Tabel | Isi |
| :--- | :--- |
| `master_alat_dispersal` (ubah) | tambah `kelola_stok`, `stok_minimum` |
| `mutasi_stok` (baru) | alat_id, jenis (masuk, keluar, penyesuaian), jumlah, stok_sesudah, tindakan_pengusiran_id, permintaan_restok_id, user_id, keterangan |
| `permintaan_restok` (baru) | nomor, alat_id, jumlah, pemasok (teks, opsional), status (diajukan, disetujui, ditolak, diterima), pengaju, penyetuju, tanggal tiap status, catatan |

**Aturan**

1. `kelola_stok` hanya untuk bahan habis pakai. Dari data awal project, yang jelas termasuk adalah *Bird Scaring Cartridge 12GA*.
2. Setiap perubahan stok tercatat di `mutasi_stok`. Kolom `stok_tersedia` tidak lagi diketik langsung di form alat; koreksi dilakukan lewat penyesuaian.
3. Pengurangan stok dipasang di satu tempat saat `TindakanPengusiran` dibuat, karena log dibuat dari tombol aksi cepat, form inspeksi, dan sinkronisasi offline.
4. Pencatatan pengusiran **tidak ditolak** walau stok kurang, karena tindakannya sudah terjadi. Stok boleh minus dan ditandai sebagai selisih.
5. Stok bertambah hanya saat permintaan berpindah dari "disetujui" ke "diterima", satu kali.
6. Stok diperbarui dalam transaksi dengan penguncian baris.
7. Stok yang sudah ada dicatat sebagai mutasi awal saat migrasi.

**Halaman (admin), menempel di menu Pengusiran yang sudah ada:**

- kartu stok per alat dan peringatan stok minimum;
- daftar permintaan restok;
- rekap konsumsi bulanan per alat (memenuhi `REQ-RISK-003`).

**Keterbatasan**

- Cakupan rantai pasoknya kecil karena hanya bahan habis pakai.
- Stok dicatat satu untuk seluruh bandara, belum dipisah per unit ARFF dan AMC.
- Hanya ada peran admin dan pegawai, sehingga pengaju dan penyetuju bisa orang yang sama.

**Test:** pengusiran mengurangi stok dari tiga jalur; alat tanpa stok tidak berubah; penerimaan ganda ditolak; rekap bulanan menjumlahkan pemakaian dengan benar; pegawai tidak bisa membuka halaman restok.

### 3.6 Operasi dan pasca implementasi (perlu kode)

**Isi laporan:** kesiapan *go-live*, stabilisasi, serta cara mencatat dan menyelesaikan masalah harian.

**Data:** tabel `tiket_kendala` berisi pelapor, judul, deskripsi, status (baru, diproses, selesai), tanggapan, waktu selesai.

**Halaman**

- Pegawai: membuat tiket dan melihat tiket miliknya.
- Admin: daftar tiket, mengubah status, menanggapi.

**Checklist go-live (dicentang tim setelah benar-benar diperiksa di server tujuan)**

Butir bertanda (otomatis) dicek dengan `php artisan golive:periksa`. Perintah ini hanya membaca dan keluar dengan status gagal bila ada yang belum beres.

- [ ] Semua test lulus (di komputer pengembangan, bukan di database produksi)
- [ ] `APP_ENV=production` dan `APP_DEBUG=false` (otomatis)
- [ ] Semua migrasi sudah dijalankan (otomatis)
- [ ] Semua akun aktif sudah mengganti password bawaan (otomatis)
- [ ] Scheduler berjalan: snapshot cuaca terakhir tidak lebih dari 30 menit (otomatis)
- [ ] Backup database berumur paling lama 24 jam ada di `storage/app/backup` (otomatis)
- [ ] Pemulihan backup sudah dicoba
- [ ] Folder foto `storage/app/private` dan `storage/app/public` ikut dicadangkan
- [ ] Pengguna sudah dilatih
- [ ] Ada penanggung jawab tiket

**Backup dan uji pemulihan**

Jalankan di Git Bash atau terminal Linux. Pemulihan diuji ke database terpisah, bukan ke database yang sedang dipakai.

```bash
mysqldump -u USER -p --single-transaction --default-character-set=utf8mb4 --result-file=storage/app/backup/golive.sql logbook_project_baru
mysql -u USER -p -e "CREATE DATABASE logbook_uji_pulih CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -u USER -p --default-character-set=utf8mb4 logbook_uji_pulih < storage/app/backup/golive.sql
```

Bandingkan jumlah data kedua database, lalu hapus `logbook_uji_pulih`.

**Hasil pemeriksaan di komputer pengembangan, 14 Desember 2026**

| Butir | Hasil | Keterangan |
| :--- | :--- | :--- |
| Mode produksi | Belum | Masih `local` dengan debug aktif, wajar untuk pengembangan |
| Migrasi | OK | Tidak ada yang tertunda |
| Password bawaan | Belum | Akun `amc`, `pk`, dan `security` |
| Scheduler | Belum | Snapshot cuaca terakhir 26 November 2026 |
| Backup dan pemulihan database | OK | 33 tabel dipulihkan ke database uji, checksum semua tabel sama |

Pelatihan pengguna dan penanggung jawab tiket belum ditentukan.

**Test:** pegawai hanya melihat tiketnya sendiri; hanya admin yang bisa mengubah status.

---

## 4. Susunan laporan

| Bab | Isi |
| :--- | :--- |
| 1 Pendahuluan | Latar belakang, studi kasus, tujuan, batasan |
| 2 Landasan teori | Sistem Enterprise, ERP, integrasi, arsitektur, siklus hidup, BPR, SCM |
| 3 Analisis | Proses lama dan baru, kebutuhan integrasi |
| 4 Perancangan | Arsitektur, basis data, alur restok dan tiket |
| 5 Implementasi | Tampilan dan penjelasan tiap fitur, hasil test |
| 6 Operasi dan evaluasi | Go-live, tiket kendala, perbandingan sebelum dan sesudah |
| 7 Penutup | Kesimpulan, keterbatasan, saran |

## 5. Langkah pengerjaan

| Langkah | Isi | Selesai bila |
| :-- | :--- | :--- |
| 1 | Stok, mutasi awal, kartu stok, penyesuaian | Test lulus, kartu stok tampil |
| 2 | Pengurangan otomatis, peringatan minimum, rekap bulanan | Stok berkurang dari tiga jalur |
| 3 | Permintaan restok | Satu siklus pengajuan sampai penerimaan berjalan |
| 4 | Tiket kendala | Pegawai membuat, admin menyelesaikan |
| 5 | Kesiapan go-live | Checklist di 3.6 diperiksa |
| 6 | Data contoh demo, uji alur penuh, tangkapan layar | Keenam poin punya bukti |
| 7 | Diagram dan bab laporan | Keenam poin punya teori dan bukti |

Langkah 1–3 berurutan. Langkah 4 berdiri sendiri. Bab 1–3 laporan bisa dicicil sejak awal.

## 6. Yang perlu dipastikan

1. Dosen menerima aplikasi buatan sendiri, atau wajib ERP *open source*?
2. Apakah ada format laporan dari dosen? Jika ada, susunan di bagian 4 disesuaikan.
3. Bagaimana bahan pengusir diminta dan diterima di tempat magang? Jika berbeda dari alur di 3.5, alurnya diubah (sebelum langkah 3).
