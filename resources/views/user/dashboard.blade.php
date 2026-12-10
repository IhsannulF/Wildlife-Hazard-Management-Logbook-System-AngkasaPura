@extends('layouts.app')

@section('title', 'Dashboard Logbook Pegawai — InJourney Airports')

@section('content')
<div class="min-h-screen bg-slate-50 text-slate-800 antialiased font-sans flex flex-col">

  <!-- Shared Unified Side Navigation Bar -->
  @include('partials.navbar', ['activePage' => 'dashboard'])

  <!-- TOP UNIFIED PAGE HEADER -->
  @include('partials.page-header', [
    'title' => 'Dashboard Logbook Pegawai',
    'subtitle' => 'Ringkasan laporan Anda, kondisi cuaca, peluang birdstrike, dan titik kunjungan hari ini.',
    'icon' => 'space_dashboard',
    'actions' => '
      <div class="flex items-center gap-2">
        <a href="' . route('user.dashboard') . '" class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-white hover:bg-cyan-50/80 text-slate-600 hover:text-[#00A9C1] border border-slate-200/90 hover:border-cyan-200 shadow-2xs hover:shadow-xs flex items-center justify-center cursor-pointer transition-all shrink-0" title="Muat Ulang Halaman">
          <span class="material-symbols-outlined text-lg">sync</span>
        </a>
        <a href="' . route('laporan.create') . '" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-gradient-to-r from-[#00A9C1] to-[#007fa3] hover:from-[#007fa3] hover:to-[#005f7a] text-white font-semibold text-xs sm:text-sm shadow-xs hover:shadow-cyan-500/20 active:scale-[0.98] transition-all">
          <span class="material-symbols-outlined text-base">add_circle</span>
          <span>Buat Laporan Baru</span>
        </a>
      </div>
    '
  ])

  <!-- MAIN VIEWPORT CONTAINER -->
  <main class="max-w-[1680px] w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6 flex-1">

    <!-- Flash Alert Notification -->
    @if(session('sukses'))
      <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center justify-between shadow-2xs">
        <div class="flex items-center gap-2.5">
          <span class="material-symbols-outlined text-emerald-600 text-xl shrink-0">check_circle</span>
          <span class="text-xs sm:text-sm font-semibold">{{ session('sukses') }}</span>
        </div>
        <button onclick="this.parentElement.remove()" class="p-1 text-emerald-600 hover:text-emerald-900 rounded-lg hover:bg-emerald-100 transition-colors cursor-pointer">
          <span class="material-symbols-outlined text-base">close</span>
        </button>
      </div>
    @endif

    @if(session('error'))
      <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 flex items-center justify-between shadow-2xs">
        <div class="flex items-center gap-2.5">
          <span class="material-symbols-outlined text-rose-600 text-xl shrink-0">error</span>
          <span class="text-xs sm:text-sm font-semibold">{{ session('error') }}</span>
        </div>
        <button onclick="this.parentElement.remove()" class="p-1 text-rose-600 hover:text-rose-900 rounded-lg hover:bg-rose-100 transition-colors cursor-pointer">
          <span class="material-symbols-outlined text-base">close</span>
        </button>
      </div>
    @endif

    <!-- PWA Offline Drafts Sync Banner (Visible when offline drafts exist) -->
    <div id="dashboardOfflineSyncBanner" class="hidden p-4 rounded-2xl bg-amber-50/90 border border-amber-200/90 text-amber-900 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 transition-all">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-amber-100 border border-amber-200 text-amber-700 flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-2xl">cloud_off</span>
        </div>
        <div>
          <div class="text-xs sm:text-sm font-bold text-amber-900 flex items-center gap-2">
            <span>Draf Laporan Offline Tersedia</span>
            <span class="px-2 py-0.5 rounded-full bg-amber-200/80 text-amber-800 text-[10px] font-extrabold uppercase tracking-wider">Antrean</span>
          </div>
          <p class="text-xs text-amber-700 mt-0.5">
            Terdapat <span class="whms-draft-count font-bold text-amber-900">0</span> laporan di perangkat ini yang belum tersinkronisasi ke server bandara.
          </p>
        </div>
      </div>
      <div class="flex items-center gap-2 w-full sm:w-auto">
        <button type="button" onclick="WHMS_OFFLINE.syncAllDrafts()" class="flex-1 sm:flex-none inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs shadow-xs transition-all active:scale-[0.98] cursor-pointer">
          <span class="material-symbols-outlined text-base">cloud_sync</span>
          <span>Sinkronkan Sekarang</span>
        </button>
      </div>
    </div>

    <!-- 1. HERO BENTO STAT METRIC CARDS (3 PERSONAL METRICS) -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 lg:gap-5">
      <!-- Card 1: Total Laporan Saya -->
      <div class="relative overflow-hidden rounded-2xl bg-white border border-slate-200/90 p-5 shadow-2xs hover:shadow-md transition-all duration-300 group">
        <div class="flex items-center justify-between gap-3">
          <div>
            <p class="text-[11px] font-bold tracking-wider uppercase text-slate-400 select-none">Total Laporan Saya</p>
            <h3 class="text-2xl sm:text-3xl font-extrabold text-slate-800 mt-1 tracking-tight">{{ number_format($totalLaporanSaya) }}</h3>
          </div>
          <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-700 flex items-center justify-center font-bold shadow-inner shrink-0 group-hover:scale-105 transition-transform">
            <span class="material-symbols-outlined text-2xl">inventory_2</span>
          </div>
        </div>
        <div class="mt-3.5 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
          <span>Seluruh berkas diajukan akun Anda</span>
          <span class="font-semibold text-slate-700">Akun Resmi</span>
        </div>
      </div>

      <!-- Card 2: Menunggu Validasi -->
      <div class="relative overflow-hidden rounded-2xl bg-white border border-slate-200/90 p-5 shadow-2xs hover:shadow-md transition-all duration-300 group">
        <div class="flex items-center justify-between gap-3">
          <div>
            <p class="text-[11px] font-bold tracking-wider uppercase text-rose-500 select-none">Menunggu Verifikasi</p>
            <h3 class="text-2xl sm:text-3xl font-extrabold text-rose-600 mt-1 tracking-tight">{{ number_format($menungguValidasi) }}</h3>
          </div>
          <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 border border-rose-100 flex items-center justify-center font-bold shadow-inner shrink-0 group-hover:scale-105 transition-transform">
            <span class="material-symbols-outlined text-2xl">pending_actions</span>
          </div>
        </div>
        <div class="mt-3.5 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
          <span>Antrean evaluasi Safety Manager</span>
          <span class="inline-flex items-center gap-1 font-semibold text-rose-600">
            <span class="w-1.5 h-1.5 rounded-full bg-rose-500 animate-pulse"></span>
            Proses Review
          </span>
        </div>
      </div>

      <!-- Card 3: Selesai / Ditangani -->
      <div class="relative overflow-hidden rounded-2xl bg-white border border-slate-200/90 p-5 shadow-2xs hover:shadow-md transition-all duration-300 group">
        <div class="flex items-center justify-between gap-3">
          <div>
            <p class="text-[11px] font-bold tracking-wider uppercase text-emerald-600 select-none">Selesai / Terverifikasi</p>
            <h3 class="text-2xl sm:text-3xl font-extrabold text-emerald-700 mt-1 tracking-tight">{{ number_format($sudahDitangani) }}</h3>
          </div>
          <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-700 border border-emerald-100 flex items-center justify-center font-bold shadow-inner shrink-0 group-hover:scale-105 transition-transform">
            <span class="material-symbols-outlined text-2xl">verified</span>
          </div>
        </div>
        <div class="mt-3.5 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
          <span>Telah divalidasi dan ditindaklanjuti</span>
          <span class="font-semibold text-emerald-700">Tervalidasi</span>
        </div>
      </div>
    </div>

    <!-- 1b. CUACA SAAT INI, PELUANG BIRDSTRIKE, DAN TITIK KUNJUNGAN HARI INI -->
    @include('partials.weather-widget')

    @include('partials.peluang-birdstrike-card', ['peluangSekarang' => $peluangSekarang])

    @include('partials.titik-pengamatan-prioritas', [
      'prioritas' => $kunjungiHariIni,
      'judul' => 'Kunjungi Hari Ini',
      'keterangan' => 'Urutan titik P1–P9 menurut skor zonasi tertinggi di cakupannya dari temuan burung '.config('whms_risk.titik_pengamatan.jendela_hari').' hari terakhir.',
    ])

    @include('partials.pengusiran-card')

  </main>
</div>
@endsection
