<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
  <meta charset="utf-8"/>
  <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Kartu Stok {{ $alat->nama_alat }} - InJourney Airports</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400..800&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <style>body { font-family: 'DM Sans', sans-serif; }</style>
</head>
<body class="min-h-full bg-slate-50 text-slate-800 antialiased flex flex-col">

  @include('partials.navbar', ['activePage' => 'ai_pengusiran'])

  @include('partials.navbar-ai', [
    'title' => 'Kartu Stok',
    'subtitle' => $alat->nama_alat,
    'icon' => 'inventory_2',
  ])

  <main class="flex-1 max-w-[1100px] w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    <a href="{{ route('admin.ai.pengusiran.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-slate-500 hover:text-[#007fa3]">
      <span class="material-symbols-outlined text-base">arrow_back</span>
      Kembali ke Log Pengusiran
    </a>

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

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
      <div class="p-5 rounded-2xl bg-white border border-slate-200/80">
        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Stok Sekarang</div>
        <div class="text-2xl font-extrabold mt-1 {{ $alat->perluRestok() || $alat->stok_tersedia < 0 ? 'text-rose-700' : 'text-slate-800' }}">
          {{ number_format($alat->stok_tersedia, 0, ',', '.') }} <span class="text-xs font-medium text-slate-400">{{ $alat->satuan }}</span>
        </div>
        <div class="text-[11px] text-slate-500 mt-1">Minimum {{ number_format($alat->stok_minimum, 0, ',', '.') }}</div>
      </div>

      <form method="POST" action="{{ route('admin.ai.pengusiran.stok.store', $alat) }}" class="md:col-span-2 p-5 rounded-2xl bg-white border border-slate-200/80 space-y-3 text-xs">
        @csrf
        <h2 class="text-sm font-bold">Sesuaikan Stok</h2>
        <p class="text-slate-500">Isi jumlah hasil hitung fisik. Selisihnya dicatat di kartu stok.</p>
        <div class="flex flex-col sm:flex-row gap-3">
          <div class="sm:w-40">
            <label for="stokFisik" class="block font-semibold mb-1">Stok hasil hitung *</label>
            <input type="number" name="stok_fisik" id="stokFisik" min="0" required value="{{ old('stok_fisik') }}" class="w-full px-3 py-2 rounded-lg border border-slate-200">
          </div>
          <div class="flex-1">
            <label for="stokAlasan" class="block font-semibold mb-1">Alasan *</label>
            <input type="text" name="keterangan" id="stokAlasan" maxlength="255" required value="{{ old('keterangan') }}" placeholder="Mis. penerimaan barang, hasil opname" class="w-full px-3 py-2 rounded-lg border border-slate-200">
          </div>
          <button type="submit" class="self-end px-4 py-2 rounded-xl bg-[#007fa3] hover:bg-[#00607d] text-white font-bold cursor-pointer">Simpan</button>
        </div>
      </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/90 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
          <thead>
            <tr class="bg-slate-50 text-slate-500 text-[11px] uppercase font-bold tracking-wider border-b border-slate-200">
              <th class="py-3 px-4">Dicatat</th>
              <th class="py-3 px-4">Jenis</th>
              <th class="py-3 px-4 text-right">Jumlah</th>
              <th class="py-3 px-4 text-right">Stok Sesudah</th>
              <th class="py-3 px-4">Petugas</th>
              <th class="py-3 px-4">Keterangan</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            @forelse($mutasiList as $mutasi)
              <tr>
                <td class="py-3 px-4 whitespace-nowrap">{{ $mutasi->created_at->timezone(config('whms_risk.zona_waktu'))->format('d/m/Y H:i') }} WIB</td>
                <td class="py-3 px-4">{{ ucfirst($mutasi->jenis) }}</td>
                <td class="py-3 px-4 text-right font-mono font-bold {{ $mutasi->jumlah < 0 ? 'text-rose-700' : 'text-emerald-700' }}">{{ $mutasi->jumlah > 0 ? '+' : '' }}{{ number_format($mutasi->jumlah, 0, ',', '.') }}</td>
                <td class="py-3 px-4 text-right font-mono">{{ number_format($mutasi->stok_sesudah, 0, ',', '.') }}</td>
                <td class="py-3 px-4">{{ $mutasi->user?->namalengkap ?: ($mutasi->user?->username ?? '–') }}</td>
                <td class="py-3 px-4 text-slate-600">{{ $mutasi->keterangan ?: '–' }}</td>
              </tr>
            @empty
              <tr>
                <td colspan="6" class="py-10 px-4 text-center text-slate-500">Belum ada mutasi stok.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
      @if($mutasiList->hasPages())
        <div class="p-4 border-t border-slate-100">{{ $mutasiList->links() }}</div>
      @endif
    </div>
  </main>
</body>
</html>
