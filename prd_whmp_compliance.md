# PRD v2.2 — Kesesuaian Aplikasi dengan WHMP Juanda 2025

| Informasi | Keterangan |
| :--- | :--- |
| **Versi** | 2.2 (rancangan, belum disetujui). Melengkapi `prd_revisi_birdstrike.md` (v2.1) |
| **Tanggal** | 13 Desember 2026 |
| **Sumber** | WHMP Bandara Internasional Juanda 2025, surat API.3820/KB.02.16/2025/SUB-B tanggal 28 November 2025 (96 halaman) |
| **Metode** | Seluruh halaman PDF dibaca; klaim tentang aplikasi dicek ke kode dan database pengembangan |
| **Aturan konflik (usulan)** | Untuk hal yang diatur WHMP (matriks risiko, pelaporan, peran), WHMP yang diikuti karena merupakan dokumen resmi bagian dari Aerodrome Manual |

Nomor halaman di dokumen ini adalah halaman PDF (hlm.).

---

## 1. Kesimpulan

Aplikasi sudah kuat di **pencatatan lapangan, peta risiko, dan statistik**. Aplikasi belum mendukung sisi **kepatuhan dan tata kelola** WHMP: penilaian risiko resmi, register bahaya, alur eskalasi dan pelaporan kejadian, pelatihan, komite, serta evaluasi tahunan.

Tiga hal paling penting:

1. **Matriks risiko di aplikasi berbeda dari matriks resmi.** Skor di Berita Acara tidak bisa dipertanggungjawabkan ke WHMP.
2. **Pelatihan personel adalah satu-satunya jenis butir berstatus "Tidak" di matriks kepatuhan WHMP** (hlm. 87 dan 93).
3. **Ada data tampilan yang keliru di aplikasi saat ini** (bagian 3). Ini harus diperbaiki sebelum rilis, terlepas dari WHMP.

---

## 2. Matriks Kesesuaian

### 2.1 Tidak sesuai (sudah ada, tetapi berbeda dari WHMP)

> **Status 13 Des 2026:** T1–T4 sudah disesuaikan (W2). T5 menunggu W1.

| # | WHMP | Aplikasi saat ini | Dampak |
| :--- | :--- | :--- | :--- |
| T1 | Matriks 5×5, skor 1–25 dari tabel, 5 kelas: 1–5 Low, 6–11 Low to Moderate, 12–15 Moderate, 16–19 Moderate to High, 20–25 High (hlm. 39–40) | `IcaoRiskMatrixService`: P 1–4 × S 1–4, dipotong maksimal 12, 4 kelas (rendah–kritis) | Tinggi |
| T2 | Kemungkinan dari jumlah hari per tahun spesies teramati; 5 level (hlm. 36) | Kemungkinan dari jumlah ekor pada satu laporan + hotspot | Tinggi |
| T3 | Dampak = nilai massa tubuh × nilai ukuran kawanan (hlm. 37–39) | Dampak dari zona × kata kunci nama | Tinggi |
| T4 | Pergerakan burung: cangak 06.00–08.00, blekok 07.00–10.00, kuntul 08.00–10.00, sore 16.30–17.30 (hlm. 14) | Jam aktif 05.00–08.00 dan 16.00–18.00 (`config/whms_risk.php`). **Pukul 08.00–10.00 tidak dihitung aktif**, padahal kuntul dan blekok berisiko tinggi | Tinggi |
| T5 | 59 jenis burung, 11 mamalia, 12 herpetofauna, dengan lokasi airside/landside/KKOP (hlm. 18–32) | Katalog 13 entri (duplikat dan kategori kosong sudah dirapikan di W0) | Sedang |

### 2.2 Belum ada

