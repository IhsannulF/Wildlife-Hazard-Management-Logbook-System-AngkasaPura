@extends('layouts.app')

@section('title', 'Form Pengaduan Satwa Liar — InJourney Airports')

@section('styles')
<style>
  .satwa-check {
    position: absolute;
    top: 10px;
    right: 10px;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    background: #00A9C1;
    color: white;
    font-size: 11px;
    font-weight: bold;
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transform: scale(0.6);
    transition: all 0.2s cubic-bezier(0.34, 1.56, 0.64, 1);
    box-shadow: 0 2px 6px rgba(0,0,0,0.2);
    border: 2px solid #ffffff;
    z-index: 10;
  }
  .satwa-card {
    transition: all 0.2s ease-in-out;
  }
  .satwa-card:hover {
    transform: translateY(-2px);
  }
  .satwa-card.selected {
    border-color: #00A9C1 !important;
    box-shadow: 0 0 0 2px rgba(0,169,193,0.35), 0 4px 12px rgba(0,169,193,0.1) !important;
    background: #ffffff !important;
  }
  .satwa-card.selected .satwa-check {
    opacity: 1;
    transform: scale(1);
  }
  .grid-cell-pulse {
    animation: cellPulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
  }
  @keyframes cellPulse {
    0%, 100% { opacity: 0.95; }
    50% { opacity: 0.65; }
  }
  .juanda-grid-row {
    display: grid;
    grid-template-columns: 32px repeat(29, minmax(32px, 1fr));
    gap: 2px;
    align-items: center;
  }
  .grid-hit-cell:hover {
    fill: rgba(0, 169, 193, 0.25) !important;
    stroke: #00A9C1 !important;
    stroke-width: 1.8 !important;
  }
</style>
@endsection

