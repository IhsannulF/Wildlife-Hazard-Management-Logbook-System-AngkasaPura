{{--
  Urutan prioritas titik pengamatan P1–P9 (PRD v2.1 FR-3.3).
  Parameter: $prioritas (ObservationPointService::priorities()), $judul, $keterangan, $klikPilihGrid (bool, peta statistik).
--}}
@php
  $kelasGaya = [
    'rendah' => ['dot' => 'bg-emerald-500', 'badge' => 'bg-emerald-100 text-emerald-800'],
    'sedang' => ['dot' => 'bg-yellow-400', 'badge' => 'bg-yellow-100 text-yellow-900'],
    'tinggi' => ['dot' => 'bg-orange-500', 'badge' => 'bg-orange-100 text-orange-900'],
    'sangat_tinggi' => ['dot' => 'bg-rose-600', 'badge' => 'bg-rose-100 text-rose-800'],
  ];
  $tanpaData = ['dot' => 'bg-slate-400', 'badge' => 'bg-slate-100 text-slate-600'];
  $klikPilihGrid = $klikPilihGrid ?? false;
@endphp
<section id="titikPengamatanPrioritas" class="rounded-2xl bg-white border border-slate-200/90 p-4 sm:p-5 shadow-2xs">
  <div class="flex flex-wrap items-start justify-between gap-2 mb-3">
    <div>
      <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
        <span class="material-symbols-outlined text-lg text-[#00A9C1]">pin_drop</span>
        {{ $judul }}
      </h2>
      <p class="text-[11px] text-slate-500 mt-0.5">{{ $keterangan }}</p>
    </div>
    <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200" title="Grid P1–P9 masih perkiraan dari gridmap sampai dikonfirmasi dengan aerodrome chart">Lokasi titik sementara</span>
  </div>

  @if(count($prioritas) === 0)
    <p class="text-xs text-slate-500">Belum ada titik pengamatan aktif.</p>
  @else
    <ol class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-9 gap-2">
      @foreach($prioritas as $item)
        @php
          $gaya = $kelasGaya[$item['kelas']] ?? $tanpaData;
          $label = $item['kelas'] ? \App\Services\Risk\GridRiskService::CLASS_LABELS[$item['kelas']] : 'Tanpa Data Burung';
        @endphp
        <li @if($klikPilihGrid) onclick="selectGrid('{{ $item['grid_terburuk'] ?? $item['titik']->grid }}')" @endif
            class="rounded-xl border border-slate-200 p-2.5 {{ $klikPilihGrid ? 'cursor-pointer hover:border-[#00A9C1]' : '' }} {{ $item['peringkat'] <= 3 && $item['kelas'] ? 'ring-1 ring-orange-200' : '' }}"
            title="{{ $item['titik']->nama }} • {{ $item['titik']->fokus }}">
          <div class="flex items-center justify-between gap-1">
            <span class="flex items-center gap-1.5 text-xs font-extrabold text-slate-900">
              <span class="w-2.5 h-2.5 rounded-full {{ $gaya['dot'] }}"></span>
              {{ $item['titik']->kode }}
            </span>
            <span class="text-[10px] font-bold text-slate-400">#{{ $item['peringkat'] }}</span>
          </div>
          <div class="text-[11px] text-slate-600 truncate mt-0.5">{{ $item['titik']->nama }}</div>
          <span class="inline-block mt-1 text-[10px] font-bold px-1.5 py-0.5 rounded {{ $gaya['badge'] }}">{{ $label }}</span>
          <div class="text-[10px] text-slate-500 mt-1">
            @if($item['skor'] !== null)
              {{ $item['total_ekor'] }} ekor • terberat Grid {{ $item['grid_terburuk'] }}
            @else
              Grid {{ $item['titik']->grid }}
            @endif
          </div>
        </li>
      @endforeach
    </ol>
  @endif
</section>