| # | Kebutuhan WHMP | Rujukan | Prioritas |
| :--- | :--- | :--- | :--- |
| B1 | Register HIRA: kondisi/aksi tak aman, risiko awal, mitigasi, risiko residual, PIC, sumber, dokumentasi | Lampiran 2, hlm. 73–76 | Must |
| B2 | Alur eskalasi: bila kawanan tidak terkendali, lapor ATC, pilot diberi tahu, putuskan NOTAM | Gambar 3.1, hlm. 49 | Must |
| B3 | Status pelaporan kejadian ke GM, Safety & RFF Group Head, OTBAN III, DJU (IMSIS), dan data untuk ICAO IBIS | hlm. 53–55, 89 | Must |
| B4 | Klasifikasi incident / serious incident / accident; pelaporan sisa-sisa satwa dan temuan inspeksi | hlm. 46, 53 | Must |
| B5 | Catatan pelatihan personel dan persentase yang sudah dilatih (12 materi) | hlm. 55–57, 87, 93 | Must |
| B6 | Program pencegahan: 5 strategi, 28 kegiatan dengan status pelaksanaan | Tabel 3.2, hlm. 52 | Should |
| B7 | Komite WHM: rapat minimal 1× setahun, agenda, notulen, tindak lanjut | hlm. 47–48 | Should |
| B8 | Indikator evaluasi: kelengkapan laporan, % spesies teridentifikasi, % personel terlatih, % tindakan selesai, frekuensi rapat | hlm. 62–63 | Should |
| B9 | Tinjauan tahunan: perbandingan antar tahun, temuan audit, tindakan korektif | hlm. 58–61 | Should |
| B10 | Kontak petugas penanggung jawab (nama dan nomor telepon, jam kerja dan di luar jam kerja) | hlm. 85 | Should |
| B11 | Peran selain admin dan pegawai: pimpinan (baca saja), SMS, Teknik/Environment, AOCH | hlm. 42–46 | Should |
| B12 | Informasi musiman untuk publikasi AIP/AIS | hlm. 54, 83 | Could |

### 2.3 Sebagian

| # | WHMP | Sudah ada | Kurang |
| :--- | :--- | :--- | :--- |
| S1 | Logbook memuat area patroli, jumlah, lokasi, spesies, tindakan dan hasil, petugas, waktu mulai dan selesai dinas, cuaca (hlm. 59) | Semua selain dinas | Sesi patroli (mulai, selesai, area) |
| S2 | Patroli dan pengusiran 6× sehari oleh ARFF (hlm. 88) | Peringatan bila observasi kosong | Kepatuhan jumlah patroli per hari |
| S3 | Radius pengelolaan komite 13 km; 7 lokasi habitat luar bandara (hlm. 17–18, 47) | Attractor di dalam grid A–L × 1–29 | Lokasi di luar grid tidak bisa dicatat |
| S4 | Zona pemantauan 1–4 (hlm. 14) | Titik P1–P9 (grid masih perkiraan) | Pemetaan zona 1–4 |
| S5 | Rumput ± 20 cm, pagar perimeter, drainase, sampah, pond dipelihara (hlm. 43, 75) | Mitigasi dicatat setelah dilakukan | Jadwal, inspeksi berkala, penugasan ke unit Teknik |
| S6 | Kejadian dicatat lengkap (hlm. 53) | `histori_birdstrike`: waktu, runway, fase, bagian, spesies, kerusakan | Maskapai, nomor penerbangan, registrasi, uraian kerusakan, foto, pelapor |
| S7 | Rekap bulanan oleh SMS untuk analisis tren (hlm. 53, 59) | Bundel logbook PDF, ekspor Excel, dashboard | Rekap perubahan populasi per bulan dengan catatan review |

### 2.4 Sudah sesuai

Pencatatan temuan (jenis, jumlah, lokasi grid, foto, cuaca), perilaku/arah/ketinggian satwa, log pengusiran, near-miss, statistik tren dan lokasi, peta sebaran, attractor, mitigasi, dan Berita Acara. Ini juga menjawab dua kegiatan di Tabel 3.2: digitalisasi laporan bird strike dan sistem monitoring pergerakan burung.

### 2.5 Di luar lingkup perangkat lunak

Pekerjaan fisik (jaring, pond, pemotongan rumput, predator alami, peralatan pengusir) dikerjakan unit terkait. Aplikasi hanya mencatat rencana, status, dan buktinya.

---

## 3. Cacat yang Ditemukan di Aplikasi

> **Status 13 Des 2026:** C1–C3 selesai (W0), diuji di `TampilanWaktuWibTest` dan `RapikanKatalogSatwaTest`.

| # | Temuan | Lokasi |
| :--- | :--- | :--- |
| C1 | Kolom "Call ATC" selalu "TIDAK" (teks tetap, bukan data) | `resources/views/admin/verifikasi/sub-patroli.blade.php` |
| C2 | Jam yang tampil adalah `created_at` dalam UTC tetapi diberi label WIB (selisih 7 jam) | `sub-patroli.blade.php`, `table-logbook.blade.php`; `sub-backup-temuan.blade.php`. Saat diperbaiki ternyata juga terjadi di riwayat BA petugas, cetak BA, waktu tanggapan, ekspor Excel, footer Statistik, dan riwayat prediksi AI |
| C3 | Katalog satwa berisi duplikat, kategori kosong, dan foto dari URL luar (tidak tampil saat offline) | tabel `jenis_satwa` di database pengembangan |

