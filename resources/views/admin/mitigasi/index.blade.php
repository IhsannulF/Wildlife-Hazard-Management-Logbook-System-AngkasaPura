<!DOCTYPE html>
<html lang="id" class="h-full bg-canvas-light text-on-surface">
<head>
  <meta charset="utf-8"/>
  <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Mitigasi - InJourney Airports</title>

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
<body class="min-h-full bg-canvas-light text-on-surface font-sans antialiased flex flex-col">

  @include('partials.navbar', ['activePage' => 'mitigasi'])

  @include('partials.page-header', [
    'title' => 'Mitigasi',
    'subtitle' => 'Catatan mitigasi habitat dan lingkungan per grid atau titik pengamatan, beserta efektivitasnya.',
    'icon' => 'eco',
    'actions' => '
      <button type="button" id="btnTambahMitigasi" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold rounded-lg bg-[#00A9C1] hover:bg-[#007fa3] text-white shadow-xs shrink-0 whitespace-nowrap cursor-pointer">
        <span class="material-symbols-outlined text-base">add_circle</span>
        <span>Catat Mitigasi</span>
      </button>
    ',
  ])

  <main class="flex-1 max-w-[1680px] w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 flex flex-col gap-5">
    @if(session('success'))
      <div role="status" class="bg-emerald-50 text-emerald-800 border border-emerald-200 rounded-xl p-3.5 text-xs font-medium">{{ session('success') }}</div>
    @endif

    @if($errors->any())
      <div role="alert" class="bg-rose-50 text-rose-800 border border-rose-200 rounded-xl p-3.5 text-xs font-medium">
        <ul class="list-disc list-inside">
          @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <section class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
      <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-col xl:flex-row xl:items-center justify-between gap-4">
        <div>
          <h2 class="text-sm sm:text-base font-bold text-slate-800">Riwayat Mitigasi</h2>
          <p class="text-[11px] text-slate-500">Efektivitas membandingkan ekor burung {{ \App\Services\Risk\MitigationService::WINDOW_DAYS }} hari sebelum dan sesudah pelaksanaan.</p>
        </div>
        <form method="GET" action="{{ route('admin.mitigasi.index') }}" class="flex flex-wrap items-center gap-2">
          <input type="date" name="dari" value="{{ $filters['dari'] ?? '' }}" aria-label="Dari tanggal" class="px-2.5 py-1.5 text-xs rounded-lg border border-slate-200 bg-slate-50">
          <span class="text-xs text-slate-400">s.d.</span>
          <input type="date" name="sampai" value="{{ $filters['sampai'] ?? '' }}" aria-label="Sampai tanggal" class="px-2.5 py-1.5 text-xs rounded-lg border border-slate-200 bg-slate-50">
          <select name="jenis" aria-label="Filter jenis" class="px-2.5 py-1.5 text-xs rounded-lg border border-slate-200 bg-slate-50">
            <option value="">Semua Jenis</option>
            @foreach(\App\Models\Mitigasi::JENIS as $value => $label)
              <option value="{{ $value }}" @selected(($filters['jenis'] ?? '') === $value)>{{ $label }}</option>
            @endforeach
          </select>
          <input type="text" name="grid" value="{{ $filters['grid'] ?? '' }}" placeholder="Grid, mis. K-10" aria-label="Filter grid" class="w-32 px-2.5 py-1.5 text-xs rounded-lg border border-slate-200 bg-slate-50 uppercase">
          <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold cursor-pointer">Filter</button>
          @if(request()->anyFilled(['dari', 'sampai', 'jenis', 'grid']))
            <a href="{{ route('admin.mitigasi.index') }}" class="text-xs font-semibold text-slate-500 hover:underline">Reset</a>
          @endif
        </form>
      </div>

      <div class="logbook-table-wrapper">
        <table class="w-full text-left border-collapse text-xs">
          <thead>
            <tr class="bg-slate-50 text-slate-500 text-[11px] uppercase font-bold tracking-wider border-b border-slate-200">
              <th class="py-3 px-4">Tanggal</th>
              <th class="py-3 px-4">Lokasi</th>
              <th class="py-3 px-4">Jenis &amp; Hasil</th>
              <th class="py-3 px-4">Pelaksana</th>
              <th class="py-3 px-4">Efektivitas</th>
              <th class="py-3 px-4">Lampiran</th>
              <th class="py-3 px-4 text-center">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            @forelse($mitigationList as $item)
              <tr class="hover:bg-slate-50/70 align-top">
                <td class="py-3 px-4 font-bold text-slate-800 whitespace-nowrap">{{ $item->tanggal->translatedFormat('d M Y') }}</td>
                <td class="py-3 px-4 text-slate-700">{{ $item->lokasi() }}</td>
                <td class="py-3 px-4">
                  <div class="font-semibold text-slate-800">{{ \App\Models\Mitigasi::JENIS[$item->jenis] }}</div>
                  <div class="text-[11px] text-slate-500">{{ \App\Models\Mitigasi::HASIL[$item->hasil] }}</div>
                  @if($item->keterangan)
                    <div class="text-[11px] text-slate-500 max-w-xs">{{ $item->keterangan }}</div>
                  @endif
                </td>
                <td class="py-3 px-4">
                  <div class="text-slate-800">{{ $item->petugas }}</div>
                  <div class="text-[10px] text-slate-400">Dicatat {{ $item->pencatat?->namalengkap ?: ($item->pencatat?->username ?? '–') }}</div>
                </td>
                <td class="py-3 px-4 text-slate-700 max-w-xs">{{ \App\Services\Risk\MitigationService::describe($effectiveness[$item->id]) }}</td>
                <td class="py-3 px-4 whitespace-nowrap">
                  @foreach(['sebelum' => $item->foto_sebelum, 'sesudah' => $item->foto_sesudah] as $sisi => $foto)
                    @if($foto)
                      <a href="{{ route('admin.mitigasi.foto', [$item, $sisi]) }}" target="_blank" rel="noopener" class="block text-[#007fa3] hover:underline">Foto {{ $sisi }}</a>
                    @endif
                  @endforeach
                  @if($item->laporan)
                    <a href="{{ route('admin.laporan.cetak', $item->laporan_id) }}" target="_blank" rel="noopener" class="block text-[#007fa3] hover:underline">{{ $item->laporan->no_laporan }}</a>
                  @endif
                </td>
                <td class="py-3 px-4">
                  <div class="flex items-center justify-center gap-1">
                    <button type="button" class="js-edit-mitigasi p-1.5 rounded-lg text-slate-500 hover:text-[#007fa3] hover:bg-cyan-50 cursor-pointer" aria-label="Ubah mitigasi {{ $item->lokasi() }}"
                            data-action="{{ route('admin.mitigasi.update', $item) }}"
                            data-values="{{ json_encode([
                              'tanggal' => $item->tanggal->toDateString(),
                              'titik_pengamatan_id' => $item->titik_pengamatan_id,
                              'grid' => $item->titik_pengamatan_id ? '' : ($item->cakupan_grid[0] ?? ''),
                              'jenis' => $item->jenis,
                              'petugas' => $item->petugas,
                              'hasil' => $item->hasil,
                              'keterangan' => $item->keterangan,
                              'no_laporan' => $item->laporan?->no_laporan,
                            ]) }}">
                      <span class="material-symbols-outlined text-base">edit</span>
                    </button>
                    <form method="POST" action="{{ route('admin.mitigasi.destroy', $item) }}" onsubmit="return confirm('Hapus catatan mitigasi ini beserta fotonya?')">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="p-1.5 rounded-lg text-slate-500 hover:text-rose-700 hover:bg-rose-50 cursor-pointer" aria-label="Hapus mitigasi {{ $item->lokasi() }}">
                        <span class="material-symbols-outlined text-base">delete</span>
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="7" class="py-10 px-4 text-center text-slate-500">Belum ada mitigasi yang sesuai.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      @if($mitigationList->hasPages())
        <div class="p-4 border-t border-slate-100">{{ $mitigationList->links() }}</div>
      @endif
    </section>
  </main>

  <dialog id="dialogMitigasi" aria-labelledby="judulMitigasi" class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-2xl p-0 shadow-2xl backdrop:bg-slate-900/50">
    <form id="formMitigasi" method="POST" action="{{ route('admin.mitigasi.store') }}" enctype="multipart/form-data" class="p-5 flex flex-col gap-3 text-xs">
      @csrf
      <input type="hidden" name="_method" value="{{ old('_method', 'POST') }}">
      <input type="hidden" name="_tujuan" value="{{ old('_tujuan', route('admin.mitigasi.store')) }}">
      <h2 id="judulMitigasi" class="text-base font-bold text-slate-800">Catat Mitigasi</h2>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <label class="flex flex-col gap-1 font-semibold text-slate-700">Tanggal *
          <input type="date" name="tanggal" required max="{{ now(config('whms_risk.zona_waktu'))->toDateString() }}" class="rounded-lg border border-slate-200 px-3 py-2 font-normal">
        </label>
        <label class="flex flex-col gap-1 font-semibold text-slate-700">Jenis *
          <select name="jenis" required class="rounded-lg border border-slate-200 px-3 py-2 font-normal">
            @foreach(\App\Models\Mitigasi::JENIS as $value => $label)
              <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
          </select>
        </label>
        <label class="flex flex-col gap-1 font-semibold text-slate-700">Titik pengamatan
          <select name="titik_pengamatan_id" class="rounded-lg border border-slate-200 px-3 py-2 font-normal">
            <option value="">– pakai grid –</option>
            @foreach($points as $point)
              <option value="{{ $point->id }}">{{ $point->kode }} · {{ $point->nama }}{{ $point->aktif ? '' : ' (nonaktif)' }}</option>
            @endforeach
          </select>
        </label>
        <label class="flex flex-col gap-1 font-semibold text-slate-700">Grid (bila tanpa titik)
          <input type="text" name="grid" maxlength="6" placeholder="mis. K-10" class="rounded-lg border border-slate-200 px-3 py-2 font-normal uppercase">
        </label>
        <label class="flex flex-col gap-1 font-semibold text-slate-700">Petugas / pelaksana *
          <input type="text" name="petugas" maxlength="100" required class="rounded-lg border border-slate-200 px-3 py-2 font-normal">
        </label>
        <label class="flex flex-col gap-1 font-semibold text-slate-700">Hasil *
          <select name="hasil" required class="rounded-lg border border-slate-200 px-3 py-2 font-normal">
            @foreach(\App\Models\Mitigasi::HASIL as $value => $label)
              <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
          </select>
        </label>
      </div>

      <label class="flex flex-col gap-1 font-semibold text-slate-700">Keterangan
        <textarea name="keterangan" rows="2" maxlength="1000" class="rounded-lg border border-slate-200 px-3 py-2 font-normal"></textarea>
      </label>
      <label class="flex flex-col gap-1 font-semibold text-slate-700">Nomor Berita Acara terkait
        <input type="text" name="no_laporan" maxlength="60" class="rounded-lg border border-slate-200 px-3 py-2 font-normal">
      </label>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <label class="flex flex-col gap-1 font-semibold text-slate-700">Foto sebelum
          <input type="file" name="foto_sebelum" accept="image/jpeg,image/png,image/webp" class="font-normal">
        </label>
        <label class="flex flex-col gap-1 font-semibold text-slate-700">Foto sesudah
          <input type="file" name="foto_sesudah" accept="image/jpeg,image/png,image/webp" class="font-normal">
        </label>
      </div>
      <p class="text-[11px] text-slate-500">Saat mengubah catatan, foto lama tetap dipakai bila tidak memilih foto baru.</p>

      <div class="flex justify-end gap-2">
        <button type="button" onclick="this.closest('dialog').close()" class="px-3 py-2 rounded-lg border border-slate-200 font-bold text-slate-600 cursor-pointer">Batal</button>
        <button type="submit" class="px-4 py-2 rounded-lg bg-[#00A9C1] hover:bg-[#007fa3] text-white font-bold cursor-pointer">Simpan</button>
      </div>
    </form>
  </dialog>

  <script>
    const dialogMitigasi = document.getElementById('dialogMitigasi');
    const formMitigasi = document.getElementById('formMitigasi');
    const storeAction = @json(route('admin.mitigasi.store'));

    function bukaFormMitigasi(action, method, values) {
      formMitigasi.reset();
      formMitigasi.setAttribute('action', action);
      formMitigasi.elements['_tujuan'].value = action;
      formMitigasi.elements['_method'].value = method;
      document.getElementById('judulMitigasi').textContent = method === 'PUT' ? 'Ubah Mitigasi' : 'Catat Mitigasi';
      Object.entries(values).forEach(([name, value]) => {
        if (formMitigasi.elements[name]) formMitigasi.elements[name].value = value ?? '';
      });
      dialogMitigasi.showModal();
    }

    document.getElementById('btnTambahMitigasi').addEventListener('click', () => bukaFormMitigasi(storeAction, 'POST', {}));
    document.querySelectorAll('.js-edit-mitigasi').forEach((button) => {
      button.addEventListener('click', () => bukaFormMitigasi(button.dataset.action, 'PUT', JSON.parse(button.dataset.values)));
    });

    // Buka kembali dengan isian lama bila validasi gagal, atau dengan grid dari peta.
    const oldValues = {{ \Illuminate\Support\Js::from(collect(old())->only(['tanggal', 'titik_pengamatan_id', 'grid', 'jenis', 'petugas', 'hasil', 'keterangan', 'no_laporan'])) }};
    const oldAction = @json(old('_tujuan'));
    const oldMethod = {{ \Illuminate\Support\Js::from(old('_method', 'POST')) }};
    const prefillGrid = @json($prefillGrid);
    if (oldAction) {
      bukaFormMitigasi(oldAction, oldMethod, oldValues);
    } else if (prefillGrid) {
      bukaFormMitigasi(storeAction, 'POST', { grid: prefillGrid });
    }
  </script>
</body>
</html>
