@extends('layouts.app')

@section('title', 'Lapor Kendala — InJourney Airports')

@section('content')
<div class="min-h-screen bg-slate-50 text-slate-800 antialiased font-sans flex flex-col">

  @include('partials.navbar', ['activePage' => 'kendala'])

  @include('partials.page-header', [
    'title' => 'Lapor Kendala',
    'subtitle' => 'Laporkan masalah saat memakai aplikasi dan pantau tanggapan admin.',
    'icon' => 'support_agent',
  ])

  <main class="max-w-[1680px] w-full mx-auto px-4 sm:px-6 lg:px-8 py-4 sm:py-6 flex-1">

    @if(session('sukses'))
      <div class="mb-4 sm:mb-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center gap-2.5" role="status">
        <span class="material-symbols-outlined text-emerald-600 text-xl shrink-0">check_circle</span>
        <span class="text-xs sm:text-sm font-semibold">{{ session('sukses') }}</span>
      </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6 items-start">
      <form action="{{ route('kendala.store') }}" method="POST" class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 flex flex-col gap-4 shadow-2xs">
        @csrf
        <h2 class="text-sm font-bold text-slate-900">Tiket Baru</h2>

        <div>
          <label for="judul" class="block text-xs font-bold text-slate-700 mb-1.5">Judul</label>
          <input type="text" id="judul" name="judul" maxlength="150" required value="{{ old('judul') }}" placeholder="Mis. foto gagal diunggah"
                 class="w-full px-4 py-2.5 border rounded-xl text-base sm:text-sm bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#00A9C1] {{ $errors->has('judul') ? 'border-rose-400' : 'border-slate-300' }}">
          @error('judul')
            <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
          @enderror
        </div>

        <div>
          <label for="deskripsi" class="block text-xs font-bold text-slate-700 mb-1.5">Penjelasan</label>
          <textarea id="deskripsi" name="deskripsi" rows="5" maxlength="2000" required placeholder="Apa yang dilakukan, apa yang terjadi, dan kapan"
                    class="w-full px-4 py-2.5 border rounded-xl text-base sm:text-sm bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#00A9C1] {{ $errors->has('deskripsi') ? 'border-rose-400' : 'border-slate-300' }}">{{ old('deskripsi') }}</textarea>
          @error('deskripsi')
            <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
          @enderror
        </div>

        <button type="submit" class="w-full py-2.5 rounded-xl bg-[#007fa3] hover:bg-[#00607d] text-white text-sm font-bold cursor-pointer">Kirim</button>
      </form>

      <section class="lg:col-span-2 space-y-3" aria-labelledby="judulTiketSaya">
        <h2 id="judulTiketSaya" class="text-sm font-bold text-slate-900">Tiket Saya</h2>

        @forelse($tiketList as $tiket)
          <article class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 shadow-2xs">
            <div class="flex items-start justify-between gap-3">
              <h3 class="min-w-0 text-sm font-bold text-slate-800 break-words">#{{ $tiket->id }} {{ $tiket->judul }}</h3>
              @include('partials.badge-status-kendala', ['status' => $tiket->status])
            </div>
            <p class="mt-1 text-[11px] text-slate-500">{{ $tiket->created_at->timezone(config('whms_risk.zona_waktu'))->format('d/m/Y H:i') }} WIB</p>
            <p class="mt-2 text-xs sm:text-sm text-slate-600 whitespace-pre-line break-words">{{ $tiket->deskripsi }}</p>
            @if($tiket->tanggapan)
              <div class="mt-3 p-3 rounded-xl bg-slate-50 border border-slate-200">
                <p class="text-[11px] font-bold text-slate-500">Tanggapan admin</p>
                <p class="mt-0.5 text-xs sm:text-sm text-slate-700 whitespace-pre-line break-words">{{ $tiket->tanggapan }}</p>
              </div>
            @endif
          </article>
        @empty
          <p class="bg-white border border-slate-200 rounded-2xl p-8 text-center text-sm text-slate-500">Belum ada kendala yang Anda laporkan.</p>
        @endforelse

        {{ $tiketList->links() }}
      </section>
    </div>
  </main>
</div>
@endsection
