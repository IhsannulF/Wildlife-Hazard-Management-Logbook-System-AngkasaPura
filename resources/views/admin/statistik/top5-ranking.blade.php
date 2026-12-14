<!-- CARD 2: PERINGKAT HOTSPOT, COLDSPOT & BURUNG TERBANYAK (SPAN 1 COLUMN) -->
@php
  $kelasBar = [
    'rendah' => 'bg-emerald-500',
    'sedang' => 'bg-yellow-400',
    'tinggi' => 'bg-orange-500',
    'sangat_tinggi' => 'bg-warning-rose',
  ];
  $maxSkorHotspot = max(1, (float) ($hotspotTop10[0]['skor'] ?? 1));
  $fmtSkor = fn ($v) => number_format((float) $v, 1, ',', '.');
@endphp
<div id="top5Card" class="lg:col-span-1 bg-card-bg rounded-xl border border-border-subtle p-3.5 sm:p-4 shadow-sm flex flex-col justify-between">
  <div>
    <!-- Header with Tab Switcher -->
    <div class="flex items-center justify-between mb-3 pb-2 border-b border-border-subtle">
      <div class="flex items-center gap-1 bg-surface-container-low p-1 rounded-lg border border-border-subtle">
        <button type="button" id="btnTabHotspot" onclick="switchRankingTab('hotspot')" class="text-[11px] px-2.5 py-1 rounded-md bg-injourney-teal text-white font-bold transition-all cursor-pointer shadow-2xs flex items-center gap-1">
          Hotspot
        </button>
        <button type="button" id="btnTabColdspot" onclick="switchRankingTab('coldspot')" class="text-[11px] px-2.5 py-1 rounded-md text-secondary hover:text-slate-navy font-semibold transition-all cursor-pointer flex items-center gap-1">
          Coldspot
        </button>
        <button type="button" id="btnTabBurung" onclick="switchRankingTab('burung')" class="text-[11px] px-2.5 py-1 rounded-md text-secondary hover:text-slate-navy font-semibold transition-all cursor-pointer flex items-center gap-1">
          <span class="material-symbols-outlined text-xs">flutter</span>
          <span>Burung</span>
        </button>
      </div>
    </div>

    <!-- TAB 1: TOP 10 HOTSPOT (skor zonasi tertinggi) -->
    <div id="tabContentHotspot" class="space-y-2">
      <div class="flex items-center justify-between text-[10px] text-slate-500 font-semibold mb-1">
        <h2 class="uppercase">Top 10 Hotspot (Skor Zonasi Tertinggi)</h2>
        <span class="text-injourney-teal font-bold">{{ $periodeLabel }}</span>
      </div>
      @forelse($hotspotTop10 as $index => $hotspot)
        <div onclick="selectGrid('{{ $hotspot['grid'] }}')" class="cursor-pointer group" title="Grid {{ $hotspot['grid'] }}: {{ $hotspot['total_ekor'] }} ekor dari {{ $hotspot['pengamatan'] }} pengamatan">
          <div class="flex justify-between items-center text-[11px] mb-1">
            <span class="font-bold text-slate-navy group-hover:text-injourney-teal transition-colors flex items-center gap-1.5 truncate mr-2">
              <span class="w-3.5 h-3.5 rounded-full bg-slate-100 text-slate-700 text-center text-[9px] font-black inline-flex items-center justify-center shrink-0">{{ $index + 1 }}</span>
              <span class="truncate">Grid {{ $hotspot['grid'] }}</span>
              @php
                $statusGrid = $statusHotspot[$hotspot['grid']] ?? \App\Services\Risk\MitigationService::STATUS_OPEN;
              @endphp
              <span data-status-mitigasi="{{ $statusGrid }}" class="shrink-0 px-1.5 py-0.5 rounded-full text-[9px] font-bold {{ ['ditangani' => 'bg-emerald-100 text-emerald-800', 'muncul_lagi' => 'bg-rose-100 text-rose-800'][$statusGrid] ?? 'bg-slate-100 text-slate-600' }}">
                {{ \App\Services\Risk\MitigationService::STATUS_LABELS[$statusGrid] }}
              </span>
            </span>
            <span class="font-code-coordinate font-bold text-slate-700 whitespace-nowrap">{{ $hotspot['total_ekor'] }} ekor • S {{ $fmtSkor($hotspot['skor']) }}</span>
          </div>
          <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
            <div class="{{ $kelasBar[$hotspot['kelas']] }} h-1.5 rounded-full transition-all duration-500" style="width: {{ round($hotspot['skor'] / $maxSkorHotspot * 100) }}%"></div>
          </div>
        </div>
      @empty
        <div class="text-center py-6 text-xs text-secondary">Belum ada temuan burung pada periode ini.</div>
      @endforelse
    </div>

    <!-- TAB 2: 5 COLDSPOT (grid terpantau dengan skor terendah) -->
    <div id="tabContentColdspot" class="hidden space-y-2">
      <div class="flex items-center justify-between text-[10px] text-slate-500 font-semibold mb-1">
        <h2 class="uppercase">5 Coldspot (Grid Terpantau, Skor Terendah)</h2>
        <span class="text-injourney-teal font-bold">{{ $periodeLabel }}</span>
      </div>
      @forelse($coldspotTop5 as $index => $coldspot)
        <div onclick="selectGrid('{{ $coldspot['grid'] }}')" class="cursor-pointer group flex justify-between items-center text-[11px] p-1.5 rounded-lg hover:bg-surface-container-low" title="Grid {{ $coldspot['grid'] }}: {{ $coldspot['total_ekor'] }} ekor dari {{ $coldspot['pengamatan'] }} pengamatan">
          <span class="font-bold text-slate-navy group-hover:text-injourney-teal flex items-center gap-1.5">
            <span class="w-2.5 h-2.5 rounded-full {{ $kelasBar[$coldspot['kelas']] }}"></span>
            Grid {{ $coldspot['grid'] }}
          </span>
          <span class="font-code-coordinate font-bold text-slate-700 whitespace-nowrap">{{ $coldspot['total_ekor'] }} ekor • S {{ $fmtSkor($coldspot['skor']) }}</span>
        </div>
      @empty
        <div class="text-center py-6 text-xs text-secondary">Belum ada temuan burung pada periode ini.</div>
      @endforelse
      <p class="text-[10px] text-secondary pt-1">Hanya grid yang pernah dipantau dan ada temuan burung; grid tanpa temuan tidak diperingkat.</p>
    </div>

    <!-- TAB 3: TOP 5 PENGUMPULAN SPESIES BURUNG TERBANYAK -->
    <div id="tabContentBurung" class="hidden space-y-2.5">
      <div class="flex items-center justify-between text-[10px] text-slate-500 font-semibold mb-1">
        <span>TOTAL PENGUMPULAN:</span>
        <span class="font-code-coordinate font-bold text-[#00A9C1]">{{ $totalBurungGlobal ?? 0 }} Ekor ({{ $totalLaporanBurungGlobal ?? 0 }} BA)</span>
      </div>
      @forelse($topBurungGlobal ?? [] as $bTop)
        <div class="p-2 rounded-lg bg-surface-container-low/70 border border-border-subtle group hover:border-[#00A9C1] transition-colors">
          <div class="flex justify-between items-center text-[11px] mb-1">
            <span class="font-bold text-slate-navy flex items-center gap-1.5 truncate mr-2">
              <span class="w-3.5 h-3.5 rounded-full bg-cyan-100 text-[#007fa3] text-center text-[9px] font-black inline-flex items-center justify-center shrink-0">
                {{ $bTop['rank'] }}
              </span>
              <span class="truncate">{{ $bTop['nama'] }}</span>
            </span>
            <span class="font-code-coordinate font-bold text-slate-800 whitespace-nowrap">{{ $bTop['count'] }} Ekor ({{ $bTop['percentage'] }}%)</span>
          </div>
          <div class="w-full bg-slate-200 rounded-full h-1.5 overflow-hidden">
            <div class="{{ $bTop['color'] }} h-1.5 rounded-full transition-all duration-500" style="width: {{ $bTop['bar_width'] }}%"></div>
          </div>
        </div>
      @empty
        <div class="text-center py-6 text-xs text-secondary">
          Tidak ada catatan pengumpulan burung pada periode ini.
        </div>
      @endforelse
    </div>
  </div>

  <div class="mt-3 pt-2.5 border-t border-border-subtle flex items-center justify-between text-[10px] text-secondary">
    <span>Data terintegrasi logbook AMC</span>
    <span class="font-code-coordinate font-bold text-injourney-teal">ICAO Doc 9137 Part 3</span>
  </div>
</div>
