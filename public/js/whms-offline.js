/**
 * WHMS Offline Engine & IndexedDB Sync Manager
 * Wildlife Hazard Management System — InJourney Airports
 * Version: 2.0
 */

const WHMS_OFFLINE = (() => {
  const DB_NAME = 'WHMS_Offline_DB';
  const DB_VERSION = 1;
  const STORE_NAME = 'pending_reports';
  let isSyncing = false;

  // 1. Inisialisasi IndexedDB
  function openDB() {
    return new Promise((resolve, reject) => {
      if (!('indexedDB' in window)) {
        reject(new Error('Browser ini tidak mendukung IndexedDB.'));
        return;
      }
      const request = indexedDB.open(DB_NAME, DB_VERSION);
      request.onupgradeneeded = (e) => {
        const db = e.target.result;
        if (!db.objectStoreNames.contains(STORE_NAME)) {
          const store = db.createObjectStore(STORE_NAME, { keyPath: 'offline_sync_id' });
          store.createIndex('created_at', 'created_at', { unique: false });
          store.createIndex('status', 'status', { unique: false });
        }
      };
      request.onsuccess = () => resolve(request.result);
      request.onerror = () => reject(request.error);
    });
  }

  // 2. Generate UUID v4
  function generateUUID() {
    if (typeof crypto !== 'undefined' && crypto.randomUUID) {
      return crypto.randomUUID();
    }
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
      const r = (Math.random() * 16) | 0;
      const v = c === 'x' ? r : (r & 0x3) | 0x8;
      return v.toString(16);
    });
  }

  // 2b. Akun yang membuka halaman ini; null bila halaman tidak memuat identitas akun
  function currentUser() {
    const meta = document.querySelector('meta[name="whms-user"]');
    const id = meta?.getAttribute('content');
    return id ? { id, name: meta.dataset.name || '' } : null;
  }

  // 2c. Saat akun di perangkat berganti, buang halaman tersimpan milik akun sebelumnya.
  // Tanpa ini form offline bisa tampil atas nama petugas lama dan drafnya salah pemilik.
  async function clearPagesOfPreviousUser() {
    const user = currentUser();
    if (!user || !('caches' in window) || localStorage.getItem('whms_user_id') === user.id) return;

    for (const name of await caches.keys()) {
      const cache = await caches.open(name);
      for (const request of await cache.keys()) {
        const path = new URL(request.url).pathname;
        if (path === '/offline' || request.url === window.location.href) continue;
        const response = await cache.match(request);
        if (response?.headers.get('Content-Type')?.includes('text/html')) {
          await cache.delete(request);
        }
      }
    }
    localStorage.setItem('whms_user_id', user.id);
  }

  // 3. Simpan Laporan ke IndexedDB
  async function saveDraft(reportData) {
    const db = await openDB();
    return new Promise((resolve, reject) => {
      const tx = db.transaction(STORE_NAME, 'readwrite');
      const store = tx.objectStore(STORE_NAME);
      const owner = currentUser();

      const record = {
        owner_id: owner?.id ?? null,
        owner_name: owner?.name ?? '',
        offline_sync_id: reportData.offline_sync_id || generateUUID(),
        created_at: new Date().toISOString(),
        status: 'pending',
        summary: reportData.summary || 'Laporan Satwa Offline',
        payload: reportData.payload || {},
        photos: reportData.photos || [],
        signature: reportData.signature || null
      };

      const request = store.put(record);
      request.onsuccess = () => {
        updateDraftCounterUI();
        resolve(record);
      };
      request.onerror = () => reject(request.error);
    });
  }

  // 4. Ambil Seluruh Draf Tertunda
  async function getAllDrafts() {
    const db = await openDB();
    return new Promise((resolve, reject) => {
      const tx = db.transaction(STORE_NAME, 'readonly');
      const store = tx.objectStore(STORE_NAME);
      const request = store.getAll();
      request.onsuccess = () => resolve(request.result || []);
      request.onerror = () => reject(request.error);
    });
  }

  // 4b. Pisahkan draf akun ini dari draf akun lain; draf lama tanpa catatan pemilik tetap boleh diproses
  async function getDraftsByOwner() {
    const userId = currentUser()?.id;
    const mine = [];
    const others = [];
    for (const draft of await getAllDrafts()) {
      (draft.owner_id == null || draft.owner_id === userId ? mine : others).push(draft);
    }
    return { mine, others };
  }

  function describeForeignDrafts(others) {
    const names = [...new Set(others.map((draft) => draft.owner_name).filter(Boolean))].join(', ');
    return `${others.length} draf milik akun lain${names ? ` (${names})` : ''}`;
  }

  // 5. Hapus Draf Berdasarkan offline_sync_id
  async function deleteDraft(offlineSyncId) {
    const db = await openDB();
    return new Promise((resolve, reject) => {
      const tx = db.transaction(STORE_NAME, 'readwrite');
      const store = tx.objectStore(STORE_NAME);
      const request = store.delete(offlineSyncId);
      request.onsuccess = () => {
        updateDraftCounterUI();
        resolve(true);
      };
      request.onerror = () => reject(request.error);
    });
  }

  // 5b. Simpan alasan penolakan server pada draf (dilewati bila draf sudah dihapus)
  async function markDraftRejected(offlineSyncId, reason) {
    const db = await openDB();
    return new Promise((resolve, reject) => {
      const tx = db.transaction(STORE_NAME, 'readwrite');
      const store = tx.objectStore(STORE_NAME);
      const request = store.get(offlineSyncId);
      request.onsuccess = () => {
        if (request.result) {
          store.put({ ...request.result, rejected_reason: reason });
        }
      };
      tx.oncomplete = () => resolve(true);
      tx.onerror = () => reject(tx.error);
    });
  }

  // 5c. Tampilkan daftar draf beserta alasan penolakan dan tombol hapus
  async function renderDraftList() {
    const list = document.getElementById('daftarDrafOffline');
    const template = document.getElementById('templateDrafOffline');
    if (!list || !template) return;

    const { mine: drafts, others } = await getDraftsByOwner();
    const foreignNote = document.getElementById('drafOfflineAkunLain');
    if (foreignNote) {
      foreignNote.textContent = `${describeForeignDrafts(others)} tersimpan di perangkat ini. Hanya akun tersebut yang dapat mengirim atau menghapusnya.`;
      foreignNote.classList.toggle('hidden', others.length === 0);
    }
    drafts.sort((a, b) => String(b.created_at).localeCompare(String(a.created_at)));

    list.replaceChildren(...drafts.map((draft) => {
      const item = template.content.cloneNode(true);
      const part = (name) => item.querySelector(`[data-draf="${name}"]`);
      const officer = draft.payload?.nama_petugas || 'Petugas tidak diisi';
      const savedAt = new Date(draft.created_at).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' });

      part('ringkasan').textContent = draft.summary;
      part('info').textContent = `${officer} · disimpan ${savedAt} · ${draft.photos?.length || 0} foto`;
      if (draft.rejected_reason) {
        part('alasan').textContent = `Ditolak server: ${draft.rejected_reason}`;
        part('alasan').classList.remove('hidden');
      }
      part('hapus').setAttribute('aria-label', `Hapus ${draft.summary}`);
      part('hapus').addEventListener('click', () => confirmDeleteDraft(draft));

      return item;
    }));

    list.classList.toggle('hidden', drafts.length === 0);
    document.getElementById('drafOfflineKosong')?.classList.toggle('hidden', drafts.length > 0);
  }

  async function confirmDeleteDraft(draft) {
    if (isSyncing) {
      alert('Sinkronisasi sedang berjalan. Tunggu sampai selesai sebelum menghapus draf.');
      return;
    }
    if (!confirm(`Hapus draf ini?\n\n${draft.summary}\n\nLaporan ini belum terkirim ke server dan tidak dapat dikembalikan.`)) {
      return;
    }

    try {
      await deleteDraft(draft.offline_sync_id);
      await renderDraftList();
    } catch (err) {
      console.error('Gagal menghapus draf offline:', err);
      alert('Draf gagal dihapus. Silakan coba lagi.');
    }
  }

  async function showDraftList() {
    const dialog = document.getElementById('dialogDrafOffline');
    if (!dialog) return;

    try {
      await renderDraftList();
      if (!dialog.open) dialog.showModal();
    } catch (err) {
      console.error('Gagal membaca draf offline:', err);
      alert('Daftar draf offline tidak dapat dibaca di perangkat ini.');
    }
  }

  // 6. Hitung Jumlah Draf
  async function countDrafts() {
    try {
      return (await getDraftsByOwner()).mine.length;
    } catch (e) {
      console.warn('Gagal menghitung draf offline:', e);
      return 0;
    }
  }

  // 7. Update UI Counter & Status Indicator
  async function updateDraftCounterUI() {
    const count = await countDrafts();
    const countBadges = document.querySelectorAll('.whms-draft-count');
    countBadges.forEach((badge) => {
      badge.textContent = count;
      if (count > 0) {
        badge.classList.remove('hidden');
      } else {
        badge.classList.add('hidden');
      }
    });

    const foreignNote = document.getElementById('whms-foreign-drafts');
    const others = foreignNote ? (await getDraftsByOwner().catch(() => ({ others: [] }))).others : [];
    if (foreignNote) {
      foreignNote.textContent = describeForeignDrafts(others);
      foreignNote.classList.toggle('hidden', others.length === 0);
    }
    document.getElementById('whms-sync-btn')?.classList.toggle('hidden', count === 0);
    document.getElementById('whms-own-drafts')?.classList.toggle('hidden', count === 0);
    document.getElementById('whms-offline-sync-widget')?.classList.toggle('hidden', count === 0 && others.length === 0);

    const dashboardBanner = document.getElementById('dashboardOfflineSyncBanner');
    if (dashboardBanner) {
      if (count > 0) {
        dashboardBanner.classList.remove('hidden');
      } else {
        dashboardBanner.classList.add('hidden');
      }
    }
  }

  // 8. Tampilkan Banner Notifikasi Modern
  function showNotification(message, type = 'success') {
    const existing = document.getElementById('whms-toast-notice');
    if (existing) existing.remove();

    const toast = document.createElement('div');
    toast.id = 'whms-toast-notice';
    toast.className = `fixed bottom-6 right-6 z-50 flex items-center gap-3 px-5 py-3.5 rounded-2xl shadow-2xl border text-sm font-medium transition-all duration-300 transform translate-y-2 opacity-0 ${
      type === 'success'
        ? 'bg-emerald-900/95 border-emerald-600 text-emerald-100'
        : type === 'warning'
        ? 'bg-amber-900/95 border-amber-600 text-amber-100'
        : 'bg-rose-900/95 border-rose-600 text-rose-100'
    }`;

    const icon = type === 'success' ? 'check_circle' : type === 'warning' ? 'wifi_off' : 'error';
    toast.innerHTML = `
      <span class="material-symbols-outlined text-xl">${icon}</span>
      <div class="flex-1">${message}</div>
      <button type="button" onclick="this.parentElement.remove()" class="text-white/60 hover:text-white ml-2">&times;</button>
    `;

    document.body.appendChild(toast);
    setTimeout(() => {
      toast.classList.remove('translate-y-2', 'opacity-0');
    }, 50);

    setTimeout(() => {
      if (toast.parentElement) {
        toast.classList.add('opacity-0', 'translate-y-2');
        setTimeout(() => toast.remove(), 300);
      }
    }, 5000);
  }

  // 9. Sinkronisasi Seluruh Draf ke Server API (satu proses dalam satu waktu)
  async function syncAllDrafts(options = {}) {
    if (isSyncing) return { success: false, synced: 0 };

    isSyncing = true;
    try {
      return await sendAllDrafts(options);
    } finally {
      isSyncing = false;
    }
  }

  async function sendAllDrafts(options = {}) {
    if (!navigator.onLine) {
      showNotification('Gagal sinkronisasi: Perangkat Anda masih dalam mode offline.', 'warning');
      return { success: false, synced: 0 };
    }

    const { mine: drafts } = await getDraftsByOwner();
    if (drafts.length === 0) {
      showNotification('Tidak ada antrean draf laporan offline yang perlu disinkronkan.', 'warning');
      return { success: true, synced: 0 };
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    if (!csrfToken) {
      console.error('CSRF token tidak ditemukan!');
    }

    let successCount = 0;
    let failCount = 0;
    let rejectedCount = 0;
    let rejectedMessage = '';
    let accountChanged = false;

    const syncBtn = document.getElementById('whms-sync-btn');
    if (syncBtn) {
      syncBtn.disabled = true;
      syncBtn.innerHTML = `
        <span class="inline-block animate-spin material-symbols-outlined text-sm">sync</span>
        Menyinkronkan (${drafts.length})...
      `;
    }

    for (const draft of drafts) {
      try {
        const payload = {
          offline_sync_id: draft.offline_sync_id,
          owner_id: draft.owner_id ?? null,
          payload: draft.payload,
          photos: draft.photos,
          signature: draft.signature,
          created_at: draft.created_at
        };

        const response = await fetch('/laporan/sync-offline', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken || ''
          },
          body: JSON.stringify(payload)
        });

        if (response.ok) {
          const result = await response.json();
          if (result.success) {
            await deleteDraft(draft.offline_sync_id);
            successCount++;
          } else {
            failCount++;
          }
        } else if (response.status === 409) {
          // Akun yang login sudah berganti (mis. lewat tab lain): hentikan, draf tetap aman di perangkat.
          accountChanged = true;
          failCount++;
          break;
        } else if (response.status === 422) {
          // Ditolak validasi server: draf tetap disimpan, tetapi mengulang tanpa perbaikan tidak akan berhasil.
          const result = await response.json().catch(() => ({}));
          rejectedMessage = result.message || 'Data laporan tidak valid.';
          rejectedCount++;
          failCount++;
          await markDraftRejected(draft.offline_sync_id, rejectedMessage);
        } else {
          failCount++;
        }
      } catch (err) {
        console.error('Gagal mengirim draf offline:', draft.offline_sync_id, err);
        failCount++;
      }
    }

    if (syncBtn) {
      syncBtn.disabled = false;
      syncBtn.innerHTML = `
        <span class="material-symbols-outlined text-sm">cloud_sync</span>
        Sinkronkan Sekarang
      `;
    }

    await updateDraftCounterUI();

    if (successCount > 0) {
      showNotification(`Berhasil menyinkronkan ${successCount} laporan offline ke server!`, 'success');
      // Jika berada di dashboard pegawai, reload setelah 1 detik agar laporan baru langsung muncul
      if (window.location.pathname.includes('/dashboard')) {
        setTimeout(() => window.location.reload(), 1200);
      }
    }

    if (accountChanged) {
      showNotification('Akun yang login sudah berganti. Muat ulang halaman; draf tetap tersimpan untuk akun pembuatnya.', 'error');
    } else if (rejectedCount > 0) {
      const reason = document.createElement('span');
      reason.textContent = rejectedMessage;
      showNotification(`${rejectedCount} draf ditolak server: ${reason.innerHTML} Tekan "Lihat" pada kotak draf untuk memeriksanya.`, 'error');
    } else if (failCount > 0) {
      showNotification(`${failCount} draf gagal disinkronkan. Akan dicoba lagi saat koneksi lebih stabil.`, 'warning');
    }

    return { success: failCount === 0, synced: successCount, failed: failCount };
  }

  // 10. Update Connection Status Badge
  function updateConnectionUI() {
    const isOnline = navigator.onLine;
    const onlineBadges = document.querySelectorAll('.whms-connection-status');
    onlineBadges.forEach((el) => {
      if (isOnline) {
        el.innerHTML = `
          <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
          <span class="text-xs font-semibold text-emerald-700">Online</span>
        `;
        el.className = el.className.replace(/bg-amber-\d+|text-amber-\d+|border-amber-\d+/g, '');
        el.classList.add('bg-emerald-50', 'text-emerald-700', 'border-emerald-200');
      } else {
        el.innerHTML = `
          <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
          <span class="text-xs font-semibold text-amber-700">Mode Offline</span>
        `;
        el.className = el.className.replace(/bg-emerald-\d+|text-emerald-\d+|border-emerald-\d+/g, '');
        el.classList.add('bg-amber-50', 'text-amber-700', 'border-amber-200');
      }
    });

    if (!isOnline) {
      showNotification('Perangkat offline. Laporan yang Anda buat akan otomatis disimpan di draf lokal.', 'warning');
    }
  }

  // Inisialisasi Event Listener
  function init() {
    window.addEventListener('online', () => {
      updateConnectionUI();
      showNotification('Koneksi internet terhubung kembali. Anda dapat menyinkronkan draf laporan.', 'success');
      updateDraftCounterUI();
    });

    window.addEventListener('offline', () => {
      updateConnectionUI();
    });

    document.addEventListener('DOMContentLoaded', () => {
      updateConnectionUI();
      updateDraftCounterUI();
      clearPagesOfPreviousUser().catch((err) => console.warn('Gagal membersihkan halaman akun sebelumnya:', err));
    });

    // Registrasi Service Worker jika didukung browser
    if ('serviceWorker' in navigator) {
      window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js')
          .then((reg) => {
            console.log('[WHMS PWA] Service Worker aktif di scope:', reg.scope);
          })
          .catch((err) => {
            console.warn('[WHMS PWA] Gagal meregistrasi Service Worker:', err);
          });
      });
    }
  }

  // Jalankan inisialisasi awal
  init();

  return {
    saveDraft,
    getAllDrafts,
    deleteDraft,
    showDraftList,
    countDrafts,
    syncAllDrafts,
    updateDraftCounterUI,
    showNotification
  };
})();

window.WHMS_OFFLINE = WHMS_OFFLINE;
