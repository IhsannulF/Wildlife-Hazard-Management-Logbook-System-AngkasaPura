@extends('layouts.app')

@section('title', 'Tiket Kendala — InJourney Airports')

@section('content')
<div class="min-h-screen bg-slate-50 text-slate-800 antialiased font-sans flex flex-col">

  @include('partials.navbar', ['activePage' => 'kendala'])

  @include('partials.page-header', [
    'title' => 'Tiket Kendala',
    'subtitle' => 'Kendala aplikasi yang dilaporkan pegawai. Tiket yang belum selesai tampil lebih dulu.',
    'icon' => 'support_agent',
  ])

  <main class="max-w-[1680px] w-full mx-auto px-4 sm:px-6 lg:px-8 py-4 sm:py-6 space-y-4 flex-1">

    @if(session('sukses'))
      <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center gap-2.5" role="status">
        <span class="material-symbols-outlined text-emerald-600 text-xl shrink-0">check_circle</span>
        <span class="text-xs sm:text-sm font-semibold">{{ session('sukses') }}</span>
      </div>
    @endif

    @if($errors->any())
      <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs sm:text-sm font-semibold" role="alert">
        @if(old('tiket_id')) Tiket #{{ old('tiket_id') }}: @endif{{ $errors->first() }}
      </div>
    @endif

    <nav class="flex flex-wrap gap-2" aria-label="Filter status">
      @foreach(['' => 'Semua'] + \App\Models\TiketKendala::STATUS as $nilai => $label)
        @php $aktif = ($filters['status'] ?? '') === $nilai; @endphp
        <a href="{{ route('admin.kendala.index', $nilai ? ['status' => $nilai] : []) }}" @if($aktif) aria-current="page" @endif
           class="px-3 py-1.5 rounded-lg border text-xs font-bold {{ $aktif ? 'bg-[#007fa3] border-[#007fa3] text-white' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50' }}">
          {{ $label }} ({{ $nilai ? ($jumlahPerStatus[$nilai] ?? 0) : $jumlahPerStatus->sum() }})
        </a>
      @endforeach
    </nav>

    @forelse($tiketList as $tiket)
      @php $formGagal = (string) old('tiket_id') === (string) $tiket->id; @endphp
      <article class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 shadow-2xs grid grid-cols-1 lg:grid-cols-2 gap-4 lg:gap-6">
        <div class="min-w-0">
          <div class="flex items-start justify-between gap-3">
            <h2 class="min-w-0 text-sm font-bold text-slate-800 break-words">#{{ $tiket->id }} {{ $tiket->judul }}</h2>
            @include('partials.badge-status-kendala', ['status' => $tiket->status])
          </div>
          <p class="mt-1 text-[11px] text-slate-500">
            {{ $tiket->user?->namalengkap ?: ($tiket->user?->username ?? 'Akun terhapus') }},
            {{ $tiket->created_at->timezone(config('whms_risk.zona_waktu'))->format('d/m/Y H:i') }} WIB
            @if($tiket->selesai_pada)
              · selesai {{ $tiket->selesai_pada->timezone(config('whms_risk.zona_waktu'))->format('d/m/Y H:i') }} WIB
            @endif
          </p>
          <p class="mt-2 text-xs sm:text-sm text-slate-600 whitespace-pre-line break-words">{{ $tiket->deskripsi }}</p>
        </div>

        <form action="{{ route('admin.kendala.update', $tiket) }}" method="POST" class="flex flex-col gap-3">
          @csrf
          @method('PUT')
          <input type="hidden" name="tiket_id" value="{{ $tiket->id }}">
          <div>
            <label for="tanggapan-{{ $tiket->id }}" class="block text-xs font-bold text-slate-700 mb-1.5">Tanggapan</label>
            <textarea id="tanggapan-{{ $tiket->id }}" name="tanggapan" rows="3" maxlength="2000" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-[#00A9C1]">{{ $formGagal ? old('tanggapan') : $tiket->tanggapan }}</textarea>
          </div>
          <div class="flex items-center gap-2">
            <select name="status" aria-label="Status tiket #{{ $tiket->id }}" class="flex-1 sm:flex-none sm:w-40 px-3 py-2 border border-slate-300 rounded-xl text-base sm:text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#00A9C1]">
              @foreach(\App\Models\TiketKendala::STATUS as $nilai => $label)
                <option value="{{ $nilai }}" @selected(($formGagal ? old('status') : $tiket->status) === $nilai)>{{ $label }}</option>
              @endforeach
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#007fa3] hover:bg-[#00607d] text-white text-sm font-bold cursor-pointer">Simpan</button>
          </div>
        </form>
      </article>
    @empty
      <p class="bg-white border border-slate-200 rounded-2xl p-8 text-center text-sm text-slate-500">Tidak ada tiket kendala.</p>
    @endforelse

    {{ $tiketList->links() }}
  </main>
</div>
@endsection