---

## 4. Ketidakkonsistenan di WHMP (konfirmasi sebelum membangun)

| # | Temuan | Pertanyaan |
| :--- | :--- | :--- |
| D1 | Tabel 2.10 memberi skor dari tabel (P5×S4 = 22), Lampiran 2 memakai perkalian (5×4 = 20) | Cara mana yang resmi? |
| D2 | Lampiran 2 baris I.1: skor residual 16 diberi label "Low to Moderate", padahal 16–19 = Moderate to High | Salah label atau salah skor? |
| D3 | Cangak: Tabel 2.11 menempatkan di P5×S5, Lampiran 2 menilai 16 | Nilai mana yang berlaku? |
| D4 | Pecuk disebut berisiko tinggi di teks (hlm. 40), tetapi di Tabel 2.11 berada di P4×S2 | Mana yang benar? |
| D5 | Kriteria kemungkinan: batas hari "10, 50, 50–100" tumpang tindih | Usulan: ≤10, 11–50, 51–100, 101–200, >200 |
| D6 | Frekuensi patroli ditulis "4 (enam) kali", "6 kali sehari", dan "setiap shift" | Berapa kali dan pada jam berapa? |
| D7 | Program memuat "penyebaran pakan beracun" dan pengendalian satwa yang mungkin dilindungi (mis. elang laut) | Perlu kajian Legal/BKSDA. **Aplikasi tidak boleh menyarankan racun** |
| D8 | WHMP ditinjau minimal 1× setahun; dokumen ini bertanggal November 2025 | Apakah sudah ada edisi 2026? Jika ada, analisis ini harus diulang pada edisi itu |

---

## 5. Tujuan, Non-tujuan, Metrik

**Tujuan**
1. Skor risiko di aplikasi sama dengan WHMP dan bisa diaudit.
2. Setiap kewajiban pencatatan WHMP punya bukti di aplikasi.
3. SMS bisa menyiapkan bahan tinjauan tahunan tanpa rekap manual.

**Non-tujuan**
- Integrasi otomatis ke IMSIS, IBIS, atau penerbitan NOTAM. Aplikasi hanya mencatat status dan menyiapkan data.
- Aplikasi e-learning. Hanya catatan pelatihan.
- Mengganti rumus peluang F2 dan skor zonasi F1 dari v2.1. Keduanya alat prioritas; matriks WHMP adalah penilaian risiko resmi.

| Metrik | Target |
| :--- | :--- |
| Skor aplikasi sama dengan contoh acuan yang disetujui SMS | 100% |
| Kejadian dengan status pelaporan terisi | 100% |
| Personel lapangan dengan catatan pelatihan (ada atau belum) | 100% |
| Indikator hlm. 62 yang dihitung otomatis | ≥ 5 dari 6 |
| Waktu menyiapkan bahan tinjauan tahunan | < 1 jam |

---

## 6. Kebutuhan Fungsional

### W0 — Perbaikan cacat (Must) — selesai 13 Des 2026
- **FR-W0.1** Tampilkan `laporan.jam`; bila kosong, konversi `created_at` ke zona `whms_risk.zona_waktu`.
- **FR-W0.2** Hapus kolom "Call ATC" sampai W3 menyediakan datanya.
- **FR-W0.3** Gabungkan duplikat katalog, isi kategori, pindahkan foto ke penyimpanan lokal (migrasi `rapikan_katalog_jenis_satwa`).

### W1 — Katalog satwa resmi (Must)
- **FR-W1.1** Seeder 82 jenis dari Tabel 2.1–2.3: nama lokal, nama latin, famili, kelompok, lokasi (airside/landside/KKOP). Seeder tidak menimpa perubahan admin.
- **FR-W1.2** Atribut terstruktur: nilai massa (2/4/8/16/32), nilai kawanan (1/2/4), jenis pakan, status dilindungi.
- **FR-W1.3** Form inspeksi dan identifikasi AI memilih dari katalog; nama bebas tetap boleh dan ditandai "perlu dipetakan".

*Terima bila:* semua jenis di Tabel 2.11 ada di katalog; tidak ada nama ganda.

### W2 — Matriks risiko WHMP (Must) — diterapkan 13 Des 2026, menunggu persetujuan D1, D3, D5

