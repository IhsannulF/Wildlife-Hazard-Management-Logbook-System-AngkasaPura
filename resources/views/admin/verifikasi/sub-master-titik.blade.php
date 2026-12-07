<!-- SUB-VIEW: MASTER TITIK & ZONA PENGAMATAN SISI UDARA JUANDA -->
<section class="bg-card-bg rounded-xl border border-border-subtle shadow-sm overflow-hidden space-y-4 p-5">
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-border-subtle">
    <div>
      <h2 class="font-headline-sm text-headline-sm font-bold text-on-surface flex items-center gap-2">
        <span class="material-symbols-outlined text-[#007fa3]">location_on</span>
        Master Titik Pengamatan P1–P9 (Juanda)
      </h2>
      <p class="font-body-sm text-body-sm text-secondary">
        Titik pengamatan rutin P1–P9: grid pos, cakupan grid yang dipantau, dan fokus pengamatan.
      </p>
    </div>
    <div class="flex items-center gap-3 flex-wrap">
      <div class="flex items-center gap-1.5 text-xs text-secondary font-body-sm">
        <label for="perPageTitikTop" class="font-medium whitespace-nowrap text-secondary flex items-center gap-1">
          <span class="material-symbols-outlined text-sm text-[#007fa3]">tune</span>
          Tampilkan:
        </label>
        <select id="perPageTitikTop" onchange="changePerPage(this.value)" class="h-8 pl-2.5 pr-7 py-1 text-xs font-semibold rounded-lg border border-border-subtle bg-white text-on-surface focus:border-injourney-teal focus:ring-1 focus:ring-injourney-teal cursor-pointer shadow-2xs">
          <option value="10" {{ ($perPage ?? 10) == 10 ? 'selected' : '' }}>10 data</option>
          <option value="20" {{ ($perPage ?? 10) == 20 ? 'selected' : '' }}>20 data</option>
          <option value="50" {{ ($perPage ?? 10) == 50 ? 'selected' : '' }}>50 data</option>
          <option value="100" {{ ($perPage ?? 10) == 100 ? 'selected' : '' }}>100 data</option>
        </select>
      </div>
      <div class="h-4 w-px bg-border-subtle hidden sm:block"></div>
      <span class="text-xs text-secondary font-medium">Total: <strong>{{ method_exists($masterTitikList, 'total') ? $masterTitikList->total() : count($masterTitikList) }}</strong> Titik Terdaftar</span>
    </div>
  </div>

  @if(session('success'))
    <div class="px-3 py-2 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold">{{ session('success') }}</div>
  @endif
  @if($errors->any())
    <div class="px-3 py-2 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs">
      @foreach($errors->all() as $error)
        <div>{{ $error }}</div>
      @endforeach
    </div>
  @endif
  <p class="text-[11px] text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">
    Grid P1–P9 yang belum bertanda <strong>Terkonfirmasi</strong> masih perkiraan dari gridmap. Sesuaikan setelah dicocokkan dengan aerodrome chart.
    Warna titik di peta Statistik dan daftar "Kunjungi Hari Ini" pegawai memakai skor zonasi tertinggi di cakupan tiap titik.
  </p>

  <!-- Master Titik Table -->
  <div class="logbook-table-wrapper overflow-x-auto rounded-lg border border-border-subtle">
    <table class="w-full text-left border-collapse text-xs">
      <thead>
        <tr class="bg-surface-container-low text-secondary font-label-md uppercase tracking-wider border-b border-border-subtle">
          <th class="py-3 px-3.5">Kode</th>
          <th class="py-3 px-3.5">Nama Titik</th>
          <th class="py-3 px-3.5">Grid Pos</th>
          <th class="py-3 px-3.5">Cakupan Grid</th>
          <th class="py-3 px-3.5">Fokus Pengamatan</th>
          <th class="py-3 px-3.5 text-center">Status</th>
          <th class="py-3 px-3.5 text-center">Aksi</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-border-subtle">
        @forelse($masterTitikList as $titik)
          <tr class="hover:bg-surface-container-low/50 transition-colors align-top">
            <td class="py-3 px-3.5 whitespace-nowrap">
              <span class="font-bold text-slate-800 bg-slate-100 px-2.5 py-1 rounded border border-slate-200">{{ $titik->kode }}</span>
            </td>
            <td class="py-3 px-3.5 font-semibold text-on-surface">{{ $titik->nama }}</td>
            <td class="py-3 px-3.5 whitespace-nowrap">
              <span class="font-code-coordinate text-code-coordinate font-bold text-injourney-teal bg-cyan-50 border border-cyan-200 px-2 py-0.5 rounded">GRID {{ $titik->grid }}</span>
            </td>
            <td class="py-3 px-3.5 text-secondary font-code-coordinate text-[11px] max-w-[220px]">{{ implode(', ', $titik->cakupan_grid ?? []) }}</td>
            <td class="py-3 px-3.5 text-secondary">{{ $titik->fokus ?: '-' }}</td>
            <td class="py-3 px-3.5 text-center whitespace-nowrap space-y-1">
              <div>
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold {{ $titik->aktif ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                  {{ $titik->aktif ? 'Aktif' : 'Nonaktif' }}
                </span>
              </div>
              <div>
                <span class="text-[10px] font-semibold {{ $titik->terkonfirmasi ? 'text-emerald-700' : 'text-amber-700' }}">{{ $titik->terkonfirmasi ? 'Terkonfirmasi' : 'Placeholder' }}</span>
              </div>
            </td>
            <td class="py-3 px-3.5 text-center">
              <details class="text-left">
                <summary class="cursor-pointer text-[11px] font-bold text-injourney-teal hover:underline list-none text-center">Ubah</summary>
                <form method="POST" action="{{ route('admin.titik-pengamatan.update', $titik) }}" class="mt-2 w-64 space-y-2 bg-card-bg border border-border-subtle rounded-lg p-3 shadow-lg">
                  @csrf
                  @method('PUT')
                  <label class="block text-[11px] font-semibold text-slate-700">Nama
                    <input type="text" name="nama" value="{{ $titik->nama }}" required maxlength="150" class="mt-0.5 w-full rounded border border-border-subtle px-2 py-1 text-[11px]">
                  </label>
                  <label class="block text-[11px] font-semibold text-slate-700">Grid pos
                    <input type="text" name="grid" value="{{ $titik->grid }}" required class="mt-0.5 w-full rounded border border-border-subtle px-2 py-1 text-[11px] uppercase font-code-coordinate">
                  </label>
                  <label class="block text-[11px] font-semibold text-slate-700">Cakupan grid (pisah koma)
                    <textarea name="cakupan_grid" rows="2" required class="mt-0.5 w-full rounded border border-border-subtle px-2 py-1 text-[11px] uppercase font-code-coordinate">{{ implode(', ', $titik->cakupan_grid ?? []) }}</textarea>
                  </label>
                  <label class="block text-[11px] font-semibold text-slate-700">Fokus
                    <input type="text" name="fokus" value="{{ $titik->fokus }}" maxlength="255" class="mt-0.5 w-full rounded border border-border-subtle px-2 py-1 text-[11px]">
                  </label>
                  <label class="flex items-center gap-1.5 text-[11px] text-slate-700">
                    <input type="checkbox" name="aktif" value="1" @checked($titik->aktif)> Aktif
                  </label>
                  <label class="flex items-center gap-1.5 text-[11px] text-slate-700">
                    <input type="checkbox" name="terkonfirmasi" value="1" @checked($titik->terkonfirmasi)> Terkonfirmasi aerodrome chart
                  </label>
                  <button type="submit" class="w-full rounded bg-injourney-teal text-white text-[11px] font-bold py-1.5 cursor-pointer">Simpan</button>
                </form>
              </details>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="7" class="py-6 text-center text-secondary">Belum ada titik pengamatan.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <!-- Pagination Footer -->
  <div class="pt-3 border-t border-border-subtle flex flex-wrap items-center justify-between gap-3 text-xs text-secondary">
    <div class="flex items-center gap-3 sm:gap-4 flex-wrap">
      <span>Total: <strong class="text-on-surface font-semibold">{{ method_exists($masterTitikList, 'total') ? $masterTitikList->total() : count($masterTitikList) }}</strong> titik koordinat pantau</span>
      <div class="h-4 w-px bg-border-subtle hidden sm:block"></div>
      <div class="flex items-center gap-1.5">
        <label for="perPageTitikBottom" class="text-secondary font-medium whitespace-nowrap">Tampilkan per halaman:</label>
        <select id="perPageTitikBottom" onchange="changePerPage(this.value)" class="h-8 pl-2.5 pr-7 py-1 text-xs font-semibold rounded-lg border border-border-subtle bg-white text-on-surface focus:border-injourney-teal focus:ring-1 focus:ring-injourney-teal cursor-pointer shadow-2xs">
          <option value="10" {{ ($perPage ?? 10) == 10 ? 'selected' : '' }}>10 data</option>
          <option value="20" {{ ($perPage ?? 10) == 20 ? 'selected' : '' }}>20 data</option>
          <option value="50" {{ ($perPage ?? 10) == 50 ? 'selected' : '' }}>50 data</option>
          <option value="100" {{ ($perPage ?? 10) == 100 ? 'selected' : '' }}>100 data</option>
        </select>
      </div>
    </div>
    @if(method_exists($masterTitikList, 'links'))
      <div>
        {{ $masterTitikList->links() }}
      </div>
    @endif
  </div>
</section>
