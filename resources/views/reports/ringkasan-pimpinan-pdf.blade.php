@php
  $angka = fn ($nilai, int $desimal = 0): string => number_format((float) $nilai, $desimal, ',', '.');
  $burung = $ringkasan['burung'];
  $kejadian = $ringkasan['kejadian'];
  $warnaKelas = ['rendah' => '#10B981', 'sedang' => '#EAB308', 'tinggi' => '#F97316', 'sangat_tinggi' => '#EF4444'];
  $labelKelas = \App\Services\Risk\GridRiskService::CLASS_LABELS;
  $warnaStatus = ['ditangani' => '#047857', 'muncul_lagi' => '#B91C1C', 'belum' => '#475569'];
  $fase = ['take_off' => 'Take-off', 'landing' => 'Landing', 'approach' => 'Approach', 'climb' => 'Climb', 'taxi' => 'Taxi'];
  $trenMaks = max(1, ...array_column($burung['tren'], 'burung') ?: [1]);
  $jenisMaks = max(1, $burung['top_jenis'][0]['jumlah'] ?? 1);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Ringkasan Pengendalian Satwa Liar — {{ $ringkasan['periode'] }}</title>
  <style>
    @page { margin: 34pt 39.7pt 52pt 39.7pt; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 8pt; color: #1e293b; line-height: 1.4; }
    table { width: 100%; border-collapse: collapse; }
    h2 { font-size: 10pt; color: #003e56; margin: 14pt 0 5pt 0; padding-bottom: 3pt; border-bottom: 1pt solid #00A9C1; page-break-after: avoid; }
    .judul { font-size: 14pt; font-weight: bold; color: #003e56; line-height: 1.2; }
    .kecil { font-size: 7pt; color: #64748b; }
    .kpi td { width: 20%; border: 0.75pt solid #cbd5e1; padding: 6pt; vertical-align: top; }
    .kpi .nilai { font-size: 14pt; font-weight: bold; color: #003e56; }
    .sorotan { margin-top: 8pt; padding: 6pt 8pt; background: #ecfeff; border-left: 3pt solid #00A9C1; }
    .sorotan div { margin: 1.5pt 0; }
    .data th { background: #f1f5f9; color: #334155; font-size: 7pt; text-align: left; padding: 3.5pt 5pt; border-bottom: 0.75pt solid #94a3b8; }
    .data td { padding: 3pt 5pt; border-bottom: 0.5pt solid #e2e8f0; vertical-align: middle; }
    .data tr { page-break-inside: avoid; }
    .data .kanan { text-align: right; }
    .batang { height: 6pt; background: #00A9C1; }
    .label { color: #ffffff; font-size: 6.5pt; font-weight: bold; padding: 1pt 4pt; }
    .kosong { color: #64748b; padding: 4pt 0; }
  </style>
</head>
<body>
  <table>
    <tr>
      <td style="vertical-align: middle;">
        <div class="judul">Ringkasan Pengendalian Satwa Liar</div>
        <div style="margin-top: 3pt;">Bandar Udara Internasional Juanda (SUB/WARR)</div>
        <div>Periode: <strong>{{ $ringkasan['periode'] }}</strong></div>
      </td>
      @if($ringkasan['logo'])
        <td style="width: 120pt; text-align: right; vertical-align: middle;"><img src="{{ $ringkasan['logo'] }}" style="width: 110pt;" alt="InJourney Airports"></td>
      @endif
    </tr>
  </table>

  <table class="kpi" style="margin-top: 10pt;">
    <tr>
      <td><div class="kecil">Laporan inspeksi</div><div class="nilai">{{ $angka($burung['observasi']) }}</div></td>
      <td><div class="kecil">Burung tercatat (ekor)</div><div class="nilai">{{ $angka($burung['burung']) }}</div><div class="kecil">{{ $angka($burung['jenis']) }} jenis</div></td>
      <td><div class="kecil">Kejadian tercatat</div><div class="nilai">{{ $angka($kejadian['total']) }}</div><div class="kecil">{{ $kejadian['strike'] }} bird strike, {{ $kejadian['near_miss'] }} near-miss</div></td>
      <td><div class="kecil">Grid berisiko tinggi</div><div class="nilai">{{ $ringkasan['kelas_grid']['tinggi'] + $ringkasan['kelas_grid']['sangat_tinggi'] }}</div><div class="kecil">{{ $ringkasan['kelas_grid']['sangat_tinggi'] }} di antaranya Sangat Tinggi</div></td>
      <td><div class="kecil">Mitigasi dilakukan</div><div class="nilai">{{ $angka($ringkasan['mitigasi']) }}</div></td>
    </tr>
  </table>

  @if($ringkasan['sorotan'] !== [])
    <div class="sorotan">
      @foreach($ringkasan['sorotan'] as $kalimat)
        <div>&bull; {{ $kalimat }}</div>
      @endforeach
    </div>
  @endif

  <h2>Burung tercatat per {{ $burung['satuan_tren'] }}</h2>
  <table class="data">
    <thead><tr><th style="width: 16%;">{{ ucfirst($burung['satuan_tren']) }}</th><th class="kanan" style="width: 14%;">Laporan</th><th class="kanan" style="width: 16%;">Burung (ekor)</th><th></th></tr></thead>
    <tbody>
      @foreach($burung['tren'] as $baris)
        <tr>
          <td>{{ $baris['label'] }}</td>
          <td class="kanan">{{ $angka($baris['observasi']) }}</td>
          <td class="kanan">{{ $angka($baris['burung']) }}</td>
          <td>@if($baris['burung'] > 0)<div class="batang" style="width: {{ max(1, round($baris['burung'] / $trenMaks * 100)) }}%;"></div>@endif</td>
        </tr>
      @endforeach
    </tbody>
  </table>

  <h2>10 jenis burung terbanyak</h2>
  @if($burung['top_jenis'] === [])
    <div class="kosong">Tidak ada burung tercatat pada periode ini.</div>
  @else
    <table class="data">
      <thead><tr><th style="width: 34%;">Jenis</th><th class="kanan" style="width: 13%;">Ekor</th><th class="kanan" style="width: 13%;">Bagian</th><th></th></tr></thead>
      <tbody>
        @foreach($burung['top_jenis'] as $jenis)
          <tr>
            <td>{{ $jenis['nama'] }}</td>
            <td class="kanan">{{ $angka($jenis['jumlah']) }}</td>
            <td class="kanan">{{ $angka($jenis['persen'], 1) }}%</td>
            <td><div class="batang" style="width: {{ max(1, round($jenis['jumlah'] / $jenisMaks * 100)) }}%;"></div></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @endif

  <h2>10 grid dengan risiko tertinggi</h2>
  @if($ringkasan['hotspot'] === [])
    <div class="kosong">Tidak ada grid dengan temuan burung pada periode ini.</div>
  @else
    <table class="data">
      <thead><tr><th>Grid</th><th class="kanan">Burung (ekor)</th><th class="kanan">Pengamatan</th><th class="kanan">Skor</th><th>Kelas risiko</th><th>Dekat attractor</th><th>Penanganan</th></tr></thead>
      <tbody>
        @foreach($ringkasan['hotspot'] as $grid)
          <tr>
            <td><strong>{{ $grid['grid'] }}</strong></td>
            <td class="kanan">{{ $angka($grid['total_ekor']) }}</td>
            <td class="kanan">{{ $angka($grid['pengamatan']) }}</td>
            <td class="kanan">{{ $angka($grid['skor'], 1) }}</td>
            <td><span class="label" style="background: {{ $warnaKelas[$grid['kelas']] }};@if($grid['kelas'] === 'sedang') color: #422006;@endif">{{ $grid['kelas_label'] }}</span></td>
            <td>{{ $grid['dekat_attractor'] ? 'Ya' : 'Tidak' }}</td>
            <td style="color: {{ $warnaStatus[$grid['status']] }}; font-weight: bold;">{{ $grid['status_label'] }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
    <div class="kecil" style="margin-top: 3pt;">
      Skor = rata-rata ekor burung per pengamatan &times; bobot spesies &times; bobot jarak ke runway &times; bobot attractor.
      Jumlah grid per kelas:
      @foreach($ringkasan['kelas_grid'] as $kelas => $jumlah){{ $labelKelas[$kelas] }} {{ $jumlah }}{{ $loop->last ? '.' : ', ' }}@endforeach
      Status penanganan adalah kondisi saat dokumen dicetak.
    </div>
  @endif

  <h2>Kejadian bird strike dan near-miss</h2>
  @if($kejadian['total'] === 0)
    <div class="kosong">Tidak ada kejadian tercatat pada periode ini.</div>
  @else
    <table class="data">
      <thead><tr><th>Tanggal</th><th>Kejadian</th><th>Runway / grid</th><th>Fase</th><th>Pesawat</th><th>Satwa</th><th>Kerusakan</th></tr></thead>
      <tbody>
        @foreach($kejadian['terbaru'] as $baris)
          <tr>
            <td>{{ $baris->tanggal_kejadian->locale('id')->translatedFormat('d M Y') }}</td>
            <td>{{ \App\Models\HistoriBirdstrike::JENIS_KEJADIAN[$baris->jenis_kejadian] ?? $baris->jenis_kejadian }}</td>
            <td>{{ implode(' / ', array_filter([$baris->kode_runway, $baris->grid])) ?: '-' }}</td>
            <td>{{ $fase[$baris->fase_penerbangan] ?? '-' }}</td>
            <td>{{ $baris->jenis_pesawat ?: '-' }}</td>
            <td>{{ $baris->spesies_satwa ?: 'Tidak diketahui' }}</td>
            <td>{{ ucfirst((string) $baris->tingkat_kerusakan) ?: '-' }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
    @if($kejadian['total'] > $kejadian['terbaru']->count())
      <div class="kecil" style="margin-top: 3pt;">Ditampilkan {{ $kejadian['terbaru']->count() }} kejadian terbaru dari {{ $angka($kejadian['total']) }}.</div>
    @endif
  @endif

  <h2>Attractor aktif pada akhir periode</h2>
  @if($ringkasan['attractor'] === [])
    <div class="kosong">Tidak ada attractor aktif yang tercatat.</div>
  @else
    <table class="data">
      <thead><tr><th style="width: 26%;">Nama</th><th style="width: 20%;">Jenis</th><th style="width: 22%;">Grid</th><th>Keterangan</th></tr></thead>
      <tbody>
        @foreach($ringkasan['attractor'] as $attractor)
          <tr>
            <td>{{ $attractor['nama'] }}</td>
            <td>{{ $attractor['jenis'] }}</td>
            <td>{{ $attractor['grid'] }}</td>
            <td>{{ $attractor['keterangan'] ?: '-' }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @endif
</body>
</html>