Keputusan sementara, semuanya bisa diubah di `config/whmp.php`:
- **D1** skor dibaca dari Tabel 2.10, bukan perkalian. **D3** dan **D4** nilai Tabel 2.11 yang dipakai. **D5** memakai usulan batas hari.
- Spesies di Tabel 2.11 memakai nilai kemungkinan resmi; hari teramati (FR-W2.3) hanya untuk satwa di luar tabel.
- Nilai massa × kawanan untuk layang-layang, walet, elang tikus, anjing, dan sanca adalah perkiraan tim.
- Antrean verifikasi: di dalam kelas risiko yang sama diurutkan menurut lokasi (runway/approach, taxiway/apron, lainnya), lalu jumlah ekor. Skor resmi tidak berubah. Perlu dikonfirmasi ke Safety Manager.
- Belum ada: fitur SMS menimpa nilai dengan alasan (FR-W2.3). `jenis_satwa.tingkat_risiko` di katalog masih skala lama (W1).

- **FR-W2.1** Tabel skor 5×5 dan batas kelas disimpan di config.
- **FR-W2.2** Dampak = massa × kawanan: 2→1, 4→2, 8→3, 16→4, 32–128→5.
- **FR-W2.3** Kemungkinan per spesies dari hari teramati dalam 12 bulan; SMS boleh menimpa dengan alasan. Data demo tidak dihitung.
- **FR-W2.4** Skor laporan lama dibiarkan dan diberi tanda versi matriks; BA yang sudah divalidasi tidak berubah.

*Terima bila:* seluruh 25 sel cocok dengan Tabel 2.10 (atau keputusan D1) dan diuji otomatis.

### W3 — Eskalasi ATC/NOTAM (Must)
- **FR-W3.1** Laporan menanyakan "Kawanan bisa dikendalikan?".
- **FR-W3.2** Bila tidak: catat waktu lapor ATC, penerima, keputusan NOTAM (ya/tidak), nomor, dan masa berlaku.
- **FR-W3.3** Notifikasi ke AOCH/admin; pesan memuat spesies, perkiraan jumlah, lokasi, dan rentang waktu (hlm. 47).
- **FR-W3.4** Berfungsi offline; bila tanpa sinyal, tampilkan pengingat menghubungi ATC lewat radio.

### W4 — Pelaporan kejadian lengkap (Must)
- **FR-W4.1** Klasifikasi incident / serious incident / accident.
- **FR-W4.2** Data tambahan: maskapai, nomor penerbangan, registrasi, uraian kerusakan, foto, sisa satwa, pelapor.
- **FR-W4.3** Checklist penerusan (GM, Safety & RFF Group Head, OTBAN III, DJU/IMSIS) berisi tanggal dan nomor referensi.
- **FR-W4.4** Ekspor satu kejadian ke PDF/Excel untuk diinput ke IMSIS.

### W5 — Pelatihan dan kontak (Must)
- **FR-W5.1** Catatan per personel: tanggal, materi (12 butir hlm. 56), penyelenggara, sertifikat, hasil evaluasi.
- **FR-W5.2** Persentase terlatih per unit dan daftar yang belum.
- **FR-W5.3** Nomor telepon petugas penanggung jawab dan anggota komite.

### W6 — Register HIRA (Must)
- **FR-W6.1** Entri habitat dan spesies sesuai kolom Lampiran 2, per tahun.
- **FR-W6.2** Data awal dari Lampiran 2 (6 habitat dan 8 kelompok satwa), diverifikasi SMS.
- **FR-W6.3** Tertaut ke attractor, mitigasi, dan grid.
- **FR-W6.4** Ekspor dengan format Lampiran 2; salin ke tahun baru untuk ditinjau.

### W7 — Program kerja, patroli, dan penugasan (Should)
- **FR-W7.1** 28 kegiatan Tabel 3.2 dengan PIC, target, frekuensi, status, bukti.
- **FR-W7.2** Sesi patroli (mulai, selesai, petugas, area) dan kepatuhan jumlah patroli harian.
- **FR-W7.3** Tugas ke unit Teknik (rumput, pagar, drainase, sampah) dengan tenggat dan foto.

### W8 — Komite dan evaluasi tahunan (Should)
- **FR-W8.1** Rapat komite: tanggal, peserta, notulen, tindak lanjut.
- **FR-W8.2** Halaman indikator hlm. 62 dan perbandingan antar tahun.
- **FR-W8.3** Temuan audit dan tindakan korektif.
- **FR-W8.4** Paket PDF tinjauan tahunan (indikator, HIRA, tren, rapat, pelatihan).

