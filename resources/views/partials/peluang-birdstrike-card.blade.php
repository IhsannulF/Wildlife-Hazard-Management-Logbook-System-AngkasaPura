{{--
  Ringkasan peluang bird strike slot sekarang untuk petugas lapangan (PRD v2.1 F2).
  Parameter: $peluangSekarang = null | array{slot_mulai: string, dihitung_pada: string, grid: list<array>}.
--}}
@php
  $gayaPeluang = [
    'rendah' => 'bg-emerald-100 text-emerald-800',
    'sedang' => 'bg-yellow-100 text-yellow-900',
    'tinggi' => 'bg-rose-100 text-rose-800',
  ];
@endphp
<section id="peluangBirdstrikeCard" class="rounded-2xl bg-white border border-slate-200/90 p-4 sm:p-5 shadow-2xs">
  <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
    <span class="material-symbols-outlined text-lg text-rose-500">radar</span>
    Peluang Bird Strike Sekarang
  </h2>
  @if($peluangSekarang === null)
    <p class="text-xs text-slate-500 mt-2">Peluang belum dihitung. Perhitungan berjalan otomatis tiap 15 menit dan setiap laporan disimpan.</p>
  @else
    @php
      $slotMulai = \Carbon\Carbon::parse($peluangSekarang['slot_mulai']);
    @endphp
    <p class="text-[11px] text-slate-500 mt-0.5">Slot {{ $slotMulai->format('H:i') }}–{{ $slotMulai->copy()->addMinutes((int) config('whms_risk.peluang.slot_menit'))->format('H:i') }} WIB • dihitung {{ \Carbon\Carbon::parse($peluangSekarang['dihitung_pada'])->format('H:i') }} WIB</p>
    <ol class="mt-3 grid grid-cols-1 sm:grid-cols-5 gap-2">
      @foreach($peluangSekarang['grid'] as $baris)
        <li class="rounded-xl border border-slate-200 p-2.5" data-grid="{{ $baris['grid'] }}">
          <div class="flex items-center justify-between">
            <span class="text-xs font-extrabold text-slate-900">Grid {{ $baris['grid'] }}</span>
            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded {{ $gayaPeluang[$baris['kategori']] }}">{{ number_format($baris['peluang'], 2, ',', '.') }}</span>
          </div>
          <div class="text-[10px] text-slate-500 mt-0.5">RWY {{ $baris['runway'] }} • {{ \App\Services\Risk\BirdstrikeProbabilityService::CATEGORY_LABELS[$baris['kategori']] }}</div>
          <div class="text-[10px] text-slate-700 mt-1">{{ \App\Services\Risk\BirdstrikeProbabilityService::CATEGORY_ACTIONS[$baris['kategori']] }}</div>
        </li>
      @endforeach
    </ol>
  @endif
</section>