@section('content')
<div class="min-h-screen bg-slate-50/80 font-sans" style="background-image: url('{{ asset('images/watermark_injourney.jpeg') }}'); background-repeat: repeat; background-size: 280px auto; background-attachment: fixed;">

  <!-- Shared Unified Side Navigation Bar -->
  @include('partials.navbar', ['activePage' => 'create'])

  <!-- TOP UNIFIED PAGE HEADER -->
  @include('partials.page-header', [
    'title' => 'Form Pengaduan Satwa Liar',
    'subtitle' => 'Lengkapi formulir pengamatan satwa liar di area sisi udara bandara secara teliti.',
    'icon' => 'edit_note',
    'maxWidth' => 'max-w-5xl',
    'actions' => '
      <a href="' . (auth()->user()->role === 'admin' ? route('admin.dashboard') : route('user.dashboard')) . '" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg border border-slate-200/90 bg-white text-slate-700 hover:bg-slate-50 transition-colors shadow-2xs">
        <span class="material-symbols-outlined text-base">arrow_back</span>
        Kembali
      </a>
    '
  ])

  <div class="max-w-5xl mx-auto py-6 px-4 sm:px-6">

    @if($errors->any())
      <div class="bg-rose-50 border border-rose-200 text-rose-700 p-4 rounded-2xl mb-6 text-sm">
        <strong class="font-bold flex items-center gap-2 mb-2">
          <svg class="w-4 h-4 text-rose-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
          Mohon periksa kembali isian Anda:
        </strong>
        <ul class="list-disc list-inside space-y-1 text-xs sm:text-sm pl-1">
          @foreach($errors->all() as $err)
            <li>{{ $err }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <form id="mainForm" action="{{ route('laporan.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6" data-officer="{{ auth()->user()->namalengkap ?: auth()->user()->username }}" data-stamp-logo="{{ asset('images/logo_login.png') }}">
      @csrf
      <input type="hidden" name="tanda_tangan" id="tanda_tangan">

      @php
        // Pengaturan isian dari halaman admin "Form Inspeksi"; nilai bawaan dipakai bila belum diatur.
        $fc = collect([
          'nama_petugas' => 'Nama Petugas', 'tanggal' => 'Tanggal Pemantauan', 'kondisi_cuaca' => 'Kondisi Cuaca',
          'unit_kerja' => 'Unit Kerja', 'area_inspeksi' => 'Area Inspeksi', 'ciri_ukuran' => 'Ciri-ciri & Ukuran Satwa Liar',
          'kondisi_apron' => 'Kondisi Ditemukan di Area Sisi Udara', 'aktivitas_satwa' => 'Aktivitas Satwa Liar di Lapangan',
          'tindak_lanjut' => 'Tindak Lanjut Penanganan', 'detail_pengusiran' => 'Detail Metode Pengusiran yang Dilakukan',
        ])->map(fn ($label, $key) => ($fieldConfig[$key] ?? []) + ['label' => $label, 'wajib' => true, 'aktif' => true, 'placeholder' => null])->all();
      @endphp

      <!-- SECTION 1: Identitas -->
      <div class="bg-white/95 backdrop-blur-md rounded-2xl border border-slate-200/90 p-6 sm:p-8 shadow-sm">
        <div class="border-b border-slate-100 pb-4 mb-6">
          <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
            <span class="w-7 h-7 rounded-lg bg-teal-50 text-teal-600 font-bold text-xs flex items-center justify-center border border-teal-200">1</span>
            Bagian 1 — Identitas & Kondisi Pemantauan
          </h2>
          <p class="text-xs text-slate-500 mt-1 pl-9">Informasi umum jadwal dan lokasi inspeksi petugas</p>
        </div>

        @include('partials.weather-widget', ['class' => 'mb-5 !bg-slate-50/60'])
        @foreach(['cuaca_suhu_c', 'cuaca_kelembapan_persen', 'cuaca_angin_kmh', 'cuaca_kode'] as $weatherField)
          <input type="hidden" name="{{ $weatherField }}" value="{{ old($weatherField) }}" data-weather-field="{{ $weatherField }}">
        @endforeach

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
          @if($fc['nama_petugas']['aktif'])
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-2">{{ $fc['nama_petugas']['label'] }} @include('partials.form-field-badge', ['wajib' => $fc['nama_petugas']['wajib']])</label>
            <input type="text" name="nama_petugas" @required($fc['nama_petugas']['wajib']) value="{{ old('nama_petugas', $user->namalengkap ?: $user->username) }}" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white transition-all">
          </div>
          @endif

          <div>
            <label class="block text-xs font-bold text-slate-700 mb-2">{{ $fc['tanggal']['label'] }} <span class="text-rose-500">*</span></label>
            <input type="date" name="tanggal" value="{{ old('tanggal', now(config('whms_risk.zona_waktu'))->format('Y-m-d')) }}" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white transition-all" required>
          </div>

          <div>
            <label for="inputJamPengamatan" class="block text-xs font-bold text-slate-700 mb-2">Jam Pengamatan (WIB) <span class="text-rose-500">*</span></label>
            <input type="time" name="jam" id="inputJamPengamatan" value="{{ old('jam', now(config('whms_risk.zona_waktu'))->format('H:i')) }}" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white transition-all" required>
            <p class="text-[11px] text-slate-500 mt-1">Jam saat satwa terlihat, bukan jam laporan dikirim. Dipakai untuk prediksi risiko per jam.</p>
          </div>

          @if($fc['kondisi_cuaca']['aktif'])
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-2">{{ $fc['kondisi_cuaca']['label'] }} @include('partials.form-field-badge', ['wajib' => $fc['kondisi_cuaca']['wajib']])</label>
            <select name="kondisi_cuaca" data-weather-autofill @required($fc['kondisi_cuaca']['wajib']) class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white transition-all">
              <option value="">-- Pilih Kondisi Cuaca --</option>
              @foreach($kondisi_cuaca_opt as $c)
                <option value="{{ $c }}" {{ old('kondisi_cuaca') == $c ? 'selected' : '' }}>{{ $c }}</option>
              @endforeach
            </select>
            <p data-weather-autofill-hint="kondisi_cuaca" class="hidden text-[11px] text-teal-700 mt-1.5"></p>
          </div>
          @endif

          @if($fc['unit_kerja']['aktif'])
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-2">{{ $fc['unit_kerja']['label'] }} @include('partials.form-field-badge', ['wajib' => $fc['unit_kerja']['wajib']])</label>
            <select name="unit_kerja" @required($fc['unit_kerja']['wajib']) class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white transition-all">
              <option value="">-- Pilih Unit Kerja --</option>
              @foreach($unit_kerja_opt as $u)
                <option value="{{ $u }}" {{ old('unit_kerja', $unitKerjaUser) == $u ? 'selected' : '' }}>{{ $u }}</option>
              @endforeach
            </select>
          </div>
          @endif

          @if($fc['area_inspeksi']['aktif'])
          <div class="sm:col-span-2">
            <label class="block text-xs font-bold text-slate-700 mb-2">{{ $fc['area_inspeksi']['label'] }} @include('partials.form-field-badge', ['wajib' => $fc['area_inspeksi']['wajib']])</label>
            <select name="area_inspeksi" @required($fc['area_inspeksi']['wajib']) class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white transition-all">
              <option value="">-- Pilih Area Inspeksi --</option>
              @foreach($area_opt as $a)
                <option value="{{ $a }}" {{ old('area_inspeksi') == $a ? 'selected' : '' }}>{{ $a }}</option>
              @endforeach
            </select>
          </div>
          @endif
        </div>
      </div>

      <!-- SECTION 2: Pengamatan Satwa & Foto Burung -->
      <div class="bg-white/95 backdrop-blur-md rounded-2xl border border-slate-200/90 p-6 sm:p-8 shadow-sm relative z-30">
        <div class="border-b border-slate-100 pb-4 mb-6">
          <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
            <span class="w-7 h-7 rounded-lg bg-teal-50 text-teal-600 font-bold text-xs flex items-center justify-center border border-teal-200">2</span>
            Bagian 2 — Pengamatan Satwa & Foto Burung
          </h2>
          <p class="text-xs text-slate-500 mt-1 pl-9">Ambil foto burung dan tentukan jenis burung, jumlah, dan grid lokasi</p>
        </div>

        <div class="space-y-5">
          <!-- 1. Foto Burung -->
          <div>
            <div class="flex items-center justify-between mb-2">
              <label class="block text-xs font-bold text-slate-700">Foto Burung <span class="text-rose-500">*</span></label>
              <span id="fotoStatusBadge" class="text-xs text-slate-400">Wajib terlampir</span>
            </div>

            <!-- Preview Foto -->
            <div id="fotoPreviewContainer" class="w-full rounded-xl border border-dashed border-slate-300 bg-slate-50/70 p-4 flex flex-col items-center justify-center text-center transition-all min-h-[190px]">
              
              <!-- Placeholder State -->
              <div id="fotoPlaceholder" class="flex flex-col items-center justify-center py-4">
                <div class="w-12 h-12 rounded-xl bg-teal-50 border border-teal-200 flex items-center justify-center text-teal-600 mb-2">
                  <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                    <circle cx="12" cy="13" r="3" />
                  </svg>
                </div>
                <div class="font-bold text-slate-800 text-sm mb-0.5">Belum Ada Foto Burung</div>
                <p class="text-xs text-slate-500">Ambil foto langsung dengan kamera HP atau unggah dari galeri.</p>
              </div>

              <!-- Filled State -->
              <div id="fotoPreviewFilled" class="hidden w-full flex-col items-center">
                <div class="w-full max-h-[320px] rounded-lg overflow-hidden bg-slate-900 border border-slate-200 flex items-center justify-center">
                  <img id="fotoPreviewImg" src="" alt="Preview Foto" class="w-full max-h-[320px] object-contain">
                </div>
                <div class="w-full mt-2.5 pt-2 border-t border-slate-200 flex items-center justify-between gap-2 flex-wrap text-left">
                  <div class="min-w-0">
                    <div id="fotoNamaFile" class="font-bold text-xs text-slate-800 truncate">foto_burung.jpg</div>
                    <div id="fotoUkuranFile" class="text-[11px] text-slate-500">Ukuran: -</div>
                  </div>
                  <div class="flex items-center gap-2">
                    <button type="button" onclick="klikAmbilFoto()" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold cursor-pointer transition-colors">
                      Ganti Foto
                    </button>
                    <button type="button" onclick="hapusFotoBurung()" class="px-2.5 py-1.5 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold transition-colors cursor-pointer">
                      Hapus
                    </button>
                  </div>
                </div>
              </div>

            </div>

            <!-- Tombol Kamera & Galeri (Kompak, Rapi & Jelas Terlihat) -->
            <div class="grid grid-cols-2 gap-2.5 mt-2.5">
              <!-- Tombol Kamera Cerdas (HP: Kamera HP, Laptop: Webcam di Layar) -->
              <button type="button" onclick="klikAmbilFoto()" style="background-color: #00A9C1 !important; color: #ffffff !important;" class="py-2.5 px-3 rounded-lg hover:opacity-90 active:scale-[0.98] font-bold text-xs sm:text-sm flex items-center justify-center gap-1.5 cursor-pointer shadow-xs transition-all text-center select-none">
                <svg class="w-4 h-4 shrink-0" style="color: #ffffff !important;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                  <circle cx="12" cy="13" r="3" />
                </svg>
                <span style="color: #ffffff !important;">Ambil Foto (Kamera)</span>
              </button>

              <!-- Tombol Galeri via direct label touch -->
              <label for="inputGaleriFoto" style="background-color: #ffffff !important; color: #334155 !important; border: 1px solid #cbd5e1 !important;" class="py-2.5 px-3 rounded-lg hover:bg-slate-50 active:bg-slate-100 font-bold text-xs sm:text-sm flex items-center justify-center gap-1.5 cursor-pointer shadow-xs active:scale-[0.98] transition-all text-center select-none">
                <svg class="w-4 h-4 shrink-0" style="color: #64748b !important;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                <span style="color: #334155 !important;">Upload Galeri</span>
              </label>
            </div>

            <!-- Tombol Identifikasi Satwa via AI (Gemini Vision) -->
            <div class="mt-2.5">
              <button type="button" 
                      id="btnAiIdentifySpecies" 
                      onclick="runAiSpeciesIdentification()" 
                      class="w-full py-2.5 px-3 rounded-xl border border-cyan-300 bg-cyan-50/80 hover:bg-cyan-100 text-[#007fa3] font-bold text-xs sm:text-sm flex items-center justify-center gap-2 cursor-pointer shadow-2xs transition-all active:scale-[0.98] select-none"
                      title="Identifikasi spesies satwa otomatis dan dapatkan rekomendasi SOP pengusiran ICAO menggunakan AI Gemini Vision">
                <span class="material-symbols-outlined text-lg text-[#00A9C1]" id="iconAiIdentify">auto_awesome</span>
                <span id="textAiIdentify">Identifikasi Satwa via AI (Gemini Vision)</span>
              </button>
            </div>

            <!-- Panel Hasil Identifikasi AI -->
            <x-ai.species-result />

            <!-- Hidden Inputs untuk AI Identifikasi -->
            <input type="hidden" name="ai_identifikasi_id" id="aiIdentifikasiId" value="">
            <input type="hidden" name="satwa[0][nama_latin]" id="aiInputNamaLatin" value="">
            <input type="hidden" name="satwa[0][sumber_identifikasi]" id="aiInputSumberIdentifikasi" value="manual">

            <!-- Hidden File Inputs (Tersembunyi total tanpa teks inline default browser) -->
            <input type="file" id="inputKameraBelakang" name="satwa[0][foto]" accept="image/*" capture="environment" style="display: none !important;" class="hidden" onchange="handleFileSelected(this)">
            <input type="file" id="inputGaleriFoto" accept="image/*" style="display: none !important;" class="hidden" onchange="handleFileSelected(this)">
            <input type="file" name="satwa[0][foto]" id="formSatwaFotoInput" style="display: none !important;" class="hidden" accept="image/*">
            <input type="file" name="foto_lainnya[]" id="formFotoLainnyaInput" style="display: none !important;" class="hidden" accept="image/*">
            {{-- Lokasi GPS perangkat & waktu saat foto bukti diambil/diunggah (diisi whms-photo-stamp.js) --}}
            <input type="hidden" name="gps_lat" id="fotoGpsLat">
            <input type="hidden" name="gps_lng" id="fotoGpsLng">
            <input type="hidden" name="gps_akurasi_m" id="fotoGpsAkurasi">
            <input type="hidden" name="foto_diambil_at" id="fotoDiambilAt">
            <input type="hidden" name="foto_sumber" id="fotoSumber">

          </div>

          <!-- 2. Pilihan Jenis Burung (Dropdown Interaktif dengan Search & Pagination 8 Item per Slide) -->
          <div class="relative z-40" id="dropdownBurungContainer">
            <label class="block text-xs font-bold text-slate-700 mb-2">
              Jenis Burung <span class="text-rose-500">*</span>
            </label>

            <!-- Hidden input untuk pengiriman form & validasi submit -->
            <input type="hidden" name="satwa[0][nama]" id="selectJenisBurung" value="{{ old('satwa.0.nama', '') }}" required>

            <!-- Tombol Trigger Dropdown (Desain serasi dengan dropdown form lainnya) -->
            <button type="button" 
                    id="btnTriggerBurung" 
                    onclick="toggleBurungDropdown()" 
                    class="w-full px-4 py-2.5 bg-slate-50 hover:bg-white border border-slate-200 rounded-xl text-sm flex items-center justify-between text-left cursor-pointer transition-all focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white shadow-2xs">
              <div class="flex items-center gap-2.5 min-w-0 pr-2">
                <span id="triggerBurungDot" class="w-2 h-2 rounded-full {{ old('satwa.0.nama') ? 'bg-teal-500' : 'bg-slate-300' }} shrink-0"></span>
                <span id="triggerBurungText" class="truncate font-medium {{ old('satwa.0.nama') ? 'text-slate-800' : 'text-slate-500' }}">
                  {{ old('satwa.0.nama', '-- Pilih Jenis Burung --') }}
                </span>
              </div>
              <svg id="chevronBurung" class="w-4 h-4 text-slate-400 shrink-0 transition-transform duration-200" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
              </svg>
            </button>

            <!-- Panel Dropdown Menu (Membuka ke bawah seperti dropdown lainnya, z-50 melayang di atas bagian form lainnya) -->
            <div id="menuBurungDropdown" 
                 onclick="event.stopPropagation()"
                 class="hidden absolute left-0 right-0 top-full mt-1.5 z-50 bg-white border border-slate-200 rounded-2xl shadow-2xl overflow-hidden flex flex-col">
              
              <!-- Kolom Search Real-Time -->
              <div class="p-2.5 border-b border-slate-100 bg-slate-50/80 shrink-0">
                <div class="relative">
                  <input type="text" 
                         id="inputSearchBurung" 
                         oninput="onSearchBurungRealtime(this.value)" 
                         placeholder="Cari nama burung atau nama ilmiah..." 
                         autocomplete="off"
                         class="w-full pl-8 pr-8 py-2 bg-white border border-slate-200 rounded-xl text-xs sm:text-sm placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500">
                  <svg class="w-4 h-4 text-slate-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                  </svg>
                  <button type="button" 
                          id="btnResetSearchBurung" 
                          onclick="resetSearchBurung()" 
                          class="hidden absolute right-2.5 top-2.5 text-slate-400 hover:text-slate-600 cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                  </button>
                </div>
              </div>

              <!-- Daftar Jenis Burung (Maksimal 5 item per slide/halaman) -->
              <div id="listBurungContainer" class="p-1 divide-y divide-slate-50 overflow-y-auto max-h-[260px]">
                <!-- Item burung dirender dinamis via renderBurungList() -->
              </div>

              <!-- Navigasi Pagination di bagian bawah -->
              <div id="paginationBurungFooter" class="px-3 py-2 bg-slate-50 border-t border-slate-100 flex items-center justify-between text-xs text-slate-600 shrink-0">
                <span id="burungPageInfo" class="text-[11px] font-medium text-slate-500 truncate">
                  Memuat data...
                </span>
                <div class="flex items-center gap-1.5 shrink-0">
                  <button type="button" 
                          id="btnBurungPrev" 
                          onclick="changeBurungPage(-1, event)" 
                          class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 active:bg-slate-200 font-semibold text-slate-700 disabled:opacity-35 disabled:cursor-not-allowed cursor-pointer transition-colors flex items-center gap-1">
                    <span id="btnBurungPrevText">‹ Prev</span>
                  </button>
                  <span id="burungCurrentPageBadge" class="px-2 py-0.5 rounded-md bg-white border border-slate-200 text-slate-700 font-bold text-[11px]">
                    1 / 1
                  </span>
                  <button type="button" 
                          id="btnBurungNext" 
                          onclick="changeBurungPage(1, event)" 
                          class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 active:bg-slate-200 font-semibold text-teal-600 hover:text-teal-700 disabled:opacity-35 disabled:cursor-not-allowed cursor-pointer transition-colors flex items-center gap-1">
                    <span id="btnBurungNextText">Slide Selanjutnya (Next) ›</span>
                  </button>
                </div>
              </div>
            </div>

            <!-- Mini Specimen Info Card (Optional) -->
            <div id="satwaInfoPill" class="hidden mt-2 bg-slate-50 border border-slate-200 rounded-xl p-2.5 flex items-center justify-between gap-3 text-xs">
              <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 rounded-lg overflow-hidden bg-slate-200 shrink-0 border border-slate-200">
                  <img id="satwaPillThumb" src="" class="w-full h-full object-cover">
                </div>
                <div class="min-w-0">
                  <div id="satwaPillNama" class="font-bold text-slate-800 truncate"></div>
                  <div id="satwaPillLatin" class="text-slate-500 italic text-[11px] truncate"></div>
                </div>
              </div>
              <div class="shrink-0">
                <span id="satwaPillRisiko" class="inline-flex items-center text-[10px] font-bold px-2 py-0.5 rounded-md bg-teal-50 text-teal-700 border border-teal-200">
                  Risiko Sedang
                </span>
              </div>
            </div>
          </div>

          <!-- 3. Pilihan Jumlah Burung -->
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-2">Jumlah Burung <span class="text-rose-500">*</span></label>
            <div class="flex items-center gap-3">
              <div class="inline-flex items-center bg-slate-50 border border-slate-200 rounded-xl overflow-hidden shadow-2xs">
                <button type="button" onclick="stepJumlahBurung(-1)" class="w-10 h-10 bg-white hover:bg-slate-100 active:bg-slate-200 text-slate-700 font-bold text-base flex items-center justify-center transition-colors border-r border-slate-200 select-none cursor-pointer">
                  −
                </button>
                <input type="number" name="satwa[0][lokasi][0][jumlah]" id="inputJumlahBurung" value="{{ old('satwa.0.lokasi.0.jumlah', 1) }}" min="1" step="1" class="w-20 h-10 bg-white text-center font-bold text-sm text-slate-800 focus:outline-none select-all" required oninput="if(this.value < 1) this.value = 1;">
                <button type="button" onclick="stepJumlahBurung(1)" class="w-10 h-10 bg-white hover:bg-slate-100 active:bg-slate-200 text-slate-700 font-bold text-base flex items-center justify-center transition-colors border-l border-slate-200 select-none cursor-pointer">
                  +
                </button>
              </div>
              <span class="text-xs text-slate-500">Ekor / Individu</span>
            </div>
          </div>

          <!-- 3b. Perilaku Kawanan (untuk prediksi risiko bird strike) -->
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
              <label for="selectPerilakuBurung" class="block text-xs font-bold text-slate-700 mb-2">Perilaku</label>
              <select name="satwa[0][lokasi][0][perilaku]" id="selectPerilakuBurung" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white transition-all">
                <option value="">-- Pilih --</option>
                @foreach(\App\Models\DetailSatwa::PERILAKU as $value => $label)
                  <option value="{{ $value }}" @selected(old('satwa.0.lokasi.0.perilaku') === $value)>{{ $label }}</option>
                @endforeach
              </select>
            </div>
            <div>
              <label for="selectArahTerbang" class="block text-xs font-bold text-slate-700 mb-2">Arah Terbang</label>
              <select name="satwa[0][lokasi][0][arah_terbang]" id="selectArahTerbang" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white transition-all">
                <option value="">-- Tidak terbang / tidak tahu --</option>
                @foreach(\App\Models\DetailSatwa::ARAH_TERBANG as $value => $label)
                  <option value="{{ $value }}" @selected(old('satwa.0.lokasi.0.arah_terbang') === $value)>{{ $label }} ({{ $value }})</option>
                @endforeach
              </select>
            </div>
            <div>
              <label for="selectKetinggian" class="block text-xs font-bold text-slate-700 mb-2">Ketinggian</label>
              <select name="satwa[0][lokasi][0][ketinggian]" id="selectKetinggian" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white transition-all">
                <option value="">-- Pilih --</option>
                @foreach(\App\Models\DetailSatwa::KETINGGIAN as $value => $label)
                  <option value="{{ $value }}" @selected(old('satwa.0.lokasi.0.ketinggian') === $value)>{{ $label }}</option>
                @endforeach
              </select>
            </div>
          </div>

          <!-- 4. Pilihan Grid (Kolom Input Teks Kosong) -->
          <div>
            <div class="flex items-center justify-between mb-2">
              <label for="selectGridBurung" class="block text-xs font-bold text-slate-700">Pilihan Grid <span class="text-rose-500">*</span></label>
              <button type="button" onclick="scrollKePetaBagian3()" class="text-xs font-semibold text-[#00A9C1] hover:underline flex items-center gap-1 cursor-pointer">
                <span>🗺 Lihat / Pilih di Peta</span>
              </button>
            </div>
            
            <input type="text" 
                   name="satwa[0][lokasi][0][grid]" 
                   id="selectGridBurung" 
                   value="{{ old('satwa.0.lokasi.0.grid', '') }}" 
                   placeholder="Ketik nomor grid (misal: K-10, D-9) atau klik peta di bawah" 
                   class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-sm font-semibold text-slate-800 placeholder:text-slate-400 placeholder:font-normal focus:outline-none focus:ring-2 focus:ring-[#00A9C1] focus:border-[#00A9C1] transition-all uppercase" 
                   oninput="onGridTextInput(this.value)" 
                   required>

            <div id="gridPillSummary" class="text-xs text-slate-500 mt-1.5 flex items-center gap-1">
              <span>Grid Terpilih: <strong id="gridPillText" class="text-slate-800 font-semibold">{{ old('satwa.0.lokasi.0.grid') ? ('Grid ' . old('satwa.0.lokasi.0.grid')) : '-' }}</strong></span>
            </div>
          </div>

          <!-- 5. Titik Pengamatan P1–P9 (otomatis dari grid terdekat, bisa dikoreksi) -->
          <div>
            <label for="selectTitikPengamatan" class="block text-xs font-bold text-slate-700 mb-2">Titik Pengamatan</label>
            <select name="titik_pengamatan_id" id="selectTitikPengamatan" onchange="this.dataset.manual = this.value ? '1' : ''" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white transition-all" @if(old('titik_pengamatan_id')) data-manual="1" @endif>
              <option value="">Otomatis dari grid</option>
              @foreach($titik_pengamatan_opt as $titik)
                <option value="{{ $titik->id }}" @selected((string) old('titik_pengamatan_id') === (string) $titik->id)>{{ $titik->kode }} — {{ $titik->nama }} (Grid {{ $titik->grid }})</option>
              @endforeach
            </select>
            @error('titik_pengamatan_id')
              <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
            @enderror
            <p class="text-[11px] text-slate-500 mt-1">Terisi otomatis dari titik terdekat grid temuan; ubah bila Anda mengamati dari titik lain.</p>
          </div>
        </div>
      </div>

      <!-- Live Camera Viewfinder Modal -->
      <div id="liveCameraModal" class="hidden fixed inset-0 z-50 bg-black/80 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-slate-900 border border-slate-700 rounded-2xl w-full max-w-lg overflow-hidden shadow-2xl flex flex-col">
          <div class="px-4 py-3 bg-slate-800/90 border-b border-slate-700 flex items-center justify-between text-white">
            <div class="flex items-center gap-2">
              <span class="w-2.5 h-2.5 rounded-full bg-rose-500 animate-pulse"></span>
              <span class="font-bold text-xs sm:text-sm">Kamera Langsung di Layar</span>
            </div>
            <button type="button" onclick="tutupLiveKameraModal()" class="text-slate-400 hover:text-white p-1 rounded-lg cursor-pointer">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
          </div>
          
          <div class="relative bg-black flex items-center justify-center min-h-[300px] max-h-[65vh] overflow-hidden">
            <video id="liveCameraVideo" autoplay playsinline class="w-full h-full object-cover"></video>
            <canvas id="liveCameraCanvas" class="hidden"></canvas>
            <div id="cameraLoadingHint" class="absolute inset-0 flex flex-col items-center justify-center text-white text-xs bg-slate-900 gap-2">
              <svg class="w-8 h-8 animate-spin text-teal-400" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
              <span>Mengaktifkan kamera...</span>
            </div>
          </div>

          <div class="p-4 bg-slate-900 border-t border-slate-800 flex items-center justify-around">
            <button type="button" onclick="switchKameraLive()" id="btnSwitchCamera" class="p-3 rounded-full bg-slate-800 hover:bg-slate-700 text-white text-xs flex items-center justify-center cursor-pointer" title="Putar Kamera Depan / Belakang">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            </button>

            <button type="button" onclick="ambilFotoDariLiveVideo()" class="w-16 h-16 rounded-full bg-white border-4 border-teal-500 shadow-lg active:scale-90 transition-transform flex items-center justify-center text-teal-600 cursor-pointer" title="Jepret Foto">
              <div class="w-12 h-12 rounded-full bg-teal-500"></div>
            </button>

            <button type="button" onclick="tutupLiveKameraModal()" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold cursor-pointer">
              Tutup
            </button>
          </div>
        </div>
      </div>

      <!-- SECTION 3: Denah Gridmap Bandara Interaktif -->
      <div id="petaKoordinatSection" class="bg-white/95 backdrop-blur-md rounded-2xl border border-slate-200/90 p-6 sm:p-8 shadow-sm scroll-mt-6 relative z-10">
        <div class="border-b border-slate-100 pb-4 mb-6">
          <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
            <span class="w-7 h-7 rounded-lg bg-teal-50 text-teal-600 font-bold text-xs flex items-center justify-center border border-teal-200">3</span>
            Bagian 3 — Peta Koordinat Grid Sisi Udara Bandara
          </h2>
          <p class="text-xs text-slate-500 mt-1 pl-9">Gunakan peta grid interaktif apron/runway Bandara Juanda berikut untuk menentukan kode grid lokasi secara cepat dan presisi</p>
        </div>

        @include('partials.grid-map-picker')
      </div>

      <!-- SECTION 4: Detail Kondisi & Tindak Lanjut -->
      <div class="bg-white/95 backdrop-blur-md rounded-2xl border border-slate-200/90 p-6 sm:p-8 shadow-sm">
        <div class="border-b border-slate-100 pb-4 mb-6">
          <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
            <span class="w-7 h-7 rounded-lg bg-teal-50 text-teal-600 font-bold text-xs flex items-center justify-center border border-teal-200">4</span>
            Bagian 4 — Kondisi & Tindakan Pengusiran
          </h2>
          <p class="text-xs text-slate-500 mt-1 pl-9">Rincian kondisi satwa dan metode pengendalian yang dilakukan</p>
        </div>

        <div class="space-y-4">
          @if($fc['ciri_ukuran']['aktif'])
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-2">{{ $fc['ciri_ukuran']['label'] }} @include('partials.form-field-badge', ['wajib' => $fc['ciri_ukuran']['wajib']])</label>
            <textarea name="ciri_ukuran" @required($fc['ciri_ukuran']['wajib']) rows="3" placeholder="{{ $fc['ciri_ukuran']['placeholder'] ?: 'Deskripsikan morfologi dan ukuran fisik satwa...' }}" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white transition-all">{{ old('ciri_ukuran') }}</textarea>
          </div>
          @endif

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            @if($fc['kondisi_apron']['aktif'])
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-2">{{ $fc['kondisi_apron']['label'] }} @include('partials.form-field-badge', ['wajib' => $fc['kondisi_apron']['wajib']])</label>
              <select name="kondisi_apron" @required($fc['kondisi_apron']['wajib']) class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white transition-all">
                <option value="">-- Pilih Kondisi --</option>
                @foreach($kondisi_apron_opt as $kp)
                  <option value="{{ $kp }}" {{ old('kondisi_apron') == $kp ? 'selected' : '' }}>{{ $kp }}</option>
                @endforeach
              </select>
            </div>
            @endif

            @if($fc['aktivitas_satwa']['aktif'])
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-2">{{ $fc['aktivitas_satwa']['label'] }} @include('partials.form-field-badge', ['wajib' => $fc['aktivitas_satwa']['wajib']])</label>
              <input type="text" name="aktivitas_satwa" @required($fc['aktivitas_satwa']['wajib']) value="{{ old('aktivitas_satwa') }}" placeholder="{{ $fc['aktivitas_satwa']['placeholder'] ?: 'cth: Melintas taxiway, mencari makan' }}" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white transition-all">
            </div>
            @endif
          </div>

          @if($fc['tindak_lanjut']['aktif'])
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-2">{{ $fc['tindak_lanjut']['label'] }} @include('partials.form-field-badge', ['wajib' => $fc['tindak_lanjut']['wajib']])</label>
            <select name="tindak_lanjut" @required($fc['tindak_lanjut']['wajib']) class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white transition-all">
              <option value="">-- Pilih Tindak Lanjut --</option>
              @foreach($tindak_lanjut_opt as $tl)
                <option value="{{ $tl }}" {{ old('tindak_lanjut') == $tl ? 'selected' : '' }}>{{ $tl }}</option>
              @endforeach
            </select>
          </div>
          @endif

          @if($fc['detail_pengusiran']['aktif'])
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-2">{{ $fc['detail_pengusiran']['label'] }} @include('partials.form-field-badge', ['wajib' => $fc['detail_pengusiran']['wajib']])</label>
            <textarea name="detail_pengusiran" @required($fc['detail_pengusiran']['wajib']) rows="2" placeholder="{{ $fc['detail_pengusiran']['placeholder'] ?: 'Sebutkan alat atau tindakan pengusiran yang diterapkan (isi \'-\' jika tidak ada)' }}" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white transition-all">{{ old('detail_pengusiran', '-') }}</textarea>
          </div>
          @endif

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div>
              <label for="selectAlatPengusiran" class="block text-xs font-bold text-slate-700 mb-2">Alat Pengusiran yang Dipakai</label>
              <select name="pengusiran_alat_id" id="selectAlatPengusiran" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white transition-all">
                <option value="">-- Tidak ada pengusiran --</option>
                @foreach($alat_dispersal_opt as $alat)
                  <option value="{{ $alat->id }}" @selected((string) old('pengusiran_alat_id') === (string) $alat->id)>{{ $alat->nama_alat }}</option>
                @endforeach
              </select>
              <p class="text-[11px] text-slate-500 mt-1">Tercatat ke log pengusiran pada jam dan grid laporan ini.</p>
            </div>
            <div>
              <label for="inputJumlahPengusiran" class="block text-xs font-bold text-slate-700 mb-2">Jumlah Dipakai</label>
              <input type="number" name="pengusiran_jumlah" id="inputJumlahPengusiran" value="{{ old('pengusiran_jumlah', 1) }}" min="1" max="1000" inputmode="numeric" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white transition-all">
              <p class="text-[11px] text-slate-500 mt-1">Misalnya jumlah cartridge yang ditembakkan.</p>
            </div>
            <div>
              <label for="selectHasilPengusiran" class="block text-xs font-bold text-slate-700 mb-2">Hasil Pengusiran</label>
              <select name="pengusiran_hasil" id="selectHasilPengusiran" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white transition-all">
                <option value="">-- Pilih --</option>
                @foreach(\App\Models\TindakanPengusiran::HASIL as $value => $label)
                  <option value="{{ $value }}" @selected(old('pengusiran_hasil') === $value)>{{ $label }}</option>
                @endforeach
              </select>
            </div>
          </div>
        </div>
      </div>

      <!-- SECTION TAMBAHAN: Isian yang ditambahkan admin di halaman "Form Inspeksi" (tersimpan di extra_data laporan) -->
      @if(($customFields ?? collect())->isNotEmpty())
        <div class="bg-white/95 backdrop-blur-md rounded-2xl border border-slate-200/90 p-6 sm:p-8 shadow-sm">
          <div class="border-b border-slate-100 pb-4 mb-6">
            <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
              <span class="w-7 h-7 rounded-lg bg-teal-50 text-teal-600 font-bold text-xs flex items-center justify-center border border-teal-200">+</span>
              Isian Tambahan
            </h2>
            <p class="text-xs text-slate-500 mt-1 pl-9">Isian tambahan yang ditetapkan admin untuk inspeksi ini</p>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            @foreach($customFields as $extraField)
              @php $extraId = 'isian_' . $extraField->nama_field; @endphp
              <div class="{{ $extraField->tipe === 'textarea' ? 'sm:col-span-2' : '' }}">
                <label for="{{ $extraId }}" class="block text-xs font-bold text-slate-700 mb-2">{{ $extraField->label }} @include('partials.form-field-badge', ['wajib' => $extraField->wajib])</label>
                @if($extraField->tipe === 'textarea')
                  <textarea id="{{ $extraId }}" name="{{ $extraField->nama_field }}" rows="3" placeholder="{{ $extraField->placeholder }}" @required($extraField->wajib) class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white transition-all">{{ old($extraField->nama_field) }}</textarea>
                @elseif($extraField->tipe === 'dropdown')
                  <select id="{{ $extraId }}" name="{{ $extraField->nama_field }}" @required($extraField->wajib) class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white transition-all">
                    <option value="">-- Pilih --</option>
                    @foreach($extraField->options as $option)
                      <option value="{{ $option->nilai }}" @selected(old($extraField->nama_field) === $option->nilai)>{{ $option->nilai }}</option>
                    @endforeach
                  </select>
                @else
                  <input id="{{ $extraId }}" type="{{ in_array($extraField->tipe, ['date', 'number'], true) ? $extraField->tipe : 'text' }}" name="{{ $extraField->nama_field }}" value="{{ old($extraField->nama_field) }}" placeholder="{{ $extraField->placeholder }}" @required($extraField->wajib) class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:bg-white transition-all">
                @endif
              </div>
            @endforeach
          </div>
        </div>
      @endif

      <!-- SECTION 5: Tanda Tangan Digital -->
      <div class="bg-white/95 backdrop-blur-md rounded-2xl border border-slate-200/90 p-6 sm:p-8 shadow-sm">
        <div class="border-b border-slate-100 pb-4 mb-6">
          <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
            <span class="w-7 h-7 rounded-lg bg-teal-50 text-teal-600 font-bold text-xs flex items-center justify-center border border-teal-200">5</span>
            Bagian 5 — Tanda Tangan Digital Petugas
          </h2>
          <p class="text-xs text-slate-500 mt-1 pl-9">Bubuhkan tanda tangan basah digital Anda pada area kanvas di bawah ini</p>
        </div>

        <div class="border-2 border-dashed border-slate-300 rounded-2xl bg-slate-50/50 overflow-hidden relative">
          <canvas id="signature-pad" class="w-full h-48 block cursor-crosshair"></canvas>
          <div class="flex justify-end p-2.5 bg-slate-100 border-t border-slate-200">
            <button type="button" class="text-xs font-semibold text-slate-500 hover:text-rose-600 underline cursor-pointer transition-all" id="clearSignature">
              Hapus & Tanda Tangan Ulang
            </button>
          </div>
        </div>
      </div>

      <div class="flex flex-col sm:flex-row items-center gap-3 mt-6">
        <button type="button" id="btnManualSaveOffline" onclick="simpanKeDrafOffline(event)" class="w-full sm:w-auto px-5 py-4 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 font-bold text-sm rounded-2xl shadow-sm transition-all duration-200 cursor-pointer flex items-center justify-center gap-2">
          <span class="material-symbols-outlined text-lg">save</span>
          <span>Simpan Draf Offline</span>
        </button>

        <button type="submit" id="btnSubmitLaporan" class="w-full flex-1 py-4 px-6 bg-gradient-to-r from-[#00A9C1] to-[#007fa3] hover:from-[#007fa3] hover:to-[#005f7a] text-white font-bold text-base rounded-2xl shadow-xl shadow-cyan-500/25 active:scale-[0.99] transition-all duration-200 cursor-pointer flex items-center justify-center gap-2">
          <span class="material-symbols-outlined text-xl">send</span>
          <span>Kirim Laporan Logbook</span>
        </button>
      </div>
    </form>
  </div>

</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/signature_pad@4.0.0/dist/signature_pad.umd.min.js"></script>
<script src="{{ asset('js/whms-photo-stamp.js') }}"></script>
<script>
  // ── Signature Pad ──
  const canvas = document.getElementById('signature-pad');
  function resizeCanvas() {
    const ratio = Math.max(window.devicePixelRatio || 1, 1);
    canvas.width = canvas.offsetWidth * ratio;
    canvas.height = 200 * ratio;
    canvas.getContext("2d").scale(ratio, ratio);
  }
  window.addEventListener("resize", resizeCanvas);
  resizeCanvas();

  const signaturePad = new SignaturePad(canvas, {
    backgroundColor: 'rgb(255, 255, 255)'
  });

  document.getElementById('clearSignature').addEventListener('click', () => {
    signaturePad.clear();
  });

  // ── Bagian 2: Kamera & Upload Foto Burung ──
  let hasBirdPhoto = false;
  let liveCameraStream = null;
  let activeFacingMode = "environment"; // Prioritaskan kamera belakang

  function klikAmbilFoto() {
    const isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
    if (isMobile) {
      // Pada HP/Mobile: buka langsung kamera HP
      const camInput = document.getElementById('inputKameraBelakang');
      if (camInput) camInput.click();
    } else {
      // Pada Laptop/Desktop: buka webcam kamera laptop langsung di layar
      bukaLiveKameraModal();
    }
  }

  // Foto asli (tanpa watermark) untuk identifikasi AI; foto ber-watermark dikirim bersama laporan.
  let fotoBurungAsli = null;
  let fotoBurungBukti = null;

  function handleFileSelected(input) {
    if (!input.files || !input.files[0]) return;
    applyPhotoFile(input.files[0], input.id === 'inputGaleriFoto' ? 'galeri' : 'kamera');
  }

  function setFotoLokasiInputs(stamped) {
    const set = (id, value) => { const el = document.getElementById(id); if (el) el.value = value ?? ''; };
    set('fotoGpsLat', stamped?.location ? stamped.location.lat.toFixed(7) : '');
    set('fotoGpsLng', stamped?.location ? stamped.location.lng.toFixed(7) : '');
    set('fotoGpsAkurasi', stamped?.location ? stamped.location.accuracy : '');
    set('fotoDiambilAt', stamped?.takenAt ?? '');
    set('fotoSumber', stamped?.source ?? '');
  }

  /**
   * Pasang foto bukti: beri watermark Angkasa Pura + koordinat GPS + waktu WIB, lalu kirim lewat
   * satu input form. Bila browser tidak mendukung, foto asli dipakai apa adanya.
   */
  async function applyPhotoFile(file, source = 'kamera') {
    hasBirdPhoto = true;
    fotoBurungAsli = file;

    const img = document.getElementById('fotoPreviewImg');
    const ph = document.getElementById('fotoPlaceholder');
    const filled = document.getElementById('fotoPreviewFilled');
    const nama = document.getElementById('fotoNamaFile');
    const ukuran = document.getElementById('fotoUkuranFile');
    const badge = document.getElementById('fotoStatusBadge');
    const form = document.getElementById('mainForm');

    if (badge) {
      badge.innerHTML = '<span class="text-amber-600 font-bold flex items-center gap-1">Menambahkan watermark &amp; lokasi…</span>';
    }

    let stamped = null;
    try {
      stamped = await window.WhmsPhotoStamp.stamp(file, {
        source,
        officer: form?.dataset.officer || '',
        logoUrl: form?.dataset.stampLogo || '',
      });
    } catch (e) {
      console.warn('Watermark foto gagal, memakai foto asli:', e);
    }

    fotoBurungBukti = stamped ? stamped.file : file;
    setFotoLokasiInputs(stamped);

    if (img) img.src = URL.createObjectURL(fotoBurungBukti);
    if (ph) ph.classList.add('hidden');
    if (filled) {
      filled.classList.remove('hidden');
      filled.classList.add('flex');
    }

    const sizeMb = (fotoBurungBukti.size / (1024 * 1024)).toFixed(2);
    const lokasiText = stamped?.location
      ? `📍 ${stamped.location.lat.toFixed(6)}, ${stamped.location.lng.toFixed(6)} (±${stamped.location.accuracy} m)`
      : '📍 Lokasi tidak tersedia — izinkan akses lokasi di browser';
    if (nama) nama.textContent = fotoBurungBukti.name;
    if (ukuran) ukuran.textContent = `Ukuran: ${sizeMb} MB • ${lokasiText}`;
    if (badge) {
      badge.innerHTML = stamped
        ? '<span class="text-teal-600 font-bold flex items-center gap-1">✓ Foto bukti ber-watermark</span>'
        : '<span class="text-teal-600 font-bold flex items-center gap-1">✓ Foto Terlampir (tanpa watermark)</span>';
    }

    // Satu-satunya input yang dikirim: foto ber-watermark. Input kamera/galeri dikosongkan agar foto mentah tidak ikut.
    const cam = document.getElementById('inputKameraBelakang');
    const gal = document.getElementById('inputGaleriFoto');
    const satwaFoto = document.getElementById('formSatwaFotoInput');
    if (cam) { cam.removeAttribute('name'); cam.value = ''; }
    if (gal) { gal.removeAttribute('name'); gal.value = ''; }
    if (satwaFoto && window.DataTransfer) {
      try {
        const dt = new DataTransfer();
        dt.items.add(fotoBurungBukti);
        satwaFoto.files = dt.files;
        satwaFoto.name = 'satwa[0][foto]';
      } catch (e) {
        console.warn('Browser tidak mendukung DataTransfer:', e);
      }
    }
  }

  function hapusFotoBurung() {
    hasBirdPhoto = false;
    const img = document.getElementById('fotoPreviewImg');
    const ph = document.getElementById('fotoPlaceholder');
    const filled = document.getElementById('fotoPreviewFilled');
    const badge = document.getElementById('fotoStatusBadge');
    const cam = document.getElementById('inputKameraBelakang');
    const gal = document.getElementById('inputGaleriFoto');
    const satwaFoto = document.getElementById('formSatwaFotoInput');

    if (img) img.src = '';
    if (ph) ph.classList.remove('hidden');
    if (filled) {
      filled.classList.add('hidden');
      filled.classList.remove('flex');
    }
    if (badge) {
      badge.innerHTML = '<span class="text-slate-400 font-medium">Wajib terlampir</span>';
    }

    if (cam) { cam.value = ''; cam.removeAttribute('name'); }
    if (gal) { gal.value = ''; gal.removeAttribute('name'); }
    if (satwaFoto) satwaFoto.value = '';
    fotoBurungAsli = null;
    fotoBurungBukti = null;
    setFotoLokasiInputs(null);
  }

  // ── Live Camera Modal (WebRTC) ──
  async function bukaLiveKameraModal() {
    const modal = document.getElementById('liveCameraModal');
    const video = document.getElementById('liveCameraVideo');
    const loading = document.getElementById('cameraLoadingHint');
    if (!modal || !video) return;

    modal.classList.remove('hidden');
    if (loading) loading.classList.remove('hidden');

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      alert('Peramban tidak mendukung live video stream. Menggunakan kamera HP bawaan.');
      tutupLiveKameraModal();
      document.getElementById('inputKameraBelakang').click();
      return;
    }

    try {
      if (liveCameraStream) {
        liveCameraStream.getTracks().forEach(t => t.stop());
      }
      liveCameraStream = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: { ideal: activeFacingMode } },
        audio: false
      });
      video.srcObject = liveCameraStream;
      video.onloadedmetadata = () => {
        video.play();
        if (loading) loading.classList.add('hidden');
      };
    } catch (err) {
      console.warn('Live camera error:', err);
      if (loading) loading.classList.add('hidden');
      tutupLiveKameraModal();
      // Fallback langsung ke input kamera bawaan
      document.getElementById('inputKameraBelakang').click();
    }
  }

  function tutupLiveKameraModal() {
    const modal = document.getElementById('liveCameraModal');
    if (modal) modal.classList.add('hidden');
    if (liveCameraStream) {
      liveCameraStream.getTracks().forEach(t => t.stop());
      liveCameraStream = null;
    }
  }

  async function switchKameraLive() {
    activeFacingMode = (activeFacingMode === "environment") ? "user" : "environment";
    bukaLiveKameraModal();
  }

  function ambilFotoDariLiveVideo() {
    const video = document.getElementById('liveCameraVideo');
    const canvas = document.getElementById('liveCameraCanvas');
    if (!video || !canvas) return;

    canvas.width = video.videoWidth || 640;
    canvas.height = video.videoHeight || 480;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

    canvas.toBlob((blob) => {
      if (!blob) return;
      const file = new File([blob], 'foto_kamera_' + Date.now() + '.jpg', { type: 'image/jpeg' });
      applyPhotoFile(file, 'kamera');
      tutupLiveKameraModal();
    }, 'image/jpeg', 0.92);
  }

  // ── Bagian 2: Data & Logika Dropdown Jenis Burung (Search Realtime & Pagination 8 Item) ──
  const listBurungMaster = [
    @foreach($satwa_list as $s)
    {
      nama: @json($s->nama),
      latin: @json($s->nama_ilmiah),
      kategori: @json($s->kategori_label),
      risiko: @json($s->risiko_label),
      foto: @json($s->foto_url ?? asset('images/biawak.jpeg')),
    },
    @endforeach
    {
      nama: "Burung Liar Lainnya (Spesies Baru)",
      latin: "Belum Terdaftar / Perlu Identifikasi",
      kategori: "Spesies Baru",
      risiko: "Spesies Baru",
      foto: "{{ asset('images/biawak.jpeg') }}",
    }
  ];

  let burungFilteredList = [...listBurungMaster];
  let burungCurrentPage = 1;
  const BURUNG_PER_PAGE = 5;

  function toggleBurungDropdown() {
    const menu = document.getElementById('menuBurungDropdown');
    const chevron = document.getElementById('chevronBurung');
    if (!menu) return;

    const isHidden = menu.classList.contains('hidden');
    if (isHidden) {
      menu.classList.remove('hidden');
      if (chevron) chevron.classList.add('rotate-180');
      renderBurungList();
      const searchInput = document.getElementById('inputSearchBurung');
      if (searchInput) {
        setTimeout(() => {
          searchInput.focus();
          menu.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }, 50);
      }
    } else {
      tutupBurungDropdown();
    }
  }

  function tutupBurungDropdown() {
    const menu = document.getElementById('menuBurungDropdown');
    const chevron = document.getElementById('chevronBurung');
    if (menu) menu.classList.add('hidden');
    if (chevron) chevron.classList.remove('rotate-180');
  }

  function onSearchBurungRealtime(query) {
    const q = (query || '').toLowerCase().trim();
    const btnReset = document.getElementById('btnResetSearchBurung');
    if (btnReset) {
      if (q) btnReset.classList.remove('hidden');
      else btnReset.classList.add('hidden');
    }

    if (!q) {
      burungFilteredList = [...listBurungMaster];
    } else {
      burungFilteredList = listBurungMaster.filter(b => {
        const n = (b.nama || '').toLowerCase();
        const l = (b.latin || '').toLowerCase();
        const k = (b.kategori || '').toLowerCase();
        return n.includes(q) || l.includes(q) || k.includes(q);
      });
    }

    burungCurrentPage = 1;
    renderBurungList();
  }

  function resetSearchBurung() {
    const searchInput = document.getElementById('inputSearchBurung');
    if (searchInput) {
      searchInput.value = '';
      searchInput.focus();
    }
    onSearchBurungRealtime('');
  }

  function changeBurungPage(delta, e) {
    if (e) {
      if (typeof e.preventDefault === 'function') e.preventDefault();
      if (typeof e.stopPropagation === 'function') e.stopPropagation();
    }
    const totalPages = Math.max(1, Math.ceil(burungFilteredList.length / BURUNG_PER_PAGE));
    const nextPage = burungCurrentPage + delta;
    if (nextPage >= 1 && nextPage <= totalPages) {
      burungCurrentPage = nextPage;
      renderBurungList();
      const container = document.getElementById('listBurungContainer');
      if (container) container.scrollTop = 0;
    }
  }

  function renderBurungList() {
    const container = document.getElementById('listBurungContainer');
    if (!container) return;

    const currentVal = document.getElementById('selectJenisBurung')?.value || '';
    const totalItems = burungFilteredList.length;
    const totalPages = Math.max(1, Math.ceil(totalItems / BURUNG_PER_PAGE));

    if (burungCurrentPage > totalPages) {
      burungCurrentPage = totalPages;
    }

    const startIndex = (burungCurrentPage - 1) * BURUNG_PER_PAGE;
    const endIndex = Math.min(startIndex + BURUNG_PER_PAGE, totalItems);
    const pageItems = burungFilteredList.slice(startIndex, endIndex);

    if (totalItems === 0) {
      container.innerHTML = `
        <div class="py-6 px-4 text-center">
          <p class="text-xs text-slate-500 mb-2">Tidak ditemukan jenis burung dengan kata kunci tersebut.</p>
          <button type="button" 
                  onclick="pilihBurungByNama('Burung Liar Lainnya (Spesies Baru)')" 
                  class="px-3 py-1.5 rounded-lg bg-teal-50 border border-teal-200 text-teal-700 font-semibold text-xs hover:bg-teal-100 cursor-pointer transition-colors">
            Pilih sebagai "Burung Liar Lainnya (Spesies Baru)"
          </button>
        </div>
      `;
    } else {
      let html = '';
      pageItems.forEach((item) => {
        const isSelected = (currentVal === item.nama);
        const risikoBadgeColor = item.risiko === 'Tinggi' ? 'bg-rose-50 text-rose-700 border-rose-200' :
                               (item.risiko === 'Sedang' ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-teal-50 text-teal-700 border-teal-200');

        const escapedNama = item.nama.replace(/'/g, "\\'");
        html += `
          <button type="button" 
                  onclick="pilihBurungByNama('${escapedNama}')" 
                  class="w-full text-left px-3.5 py-2.5 rounded-xl hover:bg-teal-50/80 active:bg-teal-100 flex items-center justify-between gap-3 transition-colors cursor-pointer ${isSelected ? 'bg-teal-50 border border-teal-300 shadow-2xs' : ''}">
            <div class="min-w-0 flex-1">
              <div class="font-bold text-xs sm:text-sm text-slate-800 truncate ${isSelected ? 'text-[#00A9C1]' : ''}">
                ${item.nama}
              </div>
              <div class="text-[11px] text-slate-500 italic truncate">
                ${item.latin}
              </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
              <span class="inline-flex items-center text-[10px] font-bold px-2 py-0.5 rounded-md border ${risikoBadgeColor}">
                ${item.risiko}
              </span>
              ${isSelected ? `
                <svg class="w-4 h-4 text-[#00A9C1]" fill="currentColor" viewBox="0 0 20 20">
                  <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                </svg>
              ` : ''}
            </div>
          </button>
        `;
      });
      container.innerHTML = html;
    }

    // Update Footer Pagination (Slide per slide 8 jenis burung)
    const pageInfo = document.getElementById('burungPageInfo');
    const pageBadge = document.getElementById('burungCurrentPageBadge');
    const btnPrev = document.getElementById('btnBurungPrev');
    const btnNext = document.getElementById('btnBurungNext');

    if (pageInfo) {
      if (totalItems === 0) {
        pageInfo.textContent = '0 jenis ditemukan';
      } else {
        pageInfo.textContent = `Slide ${burungCurrentPage} dari ${totalPages} (${totalItems} jenis)`;
      }
    }
    if (pageBadge) {
      pageBadge.textContent = `${burungCurrentPage} / ${totalPages}`;
    }
    if (btnPrev) {
      btnPrev.disabled = (burungCurrentPage <= 1);
    }
    if (btnNext) {
      btnNext.disabled = (burungCurrentPage >= totalPages);
      const textNext = document.getElementById('btnBurungNextText') || btnNext;
      textNext.textContent = (burungCurrentPage < totalPages) 
        ? 'Slide Selanjutnya (Next) ›' 
        : 'Next ›';
    }
  }

  // Nama latin dan sumber AI hanya berlaku untuk satwa hasil identifikasi, bukan untuk pilihan berikutnya.
  // Input tersembunyi tidak ikut dikosongkan oleh form.reset().
  function resetIdentitasAi() {
    document.getElementById('aiInputNamaLatin').value = '';
    document.getElementById('aiInputSumberIdentifikasi').value = 'manual';
  }

  function pilihBurungByNama(nama) {
    const item = listBurungMaster.find(b => b.nama === nama);
    if (!item) return;

    resetIdentitasAi();

    const inputHidden = document.getElementById('selectJenisBurung');
    if (inputHidden) inputHidden.value = item.nama;

    const triggerText = document.getElementById('triggerBurungText');
    const triggerDot = document.getElementById('triggerBurungDot');

    if (triggerText) {
      triggerText.textContent = `${item.nama} (${item.latin})`;
      triggerText.classList.remove('text-slate-500');
      triggerText.classList.add('text-slate-800');
    }
    if (triggerDot) {
      triggerDot.classList.remove('bg-slate-300');
      triggerDot.classList.add('bg-[#00A9C1]');
    }

    // Tampilkan mini info card
    const pill = document.getElementById('satwaInfoPill');
    if (pill) {
      pill.classList.remove('hidden');
      const namaEl = document.getElementById('satwaPillNama');
      const latinEl = document.getElementById('satwaPillLatin');
      const risikoEl = document.getElementById('satwaPillRisiko');
      const thumbEl = document.getElementById('satwaPillThumb');

      if (namaEl) namaEl.textContent = item.nama;
      if (latinEl) latinEl.textContent = item.latin;
      if (risikoEl) risikoEl.textContent = item.risiko;
      if (thumbEl) thumbEl.src = item.foto;
    }

    tutupBurungDropdown();
  }

  // Tutup dropdown saat klik di luar container
  document.addEventListener('click', function(e) {
    // Abaikan jika target element sudah terlepas dari dokumen
    if (!document.contains(e.target)) return;

    const container = document.getElementById('dropdownBurungContainer');
    if (container && !container.contains(e.target)) {
      tutupBurungDropdown();
    }
  });

  // Inisialisasi awal jika ada input nilai yang tersimpan (old input)
  document.addEventListener('DOMContentLoaded', function() {
    const initialVal = document.getElementById('selectJenisBurung')?.value;
    if (initialVal) {
      pilihBurungByNama(initialVal);
    }
    updateAiVisionButtonState();
  });

  // ── Bagian 2: AI Species Vision & SOP Assistant (Pilar 4) ──
  let currentAiVisionResult = null;

  function updateAiVisionButtonState() {
    const btn = document.getElementById('btnAiIdentifySpecies');
    if (!btn) return;
    if (!navigator.onLine) {
      btn.disabled = true;
      btn.classList.add('opacity-60', 'cursor-not-allowed');
      btn.title = 'Butuh koneksi internet (Offline PWA)';
      document.getElementById('textAiIdentify').innerText = 'Identifikasi AI (Butuh Koneksi Internet)';
      document.getElementById('iconAiIdentify').innerText = 'wifi_off';
    } else {
      btn.disabled = false;
      btn.classList.remove('opacity-60', 'cursor-not-allowed');
      btn.title = 'Identifikasi spesies satwa otomatis via AI Gemini Vision';
      document.getElementById('textAiIdentify').innerText = 'Identifikasi Satwa via AI (Gemini Vision)';
      document.getElementById('iconAiIdentify').innerText = 'auto_awesome';
    }
  }

  window.addEventListener('online', updateAiVisionButtonState);
  window.addEventListener('offline', updateAiVisionButtonState);

  async function runAiSpeciesIdentification() {
    if (!navigator.onLine) {
      alert('Identifikasi Satwa via AI membutuhkan koneksi internet (PWA online).');
      return;
    }

    const fotoPreviewImg = document.getElementById('fotoPreviewImg');

    // AI memakai foto asli (tanpa pita watermark) dari kamera maupun galeri.
    let fileToSend = fotoBurungAsli;

    if (!fileToSend && fotoPreviewImg && fotoPreviewImg.src && fotoPreviewImg.src.startsWith('data:')) {
      const res = await fetch(fotoPreviewImg.src);
      fileToSend = await res.blob();
    }

    if (!fileToSend) {
      alert('Harap ambil foto atau unggah gambar burung terlebih dahulu sebelum menjalankan identifikasi AI.');
      return;
    }

    const btn = document.getElementById('btnAiIdentifySpecies');
    const icon = document.getElementById('iconAiIdentify');
    const text = document.getElementById('textAiIdentify');

    btn.disabled = true;
    icon.classList.add('animate-spin');
    text.innerText = 'Mengidentifikasi satwa via Gemini Vision...';

    const formData = new FormData();
    formData.append('foto', fileToSend, 'satwa_lapangan.jpg');

    try {
      const response = await fetch("{{ route('laporan.identifikasi') }}", {
        method: 'POST',
        headers: {
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
          'Accept': 'application/json'
        },
        body: formData
      });

      const res = await response.json();

      if (!res.success) {
        alert('Galat identifikasi AI: ' + (res.message || 'Gagal memproses gambar.'));
        return;
      }

      currentAiVisionResult = res;
      renderAiVisionResult(res);

    } catch (err) {
      alert('Gagal menghubungi layanan AI: ' + err.message);
    } finally {
      btn.disabled = false;
      icon.classList.remove('animate-spin');
      text.innerText = 'Identifikasi Satwa via AI (Gemini Vision)';
    }
  }

  function renderAiVisionResult(data) {
    const panel = document.getElementById('aiSpeciesResultPanel');
    const foundSec = document.getElementById('aiSpeciesFoundSection');
    const noSpeciesSec = document.getElementById('aiNoSpeciesSection');
    const warnSec = document.getElementById('aiConfidenceWarning');

    if (!panel) return;
    panel.classList.remove('hidden');

    if (!data.terdeteksi_satwa || !data.kandidat || data.kandidat.length === 0) {
      foundSec.classList.add('hidden');
      noSpeciesSec.classList.remove('hidden');
      warnSec.classList.add('hidden');
      document.getElementById('btnApplyAiToForm').classList.add('hidden');
      return;
    }

    foundSec.classList.remove('hidden');
    noSpeciesSec.classList.add('hidden');
    document.getElementById('btnApplyAiToForm').classList.remove('hidden');

    const top = data.kandidat[0];
    document.getElementById('aiCandidateLocalName').innerText = top.nama_lokal || 'Satwa Liar';
    document.getElementById('aiCandidateLatinName').innerText = top.nama_latin ? `(${top.nama_latin})` : '';

    const confPct = Math.round((top.confidence || 0) * 100);
    const badgeConf = document.getElementById('aiCandidateConfidenceBadge');
    badgeConf.innerText = `${confPct}% Match`;

    if (data.confidence_low) {
      warnSec.classList.remove('hidden');
      badgeConf.className = 'px-2 py-0.5 rounded-full font-bold font-mono text-[10px] bg-amber-100 text-amber-800 border border-amber-200';
    } else {
      warnSec.classList.add('hidden');
      badgeConf.className = 'px-2 py-0.5 rounded-full font-bold font-mono text-[10px] bg-emerald-100 text-emerald-800 border border-emerald-200';
    }

    const matchedBadge = document.getElementById('aiCatalogMatchedBadge');
    if (data.matched_satwa_id) {
      matchedBadge.classList.remove('hidden');
      matchedBadge.innerText = `Sesuai Katalog: ${data.matched_satwa_nama}`;
    } else {
      matchedBadge.classList.add('hidden');
    }

    // Weight & Risk category
    const weightBadge = document.getElementById('aiCandidateWeightBadge');
    if (top.estimasi_bobot_kg) {
      weightBadge.innerText = `Bobot: ~${top.estimasi_bobot_kg.min || 0} - ${top.estimasi_bobot_kg.max || 1} kg`;
    } else {
      weightBadge.innerText = 'Bobot: < 1 kg';
    }

    const riskCatBadge = document.getElementById('aiCandidateRiskCatBadge');
    const riskCat = top.kategori_bobot_risiko || 1;
    riskCatBadge.innerText = `Kategori Risiko ICAO: ${riskCat} (${riskCat === 1 ? '< 1 kg' : (riskCat === 2 ? '1-3 kg' : '> 3 kg')})`;

    // Taxonomy & Behavior
    const tax = top.taksonomi;
    const taxEl = document.getElementById('aiTaxonomyDetails');
    if (tax) {
      taxEl.innerText = `Kelas: ${tax.kelas || '-'} • Ordo: ${tax.ordo || '-'} • Famili: ${tax.famili || '-'}`;
    } else {
      taxEl.innerText = 'Taksonomi tidak teridentifikasi';
    }

    const behEl = document.getElementById('aiBehaviorDetails');
    behEl.innerText = top.perilaku_terlihat || 'Aktivitas normal di area sisi udara';

    // SOP Recommendations
    const sopContainer = document.getElementById('aiSopRecommendationsContainer');
    sopContainer.innerHTML = '';
    const sops = data.rekomendasi_sop || [];
    if (sops.length > 0) {
      sops.forEach(s => {
        const itemDiv = document.createElement('div');
        itemDiv.className = 'p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-1';
        itemDiv.innerHTML = `
          <div class="flex items-center justify-between">
            <span class="font-bold uppercase text-[10px] px-2 py-0.2 rounded bg-cyan-100 text-[#007fa3] font-mono">${s.metode}</span>
          </div>
          <p class="text-slate-700 font-medium leading-relaxed">${s.langkah}</p>
          ${s.catatan_keselamatan ? `<p class="text-[10px] text-amber-700 font-medium mt-1">⚠ ${s.catatan_keselamatan}</p>` : ''}
        `;
        sopContainer.appendChild(itemDiv);
      });
    } else {
      sopContainer.innerHTML = '<div class="text-slate-400 italic">Tidak ada rekomendasi SOP spesifik.</div>';
    }

    panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  function applyAiIdentificationToForm() {
    if (!currentAiVisionResult) return;

    const candidate = currentAiVisionResult.kandidat[0] || null;
    if (!candidate) return;

    if (currentAiVisionResult.confidence_low) {
      const ok = confirm(`Tingkat keyakinan identifikasi AI adalah ${Math.round(candidate.confidence * 100)}%. Apakah Anda yakin ingin menerapkan hasil ini ke formulir?`);
      if (!ok) return;
    }

    const localName = candidate.nama_lokal;
    const latinName = candidate.nama_latin;

    // 1. Check matching item in listBurungMaster
    const matchedItem = listBurungMaster.find(b => b.nama.toLowerCase() === localName.toLowerCase()) || 
                        listBurungMaster.find(b => b.nama.toLowerCase().includes(localName.toLowerCase()));

    if (matchedItem) {
      pilihBurungByNama(matchedItem.nama);
    } else {
      // Unlisted animal: set direct value
      document.getElementById('selectJenisBurung').value = localName;
      document.getElementById('triggerBurungText').innerText = localName + ' (AI)';
      document.getElementById('triggerBurungText').classList.remove('text-slate-500');
      document.getElementById('triggerBurungText').classList.add('text-slate-800', 'font-bold');
      const dot = document.getElementById('triggerBurungDot');
      if (dot) {
        dot.classList.remove('bg-slate-300');
        dot.classList.add('bg-[#00A9C1]');
      }
    }

    // 2. Set hidden inputs
    document.getElementById('aiIdentifikasiId').value = currentAiVisionResult.id;
    document.getElementById('aiInputNamaLatin').value = latinName || '';
    document.getElementById('aiInputSumberIdentifikasi').value = 'ai';

    // 3. Fill ciri_ukuran textarea
    const ciriTa = document.querySelector('textarea[name="ciri_ukuran"]');
    if (ciriTa) {
      let weightStr = '';
      if (candidate.estimasi_bobot_kg) {
        weightStr = ` (Estimasi bobot: ${candidate.estimasi_bobot_kg.min || ''} - ${candidate.estimasi_bobot_kg.max || ''} kg)`;
      }
      const behaviorStr = candidate.perilaku_terlihat ? `. Perilaku: ${candidate.perilaku_terlihat}` : '';
      ciriTa.value = `Identifikasi AI: ${localName} [${latinName}]${weightStr}${behaviorStr}.`;
    }

    // 4. Append SOP to detail_pengusiran
    const sopTa = document.querySelector('textarea[name="detail_pengusiran"]');
    if (sopTa && currentAiVisionResult.rekomendasi_sop && currentAiVisionResult.rekomendasi_sop.length > 0) {
      const sops = currentAiVisionResult.rekomendasi_sop.map(s => `[${s.metode.toUpperCase()}]: ${s.langkah}${s.catatan_keselamatan ? ' (Catatan: ' + s.catatan_keselamatan + ')' : ''}`).join('\n');
      const existing = (sopTa.value && sopTa.value !== '-') ? (sopTa.value + '\n\n') : '';
      sopTa.value = existing + 'Saran SOP (AI):\n' + sops;
    }

    // 5. Notify server of acceptance
    fetch(`/laporan/identifikasi-satwa/${currentAiVisionResult.id}/hasil`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
        'Accept': 'application/json'
      },
      body: JSON.stringify({
        diterima: true,
        nama_final: localName
      })
    }).catch(e => console.warn('Gagal mencatat penerimaan AI:', e));

    closeSpeciesResultPanel(true);
    alert(`Hasil identifikasi satwa "${localName}" dan rekomendasi SOP berhasil diterapkan ke formulir.`);
  }

  function closeSpeciesResultPanel(accepted = false) {
    const panel = document.getElementById('aiSpeciesResultPanel');
    if (panel) panel.classList.add('hidden');

    if (!accepted && currentAiVisionResult) {
      fetch(`/laporan/identifikasi-satwa/${currentAiVisionResult.id}/hasil`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
          'Accept': 'application/json'
        },
        body: JSON.stringify({
          diterima: false,
          nama_final: null
        })
      }).catch(e => console.warn('Gagal mencatat penolakan AI:', e));
    }
  }

  // ── Bagian 2: Stepper Jumlah Burung ──
  function stepJumlahBurung(delta) {
    const inp = document.getElementById('inputJumlahBurung');
    if (!inp) return;
    let cur = parseInt(inp.value, 10) || 1;
    let nextVal = Math.max(1, cur + delta);
    inp.value = nextVal;
  }

  // ── Titik Pengamatan P1–P9: pilih otomatis titik yang mencakup grid, atau yang pusatnya terdekat ──
  const TITIK_PENGAMATAN = {{ Js::from($titik_pengamatan_opt->map->only(['id', 'grid', 'cakupan_grid', 'urutan'])->values()) }};

  function gridToCell(code) {
    const m = (code || '').replace(/[-_ =]/g, '').toUpperCase().match(/^([A-L])0*(\d{1,2})$/);
    if (!m || +m[2] < 1 || +m[2] > 29) return null;
    return { grid: `${m[1]}-${+m[2]}`, row: m[1].charCodeAt(0) - 65, col: +m[2] - 1 };
  }

  function nearestTitikPengamatan(gridCode) {
    const cell = gridToCell(gridCode);
    if (!cell || TITIK_PENGAMATAN.length === 0) return null;
    const covering = TITIK_PENGAMATAN.filter(t => (t.cakupan_grid || []).includes(cell.grid));
    const distance = t => { const c = gridToCell(t.grid); return c ? Math.hypot(c.row - cell.row, c.col - cell.col) : Infinity; };
    return [...(covering.length ? covering : TITIK_PENGAMATAN)]
      .sort((a, b) => (distance(a) - distance(b)) || (a.urutan - b.urutan))[0];
  }

  function autoSelectTitikPengamatan(gridCode) {
    const select = document.getElementById('selectTitikPengamatan');
    if (!select || select.dataset.manual === '1') return;
    const titik = nearestTitikPengamatan(gridCode);
    select.value = titik ? String(titik.id) : '';
  }

  // ── Bagian 2: Input Kolom Teks Grid & Sinkronisasi Peta ──
  function onGridTextInput(gridCode) {
    const val = (gridCode || '').trim().toUpperCase();
    autoSelectTitikPengamatan(val);
    const txt = document.getElementById('gridPillText');
    if (txt) txt.textContent = val ? `Grid ${val}` : '-';

    // Sync input hidden grid_lokasi
    const inputLokasi = document.getElementById('inputGridLokasi');
    if (inputLokasi) inputLokasi.value = val;

    // Trigger select on Map in Bagian 3
    if (val && typeof selectGrid === 'function') {
      selectGrid(val, true);
    }
  }

  // Callback saat peta di Bagian 3 disentuh
  function onMapGridSelected(gridCode, zoneName) {
    const inp = document.getElementById('selectGridBurung');
    if (inp) {
      inp.value = gridCode;
    }
    autoSelectTitikPengamatan(gridCode);
    const fullText = `Grid ${gridCode}` + (zoneName ? ` — ${zoneName}` : '');
    const txt = document.getElementById('gridPillText');
    if (txt) {
      txt.textContent = fullText;
    }
  }

  function scrollKePetaBagian3() {
    const sec = document.getElementById('petaKoordinatSection');
    if (sec) {
      sec.scrollIntoView({ behavior: 'smooth' });
    }
  }

  // ── Mekanisme Simpan Draf Offline (IndexedDB) ──
  // Satu-satunya penyimpan draf untuk form ini; klik ganda tidak boleh menghasilkan dua draf.
  let sedangMenyimpanDraf = false;

  async function simpanKeDrafOffline(e) {
    if (e) e.preventDefault();
    if (sedangMenyimpanDraf) return;

    sedangMenyimpanDraf = true;
    try {
      await prosesSimpanDrafOffline();
    } finally {
      sedangMenyimpanDraf = false;
    }
  }

  async function prosesSimpanDrafOffline() {

    const jenisBurung = document.getElementById('selectJenisBurung');
    if (jenisBurung && !jenisBurung.value.trim()) {
      alert('Silakan pilih jenis burung terlebih dahulu.');
      const btn = document.getElementById('btnTriggerBurung');
      if (btn) {
        btn.focus();
        btn.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
      return;
    }

    const gridBurung = document.getElementById('selectGridBurung');
    if (gridBurung && !gridBurung.value.trim()) {
      alert('Silakan tentukan Grid lokasi pengamatan.');
      gridBurung.focus();
      gridBurung.scrollIntoView({ behavior: 'smooth', block: 'center' });
      return;
    }

    if (signaturePad.isEmpty()) {
      alert('Mohon bubuhkan tanda tangan digital Anda terlebih dahulu.');
      document.getElementById('signature-pad').scrollIntoView({ behavior: 'smooth' });
      return;
    }

    const signatureData = signaturePad.toDataURL('image/png');
    document.getElementById('tanda_tangan').value = signatureData;

    const photos = [];
    const fotoPreviewImg = document.getElementById('fotoPreviewImg');
    if (fotoPreviewImg && fotoPreviewImg.src && fotoPreviewImg.src.startsWith('data:')) {
      photos.push({
        field_name: 'satwa[0][foto]',
        name: 'foto_satwa.jpg',
        type: 'image/jpeg',
        data: fotoPreviewImg.src
      });
    } else {
      // Draf offline menyimpan foto ber-watermark (sama dengan yang dikirim saat online).
      if (fotoBurungBukti) {
        const file = fotoBurungBukti;
        const base64 = await new Promise((res) => {
          const r = new FileReader();
          r.onload = () => res(r.result);
          r.readAsDataURL(file);
        });
        photos.push({
          field_name: 'satwa[0][foto]',
          name: file.name,
          type: file.type || 'image/jpeg',
          data: base64
        });
      }
    }

    const form = document.getElementById('mainForm');
    const formData = new FormData(form);
    const payload = {};
    for (const [key, val] of formData.entries()) {
      if (!(val instanceof File)) {
        payload[key] = val;
      }
    }

    // Default ciri morfologi jika kosong
    if (!payload['ciri_ukuran'] && jenisBurung && jenisBurung.value) {
      payload['ciri_ukuran'] = 'Pengamatan burung ' + jenisBurung.value + ' di ' + (gridBurung ? ('Grid ' + gridBurung.value) : 'area sisi udara.');
    }

    const tgl = payload['tanggal'] || new Date().toISOString().split('T')[0];
    const summary = `Pelaporan Offline (${tgl}) — ${jenisBurung ? jenisBurung.value : 'Satwa'} di Grid ${gridBurung ? gridBurung.value : '-'}`;

    try {
      if (window.WHMS_OFFLINE && typeof window.WHMS_OFFLINE.saveDraft === 'function') {
        await window.WHMS_OFFLINE.saveDraft({
          summary: summary,
          payload: payload,
          photos: photos,
          signature: signatureData
        });
      }

      alert('Draf offline berhasil disimpan di IndexedDB!\nSaat Anda kembali terhubung dengan jaringan internet bandara, Anda dapat menekan tombol "Sinkronkan Sekarang" di navbar/dashboard.');

      // Reset form & signature
      form.reset();
      signaturePad.clear();
      document.getElementById('tanda_tangan').value = '';
      resetIdentitasAi();
      document.getElementById('aiIdentifikasiId').value = '';
      if (typeof hapusFotoBurung === 'function') hapusFotoBurung();
    } catch (err) {
      console.error('Gagal menyimpan draf offline:', err);
      alert('Gagal menyimpan draf: ' + err.message);
    }
  }

  // ── Form Validation & Pre-submit Sync ──
  document.getElementById('mainForm').addEventListener('submit', function(e) {
    if (!navigator.onLine) {
      e.preventDefault();
      simpanKeDrafOffline(e);
      return;
    }

    const jenisBurung = document.getElementById('selectJenisBurung');
    if (jenisBurung && !jenisBurung.value.trim()) {
      e.preventDefault();
      alert('Silakan pilih jenis burung terlebih dahulu.');
      const btn = document.getElementById('btnTriggerBurung');
      if (btn) {
        btn.focus();
        btn.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
      return;
    }

    const jumlahBurung = document.getElementById('inputJumlahBurung');
    if (jumlahBurung && (parseInt(jumlahBurung.value, 10) < 1 || !jumlahBurung.value)) {
      jumlahBurung.value = 1;
    }

    const gridBurung = document.getElementById('selectGridBurung');
    if (gridBurung && !gridBurung.value.trim()) {
      e.preventDefault();
      alert('Silakan tentukan Grid lokasi pengamatan.');
      gridBurung.focus();
      gridBurung.scrollIntoView({ behavior: 'smooth', block: 'center' });
      return;
    }

    // Peringatan ramah jika user belum mengambil/upload foto burung
    if (!hasBirdPhoto) {
      const confirmNoPhoto = confirm('Anda belum mengambil atau mengunggah foto burung. Apakah Anda yakin ingin melanjutkan tanpa foto?');
      if (!confirmNoPhoto) {
        e.preventDefault();
        document.getElementById('fotoPreviewContainer').scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
      }
    }

    // Default deskripsi ciri morfologi jika kosong
    const ta = document.querySelector('textarea[name="ciri_ukuran"]');
    if (ta && !ta.value.trim() && jenisBurung && jenisBurung.value) {
      ta.value = 'Pengamatan burung ' + jenisBurung.value + ' di ' + (gridBurung ? ('Grid ' + gridBurung.value) : 'area sisi udara.');
    }

    // Signature verification
    if (signaturePad.isEmpty()) {
      e.preventDefault();
      alert('Mohon bubuhkan tanda tangan digital Anda terlebih dahulu.');
      document.getElementById('signature-pad').scrollIntoView({ behavior: 'smooth' });
      return;
    }

    document.getElementById('tanda_tangan').value = signaturePad.toDataURL('image/png');
  });
</script>
@endsection
