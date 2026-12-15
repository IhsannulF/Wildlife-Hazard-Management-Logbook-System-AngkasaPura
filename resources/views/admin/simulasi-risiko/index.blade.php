<!DOCTYPE html>
<html lang="id" class="h-full bg-canvas-light text-on-surface">
<head>
  <meta charset="utf-8"/>
  <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Simulasi What-If - InJourney Airports</title>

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
            "alert-amber": "#F59E0B",
            "secondary": "#565e74",
            "injourney-teal": "#00A3B4",
            "injourney-dark-teal": "#0891B2",
            "slate-navy": "#0F172A",
            "border-subtle": "#E2E8F0",
            "canvas-light": "#F8FAFC",
            "on-surface": "#0b1c30",
            "card-bg": "#FFFFFF",
          },
          fontFamily: {
            sans: ["DM Sans", "sans-serif"],
          }
        }
      }
    }
  </script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
  <style>
    .material-symbols-outlined {
      font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
      display: inline-block;
      vertical-align: middle;
      line-height: 1;
    }
    ::-webkit-scrollbar { width: 6px; height: 6px; }
    ::-webkit-scrollbar-track { background: #F8FAFC; }
    ::-webkit-scrollbar-thumb { background: #CBD5E1; border-radius: 9999px; }
  </style>
</head>
<body class="min-h-full bg-canvas-light text-on-surface font-sans antialiased flex flex-col">

  @include('partials.navbar', ['activePage' => 'simulasi-risiko'])

  @include('partials.page-header', [
    'title' => 'Simulasi What-If Risiko Satwa',
    'subtitle' => 'Proyeksi skor matriks WHMP 5×5 bila ukuran tubuh, ukuran kawanan, atau jadwal potong rumput berubah. Tidak ada data yang disimpan.',
    'icon' => 'tune',
  ])

  @use('App\Services\Risk\WhatIfSimulationService')
  @use('App\Services\Risk\WhmpRiskMatrixService')
  @use('App\Support\RiskLevel')
  @php
    $warnaKelas = [
      'low' => ['sel' => 'bg-emerald-100 text-emerald-900', 'hex' => '#10b981'],
      'low_to_moderate' => ['sel' => 'bg-lime-100 text-lime-900', 'hex' => '#84cc16'],
      'moderate' => ['sel' => 'bg-amber-100 text-amber-900', 'hex' => '#f59e0b'],
      'moderate_to_high' => ['sel' => 'bg-orange-200 text-orange-900', 'hex' => '#f97316'],
      'high' => ['sel' => 'bg-rose-200 text-rose-900', 'hex' => '#e11d48'],
    ];
    $mingguPerTingkat = (int) config('whms_risk.simulasi.minggu_per_tingkat_kemungkinan');
    $maksMinggu = WhatIfSimulationService::maxDelayWeeks();
  @endphp

  <main class="flex-1 max-w-[1680px] w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 flex flex-col gap-5">
    @if($errors->any())
      <div role="alert" class="bg-rose-50 text-rose-800 border border-rose-200 rounded-xl p-3.5 text-xs font-medium">
        <ul class="list-disc list-inside">
          @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">

      <!-- Parameter skenario -->
      <section class="xl:col-span-4 bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-4 sm:p-5">
        <h2 class="text-sm sm:text-base font-bold text-slate-800">Parameter Skenario</h2>
        <p class="text-[11px] text-slate-500 mb-4">Biarkan "Sesuai WHMP" untuk memakai nilai resmi satwa.</p>

        <form method="GET" action="{{ route('admin.simulasi-risiko') }}" class="space-y-4">
          <div>
            <label for="satwa" class="block text-xs font-bold text-slate-700 mb-1">Jenis satwa</label>
            <select id="satwa" name="satwa" class="w-full text-xs rounded-lg border-slate-200 bg-slate-50">
              @foreach($speciesNames as $nama)
                <option value="{{ $nama }}" @selected($input['satwa'] === $nama)>{{ $nama }}</option>
              @endforeach
            </select>
          </div>

          <div>
            <label for="massa" class="block text-xs font-bold text-slate-700 mb-1">Ukuran tubuh (nilai massa, Tabel 2.7)</label>
            <select id="massa" name="massa" class="w-full text-xs rounded-lg border-slate-200 bg-slate-50">
              <option value="">Sesuai WHMP</option>
              @foreach(WhatIfSimulationService::MASS_OPTIONS as $nilai => $label)
                <option value="{{ $nilai }}" @selected($input['massa'] === $nilai)>{{ $label }}</option>
              @endforeach
            </select>
          </div>

          <div>
            <label for="kawanan" class="block text-xs font-bold text-slate-700 mb-1">Ukuran kawanan (Tabel 2.8)</label>
            <select id="kawanan" name="kawanan" class="w-full text-xs rounded-lg border-slate-200 bg-slate-50">
              <option value="">Sesuai WHMP</option>
              @foreach(WhatIfSimulationService::FLOCK_OPTIONS as $nilai => $label)
                <option value="{{ $nilai }}" @selected($input['kawanan'] === $nilai)>{{ $label }}</option>
              @endforeach
            </select>
          </div>

          <div>
            <label for="tunda_minggu" class="flex items-center justify-between text-xs font-bold text-slate-700 mb-1">
              <span>Penundaan potong rumput perimeter</span>
              <output id="tundaLabel" for="tunda_minggu" class="font-extrabold text-[#007fa3]">{{ $input['tunda_minggu'] }} minggu</output>
            </label>
            <input type="range" id="tunda_minggu" name="tunda_minggu" min="0" max="{{ $maksMinggu }}" step="1" value="{{ $input['tunda_minggu'] }}"
                   oninput="document.getElementById('tundaLabel').value = this.value + ' minggu'"
                   class="w-full accent-[#00A9C1]">
            <div class="flex justify-between text-[10px] text-slate-400"><span>Tepat jadwal</span><span>{{ $maksMinggu }} minggu</span></div>
          </div>

          <div class="flex items-center gap-2 pt-1">
            <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold rounded-lg bg-[#00A9C1] hover:bg-[#007fa3] text-white shadow-xs cursor-pointer">
              <span class="material-symbols-outlined text-base">calculate</span>
              Hitung Simulasi
            </button>
            <a href="{{ route('admin.simulasi-risiko', ['satwa' => $input['satwa']]) }}" class="text-xs font-semibold text-slate-500 hover:underline">Reset skenario</a>
          </div>
        </form>

        <div class="mt-5 text-[11px] text-amber-900 bg-amber-50 border border-amber-200 rounded-lg p-3 space-y-1">
          <p class="font-bold">Asumsi simulasi</p>
          <p>Skor dan kelas memakai matriks WHMP Juanda 2025 (Tabel 2.5–2.11). Dampak skenario = nilai massa × nilai kawanan (Tabel 2.6).</p>
          <p>Pengaruh penundaan potong rumput adalah <strong>asumsi tim, bukan nilai WHMP</strong>: tiap {{ $mingguPerTingkat }} minggu menaikkan kemungkinan satu tingkat, maksimal 5. Nilainya diatur di <code>config/whms_risk.php</code> dan perlu disetujui Safety Manager.</p>
        </div>
      </section>

      <!-- Hasil -->
      <section class="xl:col-span-8 flex flex-col gap-5">
        @if($hasil === null)
          <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-8 text-center text-xs text-slate-500">
            Katalog jenis satwa masih kosong. Tambahkan satwa di menu Katalog Satwa terlebih dahulu.
          </div>
        @else
          @php
            $dasar = $hasil['dasar'];
            $skenario = $hasil['skenario'];
            $selisih = $skenario['skor'] - $dasar['skor'];
          @endphp

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach([
              ['judul' => 'Kondisi sekarang', 'ikon' => 'today', 'data' => $dasar, 'keterangan' => 'Kemungkinan ' . $dasar['kemungkinan'] . ' × dampak ' . $dasar['dampak'] . ' · ' . WhmpRiskMatrixService::SOURCE_LABELS[$dasar['sumber']]],
              ['judul' => 'Skenario What-If', 'ikon' => 'science', 'data' => $skenario, 'keterangan' => 'Kemungkinan ' . $skenario['kemungkinan'] . ' × dampak ' . $skenario['dampak']],
            ] as $kartu)
              <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-4">
                <div class="flex items-center justify-between">
                  <p class="text-[11px] uppercase tracking-wider font-bold text-slate-500">{{ $kartu['judul'] }}</p>
                  <span class="material-symbols-outlined text-lg text-slate-400">{{ $kartu['ikon'] }}</span>
                </div>
                <div class="mt-1 flex items-baseline gap-2">
                  <span class="text-3xl font-extrabold text-slate-900" data-testid="skor-{{ $loop->first ? 'dasar' : 'skenario' }}">{{ $kartu['data']['skor'] }}</span>
                  <span class="text-xs text-slate-500">/ 25</span>
                  <span class="ml-auto px-2 py-0.5 rounded-full text-[11px] {{ RiskLevel::badgeClass($kartu['data']['kelas']) }}">{{ RiskLevel::label($kartu['data']['kelas']) }}</span>
                </div>
                <p class="text-[11px] text-slate-500 mt-1">{{ $kartu['keterangan'] }}</p>
              </div>
            @endforeach
          </div>

          <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-4 text-xs text-slate-700 space-y-1">
            <p class="font-bold text-slate-900">
              @if($selisih > 0)
                Skor naik {{ $selisih }} poin, dari {{ RiskLevel::label($dasar['kelas']) }} menjadi {{ RiskLevel::label($skenario['kelas']) }}.
              @elseif($selisih < 0)
                Skor turun {{ abs($selisih) }} poin, dari {{ RiskLevel::label($dasar['kelas']) }} menjadi {{ RiskLevel::label($skenario['kelas']) }}.
              @else
                Skor tidak berubah ({{ RiskLevel::label($skenario['kelas']) }}).
              @endif
            </p>
            @if($skenario['dampak_dari_skenario'])
              <p>Dampak dihitung dari massa {{ $skenario['massa'] }} × kawanan {{ $skenario['kawanan'] }} = {{ $skenario['massa'] * $skenario['kawanan'] }}, menjadi dampak {{ $skenario['dampak'] }}. Nilai yang tidak dipilih memakai nilai satwa di WHMP, atau nilai bawaan bila satwa tidak punya nilai massa dan kawanan.</p>
            @endif
            @if($skenario['tunda_minggu'] > 0)
              @if($dasar['kemungkinan'] === 5)
                <p>Kemungkinan sudah di tingkat maksimal (5), jadi penundaan potong rumput tidak menaikkan skor lagi.</p>
              @elseif($skenario['kenaikan_kemungkinan'] === 0)
                <p>Penundaan {{ $skenario['tunda_minggu'] }} minggu belum menaikkan kemungkinan (naik satu tingkat tiap {{ $mingguPerTingkat }} minggu).</p>
              @else
                <p>Penundaan {{ $skenario['tunda_minggu'] }} minggu menaikkan kemungkinan {{ $skenario['kenaikan_kemungkinan'] }} tingkat{{ $skenario['kemungkinan'] === 5 ? ', sampai batas maksimal 5' : '' }}.</p>
              @endif
            @endif
          </div>

          <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <!-- Matriks 5x5 -->
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-4">
              <h3 class="text-sm font-bold text-slate-800">Posisi di Matriks WHMP</h3>
              <p class="text-[11px] text-slate-500 mb-3">Garis putus-putus = sekarang, cincin tebal = skenario.</p>
              <div class="flex gap-2">
                <div class="flex items-center"><span class="text-[10px] font-bold text-slate-500 [writing-mode:vertical-rl] rotate-180">Kemungkinan</span></div>
                <div class="flex-1">
                  <div class="grid grid-cols-[1.5rem_repeat(5,minmax(0,1fr))] gap-1">
                    @foreach([5, 4, 3, 2, 1] as $kemungkinan)
                      <div class="flex items-center justify-center text-[11px] font-bold text-slate-500">{{ $kemungkinan }}</div>
                      @foreach([1, 2, 3, 4, 5] as $dampak)
                        @php
                          $skorSel = WhmpRiskMatrixService::score($kemungkinan, $dampak);
                          $kelasSel = WhmpRiskMatrixService::classify($skorSel);
                          $isDasar = $dasar['kemungkinan'] === $kemungkinan && $dasar['dampak'] === $dampak;
                          $isSkenario = $skenario['kemungkinan'] === $kemungkinan && $skenario['dampak'] === $dampak;
                        @endphp
                        <div class="h-11 rounded-md flex items-center justify-center text-xs font-bold {{ $warnaKelas[$kelasSel]['sel'] }} {{ $isSkenario ? 'ring-[3px] ring-slate-900 ring-offset-1' : '' }} {{ $isDasar ? 'outline-2 outline-dashed outline-slate-600 -outline-offset-4' : '' }}"
                             title="Kemungkinan {{ $kemungkinan }}, dampak {{ $dampak }}: skor {{ $skorSel }} ({{ RiskLevel::label($kelasSel) }}){{ $isDasar ? ' · sekarang' : '' }}{{ $isSkenario ? ' · skenario' : '' }}">
                          {{ $skorSel }}
                        </div>
                      @endforeach
                    @endforeach
                    <div></div>
                    @foreach([1, 2, 3, 4, 5] as $dampak)
                      <div class="text-center text-[11px] font-bold text-slate-500">{{ $dampak }}</div>
                    @endforeach
                  </div>
                  <p class="text-center text-[10px] font-bold text-slate-500 mt-1">Dampak</p>
                </div>
              </div>
              <ul class="flex flex-wrap gap-x-3 gap-y-1 mt-3 text-[10px] text-slate-600">
                @foreach($warnaKelas as $kelas => $warna)
                  <li class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm {{ $warna['sel'] }}"></span>{{ RiskLevel::label($kelas) }}</li>
                @endforeach
              </ul>
            </div>

            <!-- Proyeksi per minggu -->
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-4 flex flex-col">
              <h3 class="text-sm font-bold text-slate-800">Proyeksi Skor per Minggu Penundaan</h3>
              <p class="text-[11px] text-slate-500 mb-3">Dengan ukuran tubuh dan kawanan skenario ini. Batang bergaris tebal = minggu yang dipilih.</p>
              <div class="relative w-full h-56">
                <canvas id="proyeksiChart" role="img" aria-label="Proyeksi skor risiko per minggu penundaan potong rumput"></canvas>
              </div>
              <details class="mt-2 text-[11px]">
                <summary class="cursor-pointer font-semibold text-[#007fa3]">Lihat tabel proyeksi</summary>
                <table class="w-full mt-1.5 text-left border-collapse">
                  <thead>
                    <tr class="text-slate-500 border-b border-slate-200">
                      <th class="py-1 font-semibold">Tunda</th>
                      <th class="py-1 font-semibold">Kemungkinan</th>
                      <th class="py-1 font-semibold">Skor</th>
                      <th class="py-1 font-semibold">Kelas</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach($hasil['proyeksi'] as $titik)
                      <tr class="border-b border-slate-100 {{ $titik['minggu'] === $skenario['tunda_minggu'] ? 'font-bold bg-cyan-50/60' : '' }}">
                        <td class="py-1">{{ $titik['minggu'] }} minggu</td>
                        <td class="py-1">{{ $titik['kemungkinan'] }}</td>
                        <td class="py-1">{{ $titik['skor'] }}</td>
                        <td class="py-1">{{ RiskLevel::label($titik['kelas']) }}</td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </details>
            </div>
          </div>
        @endif
      </section>
    </div>
  </main>

  @if($hasil !== null)
    @php
      $dataGrafik = [
        'proyeksi' => $hasil['proyeksi'],
        'dipilih' => $hasil['skenario']['tunda_minggu'],
        'warna' => array_map(fn (array $warna): string => $warna['hex'], $warnaKelas),
        'label' => collect($warnaKelas)->keys()->mapWithKeys(fn (string $kelas): array => [$kelas => RiskLevel::label($kelas)])->all(),
      ];
    @endphp
    <script type="application/json" id="proyeksiData">@json($dataGrafik)</script>
    <script>
      document.addEventListener('DOMContentLoaded', function () {
        const el = document.getElementById('proyeksiChart');
        if (!el || typeof Chart === 'undefined') {
          return;
        }

        const data = JSON.parse(document.getElementById('proyeksiData').textContent);
        Chart.defaults.font.family = 'DM Sans, Inter, system-ui, sans-serif';
        Chart.defaults.font.size = 11;
        Chart.defaults.color = '#475569';

        new Chart(el, {
          type: 'bar',
          data: {
            labels: data.proyeksi.map((titik) => `${titik.minggu} mg`),
            datasets: [{
              data: data.proyeksi.map((titik) => titik.skor),
              backgroundColor: data.proyeksi.map((titik) => data.warna[titik.kelas]),
              borderColor: data.proyeksi.map((titik) => titik.minggu === data.dipilih ? '#0F172A' : '#FFFFFF'),
              borderWidth: data.proyeksi.map((titik) => titik.minggu === data.dipilih ? 2 : 0),
              borderRadius: 4,
              borderSkipped: 'start',
              maxBarThickness: 26,
            }],
          },
          options: {
            maintainAspectRatio: false,
            plugins: {
              legend: { display: false },
              tooltip: {
                backgroundColor: '#0F172A',
                padding: 8,
                cornerRadius: 8,
                displayColors: false,
                callbacks: {
                  title: (items) => `Tunda ${data.proyeksi[items[0].dataIndex].minggu} minggu`,
                  label: (ctx) => {
                    const titik = data.proyeksi[ctx.dataIndex];
                    return [`Skor ${titik.skor} / 25 · ${data.label[titik.kelas]}`, `Kemungkinan ${titik.kemungkinan}`];
                  },
                },
              },
            },
            scales: {
              x: { grid: { display: false }, border: { display: false }, title: { display: true, text: 'Penundaan potong rumput', font: { size: 10 } } },
              y: { min: 0, max: 25, grid: { color: 'rgba(226, 232, 240, 0.7)' }, border: { display: false }, ticks: { stepSize: 5 }, title: { display: true, text: 'Skor WHMP', font: { size: 10 } } },
            },
          },
        });
      });
    </script>
  @endif
</body>
</html>
