<!-- 1. KPI SUMMARY BAR (4 CARDS) -->
<div id="kpiSummaryGrid" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
  
  <!-- KPI 1: Grid Terpadat -->
  <div class="bg-card-bg rounded-xl border border-border-subtle p-3.5 shadow-sm relative overflow-hidden flex flex-col justify-between">
    <div class="absolute top-0 left-0 right-0 h-[3px] bg-warning-rose"></div>
    <div>
      <div class="flex items-center justify-between mb-1">
        <span class="text-[10px] sm:text-[11px] uppercase text-secondary font-bold tracking-wider">Grid Temuan Terbanyak</span>
        @if($gridTeratas = $gridAgg[$top5Grids[0]['grid'] ?? ''] ?? null)
          <span class="inline-flex items-center text-[10px] px-1.5 py-0.5 rounded-full font-bold {{ $gridTeratas['risk_badge_class'] }}" title="Kelas risiko grid {{ $gridTeratas['grid'] }}">{{ $gridTeratas['risk_level'] }}</span>
        @endif
      </div>
      <div class="text-lg sm:text-xl font-bold text-slate-navy tracking-tight mt-1">Grid {{ $gridTerpadatTitle }}</div>
    </div>
    <div class="mt-2 pt-2 border-t border-border-subtle flex items-center justify-between text-[11px] text-secondary">
      <span>{{ $gridTerpadatCount }} Temuan / {{ $gridTerpadatPct }}% insiden</span>
      <span class="font-code-coordinate text-warning-rose font-bold truncate">{{ $top5Grids[0]['name'] ?? '-' }}</span>
    </div>
  </div>

  <!-- KPI 2: Total Titik Terpetakan -->
  <div class="bg-card-bg rounded-xl border border-border-subtle p-3.5 shadow-sm relative overflow-hidden flex flex-col justify-between">
    <div class="absolute top-0 left-0 right-0 h-[3px] bg-injourney-teal"></div>
    <div>
      <div class="flex items-center justify-between mb-1">
        <span class="text-[10px] sm:text-[11px] uppercase text-secondary font-bold tracking-wider">Total Temuan Terpetakan</span>
      </div>
      <div class="text-lg sm:text-xl font-bold text-slate-navy tracking-tight mt-1">{{ $totalTitikTerpetakan }} Temuan</div>
    </div>
    <div class="mt-2 pt-2 border-t border-border-subtle flex items-center justify-between text-[11px] text-secondary">
      <span>{{ $totalBurungGlobal ?? 0 }} Ekor Burung ({{ $totalSelAktif }} Sel Aktif)</span>
      <span class="font-code-coordinate text-injourney-teal font-bold">29×12 Grid (348 Titik)</span>
    </div>
  </div>

  <!-- KPI 3: Zona Kritis Runway Strip -->
  <div class="bg-card-bg rounded-xl border border-border-subtle p-3.5 shadow-sm relative overflow-hidden flex flex-col justify-between">
    <div class="absolute top-0 left-0 right-0 h-[3px] bg-alert-amber"></div>
    <div>
      <div class="flex items-center justify-between mb-1">
        <span class="text-[10px] sm:text-[11px] uppercase text-secondary font-bold tracking-wider">Zona Runway</span>
        <span class="inline-flex items-center gap-1 text-[10px] px-1.5 py-0.5 rounded-full font-semibold {{ $runwayActiveCount > 0 ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100 text-emerald-900' }}">
          {{ $runwayActiveCount > 0 ? 'Perlu Penanganan' : 'Tidak Ada Tunggakan' }}
        </span>
      </div>
      <div class="text-lg sm:text-xl font-bold text-slate-navy tracking-tight mt-1">{{ $runwayActiveCount }} Grid Belum Ditangani</div>
    </div>
    <div class="mt-2 pt-2 border-t border-border-subtle flex items-center justify-between text-[11px] text-secondary">
      <span>Grid zona runway dengan laporan yang belum ditangani</span>
    </div>
  </div>

  <!-- KPI 4: Temuan Ditangani -->
  <div class="bg-card-bg rounded-xl border border-border-subtle p-3.5 shadow-sm relative overflow-hidden flex flex-col justify-between">
    <div class="absolute top-0 left-0 right-0 h-[3px] bg-resolved-emerald"></div>
    <div>
      <div class="flex items-center justify-between mb-1">
        <span class="text-[10px] sm:text-[11px] uppercase text-secondary font-bold tracking-wider">Temuan Ditangani</span>
      </div>
      <div class="text-lg sm:text-xl font-bold text-slate-navy tracking-tight mt-1">{{ $efektivitasDispersal === null ? '–' : str_replace('.', ',', (string) $efektivitasDispersal).'%' }}</div>
    </div>
    <div class="mt-2 pt-2 border-t border-border-subtle flex items-center justify-between text-[11px] text-secondary">
      <span>Di grid yang semua laporannya selesai</span>
      <span class="font-code-coordinate text-resolved-emerald font-bold">{{ $totalHandledAll }}/{{ $totalTitikTerpetakan }} Temuan</span>
    </div>
  </div>

</div>
