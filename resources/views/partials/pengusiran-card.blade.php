{{-- Log tindakan pengusiran (PRD v2.1 FR-0.3): kartu ringkas + modal pencatatan cepat --}}

<section class="bg-white/95 rounded-2xl border border-slate-200/90 p-4 sm:p-5 shadow-2xs">
  <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
    <div class="flex items-center gap-2">
      <span class="material-symbols-outlined text-[#00A9C1] text-lg">campaign</span>
      <div>
        <h2 class="text-xs sm:text-sm font-bold text-slate-900">Log Tindakan Pengusiran</h2>
        <p class="text-[11px] text-slate-500">Catat setiap pengusiran (sirene, pyro, laser, patroli) beserta jam dan grid-nya.</p>
      </div>
    </div>
    <button type="button" onclick="bukaPengusiran()" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-[#00A9C1] hover:bg-[#007fa3] text-white font-semibold text-xs shadow-xs transition-colors cursor-pointer">
      <span class="material-symbols-outlined text-base">add</span>
      Catat Pengusiran
    </button>
  </div>

  @if($pengusiranTerakhir->isNotEmpty())
    <ul class="divide-y divide-slate-100 text-xs">
      @foreach($pengusiranTerakhir as $tindakan)
        <li class="py-1.5 flex flex-wrap items-center justify-between gap-x-3 gap-y-0.5">
          <span class="font-semibold text-slate-800">{{ $tindakan->alat?->nama_alat ?? 'Alat dihapus' }}</span>
          <span class="text-slate-500">Grid <strong class="text-slate-700">{{ $tindakan->grid }}</strong> · {{ $tindakan->waktu->translatedFormat('j M Y, H:i') }}</span>
          @if($tindakan->hasil)
            <span class="text-[10px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-semibold">{{ \App\Models\TindakanPengusiran::HASIL[$tindakan->hasil] ?? $tindakan->hasil }}</span>
          @endif
        </li>
      @endforeach
    </ul>
  @else
    <p class="text-xs text-slate-500">Belum ada tindakan pengusiran yang Anda catat.</p>
  @endif
</section>

@include('partials.pengusiran-dialog')
