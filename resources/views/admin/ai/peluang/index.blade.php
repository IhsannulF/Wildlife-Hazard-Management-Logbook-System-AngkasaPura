<!DOCTYPE html>
<html lang="id" class="h-full bg-canvas-light text-on-surface">
<head>
  <meta charset="utf-8"/>
  <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Peluang Bird Strike - InJourney Airports</title>

  <!-- Favicon InJourney Airports -->
  <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
  <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
  <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
  <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
  <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">

  <!-- Google Fonts: DM Sans & Material Symbols -->
  <link href="https://fonts.googleapis.com" rel="preconnect"/>
  <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect"/>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,100..1000;1,9..40,100..1000&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />

  <!-- Tailwind CSS CDN with configuration -->
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <script id="tailwind-config">
    tailwind.config = {
      darkMode: "class",
      theme: {
        extend: {
          colors: {
            "primary": "#006874",
            "primary-fixed": "#97f0ff",
            "alert-amber": "#F59E0B",
            "tertiary": "#006780",
            "secondary": "#565e74",
            "injourney-teal": "#00A3B4",
            "injourney-dark-teal": "#0891B2",
            "slate-navy": "#0F172A",
            "border-subtle": "#E2E8F0",
            "canvas-light": "#F8FAFC",
            "on-surface": "#0b1c30",
            "card-bg": "#FFFFFF",
            "resolved-emerald": "#10B981",
            "warning-rose": "#EF4444",
          },
          fontFamily: {
            sans: ["DM Sans", "sans-serif"],
          }
        }
      }
    }
  </script>
  <style>
    .material-symbols-outlined {
      font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
      display: inline-block;
      vertical-align: middle;
      line-height: 1;
    }
    /* Custom scrollbar */
    ::-webkit-scrollbar { width: 6px; height: 6px; }
    ::-webkit-scrollbar-track { background: #F8FAFC; }
    ::-webkit-scrollbar-thumb { background: #CBD5E1; border-radius: 9999px; }
    ::-webkit-scrollbar-thumb:hover { background: #94A3B8; }

    .logbook-table-wrapper {
      overflow-x: auto;
      -webkit-overflow-scrolling: touch;
    }
    .logbook-table-wrapper table {
      min-width: 960px;
    }
  </style>
</head>
<body class="min-h-full bg-canvas-light text-on-surface font-sans antialiased selection:bg-injourney-teal selection:text-white flex flex-col">

  @php
    $kategoriGaya = [
      'rendah' => ['fill' => '#22C55E', 'opacity' => 0.28, 'badge' => 'bg-emerald-100 text-emerald-800', 'bar' => 'bg-emerald-500'],
      'sedang' => ['fill' => '#FACC15', 'opacity' => 0.55, 'badge' => 'bg-yellow-100 text-yellow-900', 'bar' => 'bg-yellow-400'],
      'tinggi' => ['fill' => '#EF4444', 'opacity' => 0.65, 'badge' => 'bg-rose-100 text-rose-800', 'bar' => 'bg-rose-500'],
    ];
    $labelKategori = \App\Services\Risk\BirdstrikeProbabilityService::CATEGORY_LABELS;
    $aksiKategori = \App\Services\Risk\BirdstrikeProbabilityService::CATEGORY_ACTIONS;
    $labelVariabel = \App\Services\Risk\BirdstrikeProbabilityService::VARIABLE_LABELS;
    $persen = fn (float $p): string => number_format($p * 100, 1, ',', '.').'%';
    $angka = fn (float $p): string => number_format($p, 2, ',', '.');
    $rows = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L'];
    $x0 = 41.0; $y0 = 121.0; $cw = 941.0 / 29.0; $rh = 395.0 / 12.0;
    $slotSekarang = $slots[0];
    $slotLabel = fn ($slot): string => $slot->format('H:i').'–'.$slot->addMinutes((int) config('whms_risk.peluang.slot_menit'))->format('H:i');
    $pesanAtc = $selected
      ? sprintf('WHMS Juanda: peluang bird strike %s (%s) di Grid %s dekat RWY %s, slot %s WIB. %s',
          $labelKategori[$selected['kategori']], $angka($selected['peluang']), $selectedGrid, $selected['runway'], $slotLabel($slotSekarang), $aksiKategori[$selected['kategori']])
      : '';
  @endphp

  @include('partials.navbar', ['activePage' => 'ai_peluang'])

  @include('partials.navbar-ai', [
    'title' => 'Peluang Bird Strike per Grid',
    'subtitle' => 'Rumus logistik Pak Bagus: cuaca, jam, kawanan, traffic, dan pengusiran per grid per slot 30 menit, sampai 3 jam ke depan.',
    'icon' => 'radar',
  ])

  <main class="flex-1 max-w-[1680px] w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">

    <nav class="flex items-center gap-2 text-xs text-slate-500 font-medium">
      <a href="{{ route('admin.dashboard') }}" class="hover:text-[#00A9C1] transition-colors flex items-center gap-1">
        <span class="material-symbols-outlined text-sm">home</span>
        Beranda
      </a>
      <span>/</span>
      <span class="text-slate-400">Kecerdasan Buatan (AI)</span>
      <span>/</span>
      <span class="text-slate-800 font-semibold">Peluang Bird Strike</span>
    </nav>

    @if(session('sukses'))
      <div class="bg-emerald-50 text-emerald-800 border border-emerald-200 rounded-xl p-3.5 flex items-center gap-2 text-xs font-medium shadow-2xs">
        <span class="material-symbols-outlined text-emerald-600 text-lg">check_circle</span>
        <span>{{ session('sukses') }} Peluang sudah dihitung ulang.</span>
      </div>
    @endif
    @if($errors->any())
      <div class="bg-rose-50 text-rose-800 border border-rose-200 rounded-xl p-3.5 text-xs font-medium shadow-2xs">
        @foreach($errors->all() as $error)
          <div>{{ $error }}</div>
        @endforeach
      </div>
    @endif

    <!-- 1. STATUS & WAKTU ACUAN -->
    <section class="bg-card-bg rounded-xl border border-border-subtle p-4 shadow-sm flex flex-wrap items-center justify-between gap-3">
      <div class="text-xs text-slate-600 space-y-0.5">
        <div class="font-bold text-slate-900 text-sm flex items-center gap-2">
          Slot sekarang {{ $slotLabel($slotSekarang) }} WIB
          @if($isSimulation)
            <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 text-[10px] font-bold">Simulasi {{ $waktuAcuan->translatedFormat('d M Y H:i') }}</span>
          @endif
        </div>
        <div>Waktu acuan {{ $waktuAcuan->format('d/m/Y H:i') }} WIB • dihitung {{ $dihitungPada->format('d/m/Y H:i') }} WIB • cuaca: {{ $selected['sumber_cuaca'] ?? '-' }}</div>
        <div class="flex flex-wrap gap-2 pt-1">
          @foreach($labelKategori as $kunci => $label)
            <span class="px-2 py-0.5 rounded {{ $kategoriGaya[$kunci]['badge'] }} font-bold text-[11px]">{{ $label }}: {{ $categoryCounts[$kunci] ?? 0 }} grid</span>
          @endforeach
        </div>
      </div>
      <form method="GET" action="{{ route('admin.ai.peluang.index') }}" class="flex flex-wrap items-end gap-2 text-xs">
        <label class="flex flex-col gap-1 font-semibold text-slate-700">
          Simulasi pada waktu lain
          <input type="datetime-local" name="waktu" value="{{ $waktuInput }}" class="rounded-lg border border-border-subtle px-2 py-1.5 text-xs">
        </label>
        <button type="submit" class="px-3 py-2 rounded-lg bg-injourney-teal text-white font-bold cursor-pointer">Hitung</button>
        @if($isSimulation)
          <a href="{{ route('admin.ai.peluang.index') }}" class="px-3 py-2 rounded-lg border border-border-subtle font-semibold text-slate-700">Kembali ke sekarang</a>
        @endif
      </form>
    </section>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-5">

      <!-- 2. HEATMAP SLOT SEKARANG -->
      <section class="xl:col-span-2 bg-card-bg rounded-xl border border-border-subtle p-3.5 shadow-sm">
        <div class="flex items-center justify-between mb-2">
          <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
            <span class="material-symbols-outlined text-injourney-teal">grid_4x4</span>
            Heatmap peluang slot {{ $slotLabel($slotSekarang) }}
          </h2>
          <div class="flex items-center gap-3 text-[11px] text-slate-600">
            <span class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-emerald-500"></span>&lt; 0,10</span>
            <span class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-yellow-400"></span>0,10–0,25</span>
            <span class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-rose-500"></span>&gt; 0,25</span>
          </div>
        </div>
        <div class="relative w-full overflow-hidden bg-slate-950 rounded-xl border border-slate-700">
          <div class="relative w-full" style="aspect-ratio: 1024/723;">
            <img src="{{ asset('images/gridmap_juanda.jpg') }}" alt="Gridmap Bandara Juanda" class="w-full h-full object-fill block pointer-events-none" onerror="this.src='{{ asset('images/gridmap_injourney.jpeg') }}'">
            <svg viewBox="0 0 1024 723" preserveAspectRatio="none" class="absolute inset-0 w-full h-full">
              @foreach($rows as $rIdx => $rChar)
                @for($cNum = 1; $cNum <= 29; $cNum++)
                  @php
                    $kode = $rChar.'-'.$cNum;
                    $sel = $heatmap[$kode] ?? null;
                    $gaya = $kategoriGaya[$sel['kategori'] ?? 'rendah'];
                    $sx = round($x0 + ($cNum - 1) * $cw, 2);
                    $sy = round($y0 + $rIdx * $rh, 2);
                  @endphp
                  @if($sel)
                    <a href="{{ route('admin.ai.peluang.index', array_filter(['grid' => $kode, 'waktu' => $waktuInput ?: null])) }}">
                      <rect x="{{ $sx }}" y="{{ $sy }}" width="{{ round($cw, 2) }}" height="{{ round($rh, 2) }}" fill="{{ $gaya['fill'] }}" fill-opacity="{{ $gaya['opacity'] }}" stroke="{{ $kode === $selectedGrid ? '#38BDF8' : 'rgba(255,255,255,0.18)' }}" stroke-width="{{ $kode === $selectedGrid ? 2.5 : 0.6 }}" data-grid="{{ $kode }}" data-kategori="{{ $sel['kategori'] }}">
                        <title>Grid {{ $kode }} • RWY {{ $sel['runway'] }} • p = {{ $angka($sel['peluang']) }} ({{ $labelKategori[$sel['kategori']] }})</title>
                      </rect>
                      @if($sel['peluang'] >= config('whms_risk.peluang.ambang.sedang'))
                        <text x="{{ $sx + $cw / 2 }}" y="{{ $sy + $rh / 2 + 3 }}" font-size="8" font-weight="900" fill="#FFFFFF" text-anchor="middle" pointer-events="none" style="paint-order: stroke; stroke: #0F172A; stroke-width: 2px;">{{ $angka($sel['peluang']) }}</text>
                      @endif
                    </a>
                  @endif
                @endfor
              @endforeach
            </svg>
          </div>
        </div>
        <p class="text-[11px] text-slate-500 mt-2">Klik sel untuk melihat faktor penyumbang. Grid dan jarak runway masih perkiraan dari gridmap (belum dikalibrasi aerodrome chart).</p>
      </section>

      <!-- 3. PANEL FAKTOR & AKSI CEPAT -->
      <section class="bg-card-bg rounded-xl border border-border-subtle p-4 shadow-sm space-y-4" id="panelFaktor">
        @if($selected)
          <div class="flex items-start justify-between gap-2">
            <div>
              <div class="text-[11px] text-slate-500 font-semibold uppercase">Grid terpilih</div>
              <div class="text-xl font-black text-slate-900">Grid {{ $selectedGrid }} <span class="text-xs font-semibold text-slate-500">RWY {{ $selected['runway'] }}</span></div>
            </div>
            <div class="text-right">
              <div class="text-2xl font-black text-slate-900">{{ $angka($selected['peluang']) }}</div>
              <span class="px-2 py-0.5 rounded text-[11px] font-bold {{ $kategoriGaya[$selected['kategori']]['badge'] }}">{{ $labelKategori[$selected['kategori']] }}</span>
            </div>
          </div>
          <p class="text-xs text-slate-700 bg-slate-50 border border-border-subtle rounded-lg p-2.5"><strong>Aksi:</strong> {{ $aksiKategori[$selected['kategori']] }}</p>

          <div>
            <h3 class="text-xs font-bold text-slate-900 mb-1.5">Faktor penyumbang (β·x)</h3>
            <table class="w-full text-[11px]">
              <thead>
                <tr class="text-slate-500 text-left"><th class="py-1">Variabel</th><th class="py-1 text-right">x</th><th class="py-1 text-right">β·x</th></tr>
              </thead>
              <tbody class="divide-y divide-border-subtle">
                @foreach($labelVariabel as $kunci => $label)
                  @php $kontribusi = (float) ($selected['kontribusi'][$kunci] ?? 0); @endphp
                  <tr data-variabel="{{ $kunci }}">
                    <td class="py-1 text-slate-700">{{ $label }}</td>
                    <td class="py-1 text-right font-mono text-slate-500">{{ $kunci === 'konstanta' ? '—' : number_format((float) ($selected['variabel'][$kunci] ?? 0), 2, ',', '.') }}</td>
                    <td class="py-1 text-right font-mono font-bold {{ $kontribusi > 0 ? 'text-rose-700' : ($kontribusi < 0 ? 'text-emerald-700' : 'text-slate-400') }}">{{ ($kontribusi > 0 ? '+' : '').number_format($kontribusi, 2, ',', '.') }}</td>
                  </tr>
                @endforeach
                <tr class="font-bold"><td class="py-1">logit(p)</td><td></td><td class="py-1 text-right font-mono">{{ number_format($selected['logit'], 2, ',', '.') }}</td></tr>
              </tbody>
            </table>
          </div>

          @unless($isSimulation)
            <div class="space-y-2">
              <h3 class="text-xs font-bold text-slate-900">Aksi cepat di Grid {{ $selectedGrid }}</h3>
              <div class="flex flex-wrap gap-2">
                @foreach($quickActions as $kunci => $aksi)
                  <form method="POST" action="{{ route('pengusiran.store') }}">
                    @csrf
                    <input type="hidden" name="alat_id" value="{{ $aksi['alat_id'] }}">
                    <input type="hidden" name="grid" value="{{ $selectedGrid }}">
                    <input type="hidden" name="waktu" value="{{ now(config('whms_risk.zona_waktu'))->format('Y-m-d H:i:s') }}">
                    <input type="hidden" name="keterangan" value="Aksi cepat dari panel peluang bird strike">
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-700 text-white text-[11px] font-bold cursor-pointer" data-aksi="{{ $kunci }}">{{ $aksi['label'] }}</button>
                  </form>
                @endforeach
              </div>
              <p class="text-[10px] text-slate-500">Tercatat ke Log Pengusiran pada jam sekarang; peluang grid ini dihitung ulang dengan x_pengusiran = 1.</p>
              <div>
                <label for="pesanAtc" class="text-[11px] font-bold text-slate-700">Pesan standar ke ATC/Apron</label>
                <textarea id="pesanAtc" rows="3" readonly class="mt-1 w-full rounded-lg border border-border-subtle bg-slate-50 px-2 py-1.5 text-[11px]">{{ $pesanAtc }}</textarea>
                <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('pesanAtc').value); this.textContent = 'Tersalin';" class="mt-1 px-3 py-1.5 rounded-lg border border-border-subtle text-[11px] font-bold text-slate-700 cursor-pointer">Salin pesan</button>
              </div>
            </div>
          @endunless

          <div>
            <h3 class="text-xs font-bold text-slate-900 mb-1.5">Peluang Grid {{ $selectedGrid }} 0–3 jam</h3>
            <div class="flex items-end gap-1 h-20">
              @foreach($selectedTimeline as $titikWaktu)
                <div class="flex-1 flex flex-col items-center gap-0.5" title="{{ \Carbon\Carbon::parse($titikWaktu['slot_mulai'])->format('H:i') }}: {{ $angka($titikWaktu['peluang']) }}">
                  <div class="w-full rounded-t {{ $kategoriGaya[$titikWaktu['kategori']]['bar'] }}" style="height: {{ max(3, round($titikWaktu['peluang'] * 100)) }}%"></div>
                  <span class="text-[9px] text-slate-500">{{ \Carbon\Carbon::parse($titikWaktu['slot_mulai'])->format('H:i') }}</span>
                </div>
              @endforeach
            </div>
          </div>
        @endif
      </section>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
      <!-- 4. TIMELINE 0–3 JAM PER RUNWAY -->
      <section class="xl:col-span-2 bg-card-bg rounded-xl border border-border-subtle p-4 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900 mb-3 flex items-center gap-2">
          <span class="material-symbols-outlined text-injourney-teal">timeline</span>
          Timeline 0–3 jam per runway (peluang tertinggi grid terdekat runway)
        </h2>
        <div class="logbook-table-wrapper">
          <table class="w-full text-xs" style="min-width: 640px;">
            <thead>
              <tr class="text-slate-500 text-left">
                <th class="py-1.5 pr-2">Runway</th>
                @foreach($slots as $slot)
                  <th class="py-1.5 px-1 text-center font-mono">{{ $slot->format('H:i') }}</th>
                @endforeach
              </tr>
            </thead>
            <tbody>
              @foreach($timeline as $runway => $titikRunway)
                <tr data-runway="{{ $runway }}">
                  <td class="py-1.5 pr-2 font-bold text-slate-900">RWY {{ $runway }}</td>
                  @foreach($titikRunway as $titik)
                    <td class="py-1 px-1">
                      <div class="rounded-md px-1 py-1.5 text-center {{ $kategoriGaya[$titik['kategori']]['badge'] }}">
                        <div class="font-black">{{ $angka($titik['peluang']) }}</div>
                        <div class="text-[9px] font-semibold">{{ $titik['grid'] }}</div>
                      </div>
                    </td>
                  @endforeach
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
        <p class="text-[11px] text-slate-500 mt-2">Slot ke depan: cuaca dari prakiraan per jam Open-Meteo, traffic dari rata-rata jam yang sama {{ config('whms_risk.peluang.traffic_minggu') }} minggu terakhir yang ada datanya, kawanan meluruh setengah tiap {{ config('whms_risk.peluang.waktu_paruh_kawanan_menit') }} menit.</p>
      </section>

      <!-- 5. TOP 10 GRID SLOT SEKARANG -->
      <section class="bg-card-bg rounded-xl border border-border-subtle p-4 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900 mb-3">10 grid peluang tertinggi</h2>
        <ol class="space-y-1.5" id="peringkatGrid">
          @foreach($topGrids as $index => $baris)
            <li>
              <a href="{{ route('admin.ai.peluang.index', array_filter(['grid' => $baris['grid'], 'waktu' => $waktuInput ?: null])) }}" class="flex items-center justify-between gap-2 text-xs rounded-lg px-2 py-1.5 hover:bg-slate-50 {{ $baris['grid'] === $selectedGrid ? 'bg-cyan-50' : '' }}">
                <span class="font-bold text-slate-900">{{ $index + 1 }}. Grid {{ $baris['grid'] }} <span class="text-slate-500 font-medium">RWY {{ $baris['runway'] }}</span></span>
                <span class="px-2 py-0.5 rounded font-bold {{ $kategoriGaya[$baris['kategori']]['badge'] }}">{{ $angka($baris['peluang']) }}</span>
              </a>
            </li>
          @endforeach
        </ol>
        <p class="text-[11px] text-slate-500 mt-3">Prediksi harian Gemini tetap tersedia di halaman <a href="{{ route('admin.ai.prediksi.index') }}" class="text-injourney-teal font-semibold hover:underline">Prediksi Birdstrike</a>; angka peluang di halaman ini tidak memakai Gemini.</p>
      </section>

      <!-- 6. UJI BALIK BULANAN (FR-2.8) -->
      <section class="bg-card-bg rounded-xl border border-border-subtle p-4 shadow-sm" id="ujiBalik">
        <h2 class="text-sm font-bold text-slate-900 mb-2">Uji balik {{ $backtest ? 'bulan '.$backtest['bulan'] : 'bulanan' }}</h2>
        @if($backtest)
          @php $nilai = fn ($v, string $akhiran = ''): string => $v === null ? '–' : number_format((float) $v, 2, ',', '.').$akhiran; @endphp
          <dl class="grid grid-cols-1 gap-1.5 text-xs">
            <div class="flex justify-between gap-2"><dt class="text-slate-600">Kejadian diuji</dt><dd class="font-bold text-slate-900">{{ $backtest['kejadian_diuji'] }} dari {{ $backtest['jumlah_kejadian'] }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-600">Kejadian di 10% grid teratas</dt><dd class="font-bold text-slate-900" data-metrik="top10">{{ $nilai($backtest['persen_top10'], '%') }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-600">Median jeda alarm → kejadian</dt><dd class="font-bold text-slate-900">{{ $nilai($backtest['median_jeda_menit'], ' menit') }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-600">Alarm palsu per jam</dt><dd class="font-bold text-slate-900">{{ $nilai($backtest['alarm_palsu_per_jam']) }}</dd></div>
          </dl>
          @if($backtest['jumlah_kejadian'] < 10)
            <p class="text-[11px] text-amber-700 mt-2">Kejadian masih sedikit; metrik belum bisa dipakai untuk menyetel β atau ambang.</p>
          @endif
        @else
          <p class="text-xs text-slate-600">Belum dijalankan. Otomatis tiap tanggal 1, atau jalankan <code class="text-[11px] bg-slate-100 px-1 rounded">php artisan birdstrike:uji-balik</code>.</p>
        @endif
      </section>

      <!-- 7. NARASI RINGKAS (FR-2.7) -->
      @unless($isSimulation)
        <section class="bg-card-bg rounded-xl border border-border-subtle p-4 shadow-sm" id="narasiPeluang" data-url="{{ route('admin.ai.peluang.narasi') }}">
          <h2 class="text-sm font-bold text-slate-900 mb-2 flex items-center gap-1.5">
            <span class="material-symbols-outlined text-injourney-teal text-base">auto_awesome</span>
            Narasi ringkas
          </h2>
          <p class="text-xs text-slate-700 leading-relaxed" data-narasi-teks>Menyusun narasi…</p>
          <p class="text-[11px] text-slate-500 mt-2 hidden" data-narasi-sumber></p>
        </section>
        <script>
          (() => {
            const root = document.getElementById('narasiPeluang');
            if (!root) { return; }
            const teks = root.querySelector('[data-narasi-teks]');
            const sumber = root.querySelector('[data-narasi-sumber]');
            fetch(root.dataset.url, { headers: { Accept: 'application/json' } })
              .then((res) => { if (!res.ok) { throw new Error(); } return res.json(); })
              .then((data) => {
                teks.textContent = data.teks;
                sumber.textContent = data.sumber === 'gemini'
                  ? 'Dirangkum Gemini dari angka rumus; peluang tidak dihitung oleh AI.'
                  : 'Ringkasan otomatis dari angka rumus (Gemini tidak tersedia).';
                sumber.classList.remove('hidden');
              })
              .catch(() => { teks.textContent = 'Narasi tidak dapat dimuat saat ini.'; });
          })();
        </script>
      @endunless
    </div>
  </main>
</body>
</html>
