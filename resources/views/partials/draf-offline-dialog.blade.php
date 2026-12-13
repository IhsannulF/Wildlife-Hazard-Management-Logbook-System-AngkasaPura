{{-- Daftar draf offline di perangkat ini; isinya diisi dari IndexedDB oleh public/js/whms-offline.js --}}
<dialog id="dialogDrafOffline" aria-labelledby="judulDrafOffline" class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-2xl p-0 shadow-2xl backdrop:bg-slate-900/50">
  <div class="flex items-start justify-between gap-3 p-5 border-b border-slate-200">
    <div>
      <h2 id="judulDrafOffline" class="text-base font-bold text-slate-800">Draf Offline di Perangkat Ini</h2>
      <p class="text-xs text-slate-500">Draf yang dihapus tidak dapat dikembalikan.</p>
    </div>
    <button type="button" onclick="this.closest('dialog').close()" aria-label="Tutup" class="p-1.5 rounded-lg text-slate-500 hover:bg-slate-100 cursor-pointer">
      <span class="material-symbols-outlined text-xl">close</span>
    </button>
  </div>

  <ul id="daftarDrafOffline" class="flex flex-col gap-3 p-5 max-h-96 overflow-y-auto"></ul>
  <p id="drafOfflineKosong" class="hidden p-5 text-sm text-slate-500 text-center">Tidak ada draf milik akun Anda.</p>

  <p id="drafOfflineAkunLain" class="hidden px-5 pb-5 text-xs text-slate-500"></p>

  <template id="templateDrafOffline">
    <li class="flex items-start justify-between gap-3 p-3 rounded-xl border border-slate-200 bg-slate-50">
      <div class="min-w-0 flex-1">
        <p data-draf="ringkasan" class="text-sm font-semibold text-slate-800 break-words"></p>
        <p data-draf="info" class="text-xs text-slate-500 break-words"></p>
        <p data-draf="alasan" class="hidden mt-2 p-2 rounded-lg bg-rose-50 border border-rose-200 text-xs text-rose-700 break-words"></p>
      </div>
      <button type="button" data-draf="hapus" class="px-3 py-2 rounded-lg border border-rose-200 bg-white hover:bg-rose-50 text-rose-700 text-xs font-bold shrink-0 cursor-pointer">Hapus</button>
    </li>
  </template>
</dialog>
