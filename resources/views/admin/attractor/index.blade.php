<!DOCTYPE html>
<html lang="id" class="h-full bg-canvas-light text-on-surface">
<head>
  <meta charset="utf-8"/>
  <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Attractor - InJourney Airports</title>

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

  @include('partials.navbar', ['activePage' => 'attractor'])

  @include('partials.page-header', [
    'title' => 'Attractor',
    'subtitle' => 'Sumber daya tarik satwa di sekitar bandara: lahan basah, tambak, sawah, dan lainnya.',
    'icon' => 'water_drop',
    'actions' => '
      <button type="button" id="btnTambahAttractor" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold rounded-lg bg-[#00A9C1] hover:bg-[#007fa3] text-white shadow-xs shrink-0 whitespace-nowrap cursor-pointer">
        <span class="material-symbols-outlined text-base">add_circle</span>
        <span>Tambah Attractor</span>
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
          <h2 class="text-sm sm:text-base font-bold text-slate-800">Daftar Attractor</h2>
          <p class="text-[11px] text-slate-500">Riwayat aktif dan nonaktif disimpan per periode.</p>
        </div>
        <form method="GET" action="{{ route('admin.attractor.index') }}" class="flex flex-wrap items-center gap-2">
          <select name="jenis" aria-label="Filter jenis" class="pl-2.5 pr-8 py-1.5 text-xs rounded-lg border border-slate-200 bg-slate-50">
            <option value="">Semua Jenis</option>
            @foreach(\App\Models\Attractor::JENIS as $value => $label)
              <option value="{{ $value }}" @selected(($filters['jenis'] ?? '') === $value)>{{ $label }}</option>
            @endforeach
          </select>
          <select name="status" aria-label="Filter status" class="pl-2.5 pr-8 py-1.5 text-xs rounded-lg border border-slate-200 bg-slate-50">
            <option value="">Semua Status</option>
            <option value="aktif" @selected(($filters['status'] ?? '') === 'aktif')>Aktif</option>
            <option value="nonaktif" @selected(($filters['status'] ?? '') === 'nonaktif')>Nonaktif</option>
          </select>
          <input type="text" name="grid" value="{{ $filters['grid'] ?? '' }}" placeholder="Grid, mis. F-10" aria-label="Filter grid" class="w-32 px-2.5 py-1.5 text-xs rounded-lg border border-slate-200 bg-slate-50">
          <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold cursor-pointer">Filter</button>
          @if(request()->anyFilled(['jenis', 'status', 'grid']))
            <a href="{{ route('admin.attractor.index') }}" class="text-xs font-semibold text-slate-500 hover:underline">Reset</a>
          @endif
        </form>
      </div>

      <div class="logbook-table-wrapper overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
          <thead>
            <tr class="bg-slate-50 text-slate-500 text-[11px] uppercase font-bold tracking-wider border-b border-slate-200">
              <th class="py-3 px-4">Nama &amp; Jenis</th>
              <th class="py-3 px-4">Grid</th>
              <th class="py-3 px-4">Status</th>
              <th class="py-3 px-4">Periode Aktif</th>
              <th class="py-3 px-4">Keterangan</th>
              <th class="py-3 px-4 text-center">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            @forelse($attractors as $item)
              <tr class="hover:bg-slate-50/70 align-top">
                <td class="py-3 px-4">
                  <div class="font-bold text-slate-800">{{ $item->nama }}</div>
                  <div class="text-[11px] text-slate-500">{{ \App\Models\Attractor::JENIS[$item->jenis] }}</div>
                </td>
                <td class="py-3 px-4 text-slate-700 max-w-[14rem]">{{ implode(', ', $item->cakupan_grid) }}</td>
                <td class="py-3 px-4">
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $item->sedangAktif() ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">{{ $item->sedangAktif() ? 'Aktif' : 'Nonaktif' }}</span>
                </td>
                <td class="py-3 px-4 text-slate-700 whitespace-nowrap">
                  @foreach($item->periode as $periode)
                    <div>{{ $periode->aktif_sejak->translatedFormat('d M Y') }} – {{ $periode->nonaktif_sejak?->translatedFormat('d M Y') ?? 'sekarang' }}</div>
                  @endforeach
                </td>
                <td class="py-3 px-4 text-slate-600 max-w-xs">
                  {{ $item->keterangan }}
                  @if($item->foto)
                    <a href="{{ route('admin.attractor.foto', $item) }}" target="_blank" rel="noopener" class="block text-[#007fa3] hover:underline">Lihat foto</a>
                  @endif
                  <div class="text-[10px] text-slate-400">Dicatat {{ $item->pencatat?->namalengkap ?: ($item->pencatat?->username ?? '–') }}</div>
                </td>
                <td class="py-3 px-4">
                  <div class="flex items-center justify-center gap-1">
                    <form method="POST" action="{{ route('admin.attractor.toggle', $item) }}">
                      @csrf
                      @method('PATCH')
                      <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-[11px] font-bold text-slate-600 hover:bg-slate-100 cursor-pointer whitespace-nowrap">{{ $item->sedangAktif() ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                    </form>
                    <button type="button" class="js-edit-attractor p-1.5 rounded-lg text-slate-500 hover:text-[#007fa3] hover:bg-cyan-50 cursor-pointer" aria-label="Ubah {{ $item->nama }}"
                            data-action="{{ route('admin.attractor.update', $item) }}"
                            data-values="{{ json_encode([
                              'nama' => $item->nama,
                              'jenis' => $item->jenis,
                              'cakupan_grid' => implode(', ', $item->cakupan_grid),
                              'aktif_sejak' => $item->periodeTerakhir?->aktif_sejak->toDateString(),
                              'nonaktif_sejak' => $item->periodeTerakhir?->nonaktif_sejak?->toDateString(),
                              'keterangan' => $item->keterangan,
                            ]) }}">
                      <span class="material-symbols-outlined text-base">edit</span>
                    </button>
                    <form method="POST" action="{{ route('admin.attractor.destroy', $item) }}" onsubmit="return confirm('Hapus attractor ini beserta riwayat dan fotonya? Bila hanya sudah tidak ada di lapangan, pakai Nonaktifkan.')">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="p-1.5 rounded-lg text-slate-500 hover:text-rose-700 hover:bg-rose-50 cursor-pointer" aria-label="Hapus {{ $item->nama }}">
                        <span class="material-symbols-outlined text-base">delete</span>
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="6" class="py-10 px-4 text-center text-slate-500">Belum ada attractor yang sesuai.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      @if($attractors->hasPages())
        <div class="p-4 border-t border-slate-100">{{ $attractors->links() }}</div>
      @endif
    </section>
  </main>

  <dialog id="dialogAttractor" aria-labelledby="judulAttractor" class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-2xl p-0 shadow-2xl backdrop:bg-slate-900/50">
    <form id="formAttractor" method="POST" action="{{ route('admin.attractor.store') }}" enctype="multipart/form-data" class="p-5 flex flex-col gap-3 text-xs">
      @csrf
      <input type="hidden" name="_method" value="POST">
      <input type="hidden" name="_tujuan" value="">
      <h2 id="judulAttractor" class="text-base font-bold text-slate-800">Tambah Attractor</h2>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <label class="flex flex-col gap-1 font-semibold text-slate-700">Nama *
          <input type="text" name="nama" maxlength="100" required placeholder="mis. Tambak timur" class="rounded-lg border border-slate-200 px-3 py-2 font-normal">
        </label>
        <label class="flex flex-col gap-1 font-semibold text-slate-700">Jenis *
          <select name="jenis" required class="rounded-lg border border-slate-200 px-3 py-2 font-normal">
            @foreach(\App\Models\Attractor::JENIS as $value => $label)
              <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
          </select>
        </label>
      </div>
      <label class="flex flex-col gap-1 font-semibold text-slate-700">Grid * (pisahkan dengan koma)
        <input type="text" name="cakupan_grid" required placeholder="mis. F-9, F-10, F-11" class="rounded-lg border border-slate-200 px-3 py-2 font-normal">
      </label>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <label class="flex flex-col gap-1 font-semibold text-slate-700">Aktif sejak *
          <input type="date" name="aktif_sejak" required max="{{ now(config('whms_risk.zona_waktu'))->toDateString() }}" class="rounded-lg border border-slate-200 px-3 py-2 font-normal">
        </label>
        <label class="flex flex-col gap-1 font-semibold text-slate-700">Nonaktif sejak
          <input type="date" name="nonaktif_sejak" max="{{ now(config('whms_risk.zona_waktu'))->toDateString() }}" class="rounded-lg border border-slate-200 px-3 py-2 font-normal">
        </label>
      </div>
      <p class="text-[11px] text-slate-500">Kosongkan "Nonaktif sejak" bila masih ada. Saat mengubah, tanggal berlaku untuk periode terakhir.</p>
      <label class="flex flex-col gap-1 font-semibold text-slate-700">Keterangan
        <textarea name="keterangan" rows="2" maxlength="1000" class="rounded-lg border border-slate-200 px-3 py-2 font-normal"></textarea>
      </label>
      <label class="flex flex-col gap-1 font-semibold text-slate-700">Foto
        <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="font-normal">
      </label>

      <div class="flex justify-end gap-2">
        <button type="button" onclick="this.closest('dialog').close()" class="px-3 py-2 rounded-lg border border-slate-200 font-bold text-slate-600 cursor-pointer">Batal</button>
        <button type="submit" class="px-4 py-2 rounded-lg bg-[#00A9C1] hover:bg-[#007fa3] text-white font-bold cursor-pointer">Simpan</button>
      </div>
    </form>
  </dialog>

  @php
    $oldInput = collect(old())->only(['nama', 'jenis', 'cakupan_grid', 'aktif_sejak', 'nonaktif_sejak', 'keterangan']);
    if (is_array($oldInput->get('cakupan_grid'))) {
        $oldInput->put('cakupan_grid', implode(', ', $oldInput->get('cakupan_grid')));
    }
  @endphp
  <script>
    const dialogAttractor = document.getElementById('dialogAttractor');
    const formAttractor = document.getElementById('formAttractor');
    const storeAction = @json(route('admin.attractor.store'));

    function bukaFormAttractor(action, method, values) {
      formAttractor.reset();
      formAttractor.setAttribute('action', action);
      formAttractor.elements['_tujuan'].value = action;
      formAttractor.elements['_method'].value = method;
      document.getElementById('judulAttractor').textContent = method === 'PUT' ? 'Ubah Attractor' : 'Tambah Attractor';
      Object.entries(values).forEach(([name, value]) => {
        if (formAttractor.elements[name]) formAttractor.elements[name].value = value ?? '';
      });
      dialogAttractor.showModal();
    }

    document.getElementById('btnTambahAttractor').addEventListener('click', () => bukaFormAttractor(storeAction, 'POST', {}));
    document.querySelectorAll('.js-edit-attractor').forEach((button) => {
      button.addEventListener('click', () => bukaFormAttractor(button.dataset.action, 'PUT', JSON.parse(button.dataset.values)));
    });

    // Buka kembali dengan isian lama bila validasi gagal.
    const oldValues = @json($oldInput);
    const oldAction = @json(old('_tujuan'));
    const oldMethod = {{ \Illuminate\Support\Js::from(old('_method', 'POST')) }};
    if (oldAction) bukaFormAttractor(oldAction, oldMethod, oldValues);
  </script>
</body>
</html>
