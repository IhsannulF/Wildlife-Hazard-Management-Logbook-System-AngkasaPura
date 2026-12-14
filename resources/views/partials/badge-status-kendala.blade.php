@php
  $warnaStatus = match($status) {
    'selesai' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
    'diproses' => 'bg-amber-50 text-amber-800 border-amber-200',
    default => 'bg-cyan-50 text-[#00607d] border-cyan-200',
  };
@endphp
<span class="inline-block shrink-0 px-2 py-0.5 rounded border text-[11px] font-bold {{ $warnaStatus }}">{{ \App\Models\TiketKendala::STATUS[$status] }}</span>