### W9 — Habitat luar grid dan publikasi musiman (Could)
- **FR-W9.1** Attractor dengan koordinat di luar grid, radius sampai 13 km; 7 lokasi hlm. 17–18 sebagai data awal.
- **FR-W9.2** Ringkasan pola musiman untuk bahan AIP.

### Peran (dipakai W3–W8)

| Peran | Akses |
| :--- | :--- |
| Petugas lapangan (ARFF, AMC, Avsec) | Laporan, patroli, pengusiran, eskalasi |
| SMS | Verifikasi, HIRA, pelatihan, komite, evaluasi |
| Teknik / Environment | Tugas pemeliharaan, attractor, mitigasi |
| AOCH | Eskalasi, NOTAM, pelaporan kejadian |
| Pimpinan | Baca dashboard dan PDF |
| Admin | Pengaturan dan pengguna |

---

## 7. Perubahan Model Data

| Tabel | Perubahan |
| :--- | :--- |
| `jenis_satwa` | Tambah nama latin, famili, lokasi, nilai massa, nilai kawanan, status dilindungi |
| `laporan` | Tambah versi matriks, `sesi_patroli_id`, kawanan terkendali |
| `eskalasi_hazard` | Baru |
| `histori_birdstrike` | Tambah klasifikasi dan data penerbangan |
| `penerusan_kejadian` | Baru |
| `pelatihan`, `peserta_pelatihan` | Baru |
| `hira` | Baru |
| `program_kegiatan`, `sesi_patroli`, `tugas_pemeliharaan` | Baru |
| `rapat_komite`, `tindak_lanjut`, `temuan_audit` | Baru |
| `users` | Peran diperluas; tambah nomor telepon |

---

## 8. Perubahan terhadap PRD v2.1

| Bagian v2.1 | Perubahan |
| :--- | :--- |
| §3 catatan matriks ICAO ("perlu diputuskan mana yang benar") | WHMP sudah mengatur matriksnya: pakai W2 |
| §7.2 jam aktif 05.00–08.00 | Diterapkan 05.00–10.00 (T4); sore tetap 16.00–18.00. Perlu persetujuan Pak Bagus karena memengaruhi hasil peluang |
| F7 Mitigasi | Diperluas oleh W6 dan W7 |
| F8 Attractor | Diperluas oleh W9 |
| F9 Multi-bandara | Tetap ditunda |

---

## 9. Rencana Rilis (usulan)

Rilis v2.1 dijadwalkan 31 Desember 2026. Fitur baru tidak dimasukkan ke rilis itu.

| Tahap | Waktu | Isi |
| :--- | :--- | :--- |
| Sebelum rilis v2.1 | 14–23 Des 2026 | W0, T4 bila disetujui, kirim pertanyaan bagian 4 |
| Tahap 1 | Jan 2027 | W1, W2, W5 |
| Tahap 2 | Feb 2027 | W3, W4, W6 |
| Tahap 3 | Mar 2027 | W7, W8 |
| Backlog | — | W9 |

Bila masa magang berakhir 31 Desember 2026, tahap 1–3 menjadi dokumen serah terima.

---

## 10. Pertanyaan Terbuka dan Risiko

**Pertanyaan**
- [ ] D1–D8 (bagian 4) untuk Safety Manager / SMS.
- [ ] Format data yang diminta IMSIS untuk kejadian satwa liar.
- [ ] Siapa pemegang peran AOCH dan SMS di aplikasi?
- [ ] Apakah Aerodrome Manual dan prosedur PM/SUB-V.AO/P.OR-07 serta PM/SUB.OQS/OQSS-09 bisa diberikan? Keduanya dirujuk WHMP tetapi tidak dilampirkan.
- [ ] Bolehkah isi WHMP disimpan di repositori atau dikirim ke layanan AI? Dokumen ini dokumen internal perusahaan.

**Risiko**

| Risiko | Mitigasi |
| :--- | :--- |
| Lingkup terlalu besar untuk sisa waktu | Hanya W0 sebelum rilis; sisanya bertahap |
| Kemungkinan (W2) dihitung dari data demo | Keluarkan data demo dari perhitungan; hapus sebelum operasional |
| Matriks baru mengubah arti skor lama | Simpan versi matriks; jangan hitung ulang BA tervalidasi |
| Peran baru membuat akses terlalu longgar | Uji otorisasi per peran sebelum rilis |
