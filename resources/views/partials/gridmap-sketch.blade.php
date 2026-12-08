{{--
  Sketsa gridmap A–L × 1–29 terhadap runway 10/28 (sama dengan AirportGridGeometry).
  Sel grid temuan disorot lewat renderGridmapSketch(grids, areaLabel).
--}}
@php
    $gridRows = \App\Support\AirportGridGeometry::ROWS;
    $gridColumns = \App\Support\AirportGridGeometry::COLUMNS;
    $zoneStyles = [
        'runway' => 'bg-slate-400/80',
        'taxiway' => 'bg-slate-600',
        'apron' => 'bg-sky-800/80',
        'perimeter' => 'bg-emerald-900/70',
    ];
    $zoneLabels = [
        'runway' => 'Runway',
        'taxiway' => 'Taxiway',
        'apron' => 'Apron',
        'perimeter' => 'Perimeter / Strip Rumput',
    ];
@endphp
<div class="p-4 rounded-xl bg-slate-900 text-white space-y-3">
  <div class="flex items-center justify-between gap-3 flex-wrap">
    <div class="flex items-center gap-2">
      <span class="material-symbols-outlined text-injourney-teal text-sm">grid_view</span>
      <span class="font-label-md text-label-md uppercase tracking-wider font-semibold text-slate-300">Sketsa Gridmap Runway 10/28</span>
    </div>
    <span class="text-xs text-slate-400">Target Sel Aktif: <strong class="text-warning-rose font-code-coordinate" id="schematicGridTarget">-</strong></span>
  </div>

  <div class="overflow-x-auto">
    <div class="min-w-[640px] font-code-coordinate text-[9px] text-slate-500" id="miniGridContainer"
         style="display:grid;grid-template-columns:14px repeat({{ $gridColumns }}, minmax(0, 1fr));gap:2px;">
      <div></div>
      @for ($column = 1; $column <= $gridColumns; $column++)
        <div class="text-center leading-3">{{ $column }}</div>
      @endfor

      @foreach ($gridRows as $row)
        <div class="flex items-center justify-center font-semibold">{{ $row }}</div>
        @for ($column = 1; $column <= $gridColumns; $column++)
          @php($zone = \App\Support\AirportGridGeometry::zone($row, $column))
          <div class="grid-cell h-3.5 rounded-[2px] {{ $zoneStyles[$zone] }}"
               data-grid="{{ $row }}-{{ $column }}"
               data-zone-class="{{ $zoneStyles[$zone] }}"
               data-zone-label="{{ $zoneLabels[$zone] }}"
               title="{{ $row }}-{{ $column }} · {{ $zoneLabels[$zone] }}"></div>
        @endfor
      @endforeach
    </div>
  </div>

  <div class="flex items-center justify-between gap-3 flex-wrap text-[11px] text-slate-400">
    <div class="flex items-center gap-3 flex-wrap">
      @foreach ($zoneStyles as $zone => $style)
        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-[2px] {{ $style }}"></span>{{ $zoneLabels[$zone] }}</span>
      @endforeach
      <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-[2px] bg-rose-500 ring-1 ring-white"></span>Lokasi Temuan</span>
    </div>
    <p class="italic" id="schematicZoneNote">Grid temuan tidak tercatat.</p>
  </div>
</div>

<script>
  /**
   * Sorot sel gridmap sesuai grid temuan pada berita acara.
   * Kode seperti "d-09", "D9", atau "D-09" dinormalkan menjadi "D-9".
   */
  function renderGridmapSketch(grids, areaLabel) {
    const normalize = (value) => {
      const match = String(value || '').trim().toUpperCase().match(/^([A-L])\s*[-_ ]?\s*0*([1-9]|[12][0-9])$/);
      return match ? match[1] + '-' + parseInt(match[2], 10) : null;
    };

    const activeGrids = [...new Set((grids || []).map(normalize).filter(Boolean))];
    const zoneLabels = [];

    document.querySelectorAll('#miniGridContainer .grid-cell').forEach(cell => {
      const isActive = activeGrids.includes(cell.dataset.grid);
      cell.className = 'grid-cell h-3.5 rounded-[2px] ' + (isActive
        ? 'bg-rose-500 ring-2 ring-white animate-pulse relative z-10'
        : cell.dataset.zoneClass);
      if (isActive && !zoneLabels.includes(cell.dataset.zoneLabel)) {
        zoneLabels.push(cell.dataset.zoneLabel);
      }
    });

    const target = document.getElementById('schematicGridTarget');
    if (target) {
      const gridText = activeGrids.length ? activeGrids.join(', ') : 'Tidak tercatat';
      target.innerText = areaLabel && areaLabel !== '-' ? gridText + ' (' + areaLabel + ')' : gridText;
    }

    const note = document.getElementById('schematicZoneNote');
    if (note) {
      note.innerText = zoneLabels.length
        ? 'Zona temuan: ' + zoneLabels.join(', ') + '.'
        : 'Grid temuan tidak tercatat pada gridmap A–L × 1–29.';
    }
  }
</script>
