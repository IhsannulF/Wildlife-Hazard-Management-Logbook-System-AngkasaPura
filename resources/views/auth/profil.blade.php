@extends('layouts.app')

@section('title', 'Profil Saya — InJourney Airports')

@section('content')
<div class="min-h-screen bg-slate-50 text-slate-800 antialiased font-sans flex flex-col">

  @include('partials.navbar', ['activePage' => 'profil'])

  @include('partials.page-header', [
    'title' => 'Profil Saya',
    'subtitle' => 'Data akun, ganti password, dan keluar dari sistem.',
    'icon' => 'manage_accounts',
  ])

  <main class="max-w-[1680px] w-full mx-auto px-4 sm:px-6 lg:px-8 py-4 sm:py-6 space-y-4 sm:space-y-6 flex-1">

    @if($user->wajib_ganti_password)
      <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 flex items-start gap-2.5" role="alert">
        <span class="material-symbols-outlined text-amber-600 text-xl shrink-0">warning</span>
        <span class="text-xs sm:text-sm font-semibold">Akun Anda masih memakai password awal. Ganti password terlebih dahulu untuk membuka menu lain.</span>
      </div>
    @endif

    @if(session('sukses'))
      <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center gap-2.5" role="status">
        <span class="material-symbols-outlined text-emerald-600 text-xl shrink-0">check_circle</span>
        <span class="text-xs sm:text-sm font-semibold">{{ session('sukses') }}</span>
      </div>
    @endif

    <section class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-2xs" aria-labelledby="judulDataAkun">
      <h2 id="judulDataAkun" class="text-sm font-bold text-slate-900">Data Akun</h2>
      <dl class="mt-4 grid grid-cols-2 lg:grid-cols-4 gap-4 lg:gap-6">
        @foreach([
          'Nama Lengkap' => $user->namalengkap,
          'Username' => $user->username,
          'Jabatan' => $user->jabatan,
          'Hak Akses' => $user->isAdmin() ? 'Admin' : 'Pegawai',
        ] as $label => $nilai)
          <div class="min-w-0">
            <dt class="text-[11px] font-semibold text-slate-500">{{ $label }}</dt>
            <dd class="mt-0.5 text-sm font-semibold text-slate-800 break-words">{{ $nilai ?: '-' }}</dd>
          </div>
        @endforeach
      </dl>
      <p class="mt-4 text-[11px] text-slate-500">
        {{ $user->isAdmin() ? 'Data ini dapat diubah di menu Manajemen User.' : 'Hubungi admin bila data ini perlu diubah.' }}
      </p>
    </section>

    <form action="{{ route('password.update') }}" method="POST" class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 flex flex-col gap-4 shadow-2xs">
      @csrf
      @method('PUT')

      <h2 class="text-sm font-bold text-slate-900">Ganti Password</h2>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 lg:gap-6">
        @foreach([
          ['name' => 'password_lama', 'label' => 'Password Lama', 'autocomplete' => 'current-password', 'hint' => null],
          ['name' => 'password_baru', 'label' => 'Password Baru', 'autocomplete' => 'new-password', 'hint' => \App\Support\PasswordPolicy::DESCRIPTION],
          ['name' => 'password_baru_confirmation', 'label' => 'Ulangi Password Baru', 'autocomplete' => 'new-password', 'hint' => null],
        ] as $isian)
          <div>
            <label for="{{ $isian['name'] }}" class="block text-xs font-bold text-slate-700 mb-1.5">{{ $isian['label'] }}</label>
            <input type="password" id="{{ $isian['name'] }}" name="{{ $isian['name'] }}" autocomplete="{{ $isian['autocomplete'] }}" required
                   class="w-full px-4 py-2.5 border rounded-xl text-base sm:text-sm bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#00A9C1] focus:border-[#00A9C1] {{ $errors->has($isian['name']) ? 'border-rose-400' : 'border-slate-300' }}">
            @if($isian['hint'])
              <p class="mt-1 text-[11px] text-slate-500">{{ $isian['hint'] }}</p>
            @endif
            @error($isian['name'])
              <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
            @enderror
          </div>
        @endforeach
      </div>

      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <label class="inline-flex items-center gap-2 min-h-11 text-xs text-slate-600 cursor-pointer select-none">
          <input type="checkbox" id="tampilkanPassword" class="w-4 h-4 rounded border-slate-300 accent-[#00A9C1]">
          Tampilkan password
        </label>

        <button type="submit" class="w-full sm:w-auto py-3 px-6 bg-gradient-to-r from-[#00A9C1] to-[#007fa3] hover:from-[#007fa3] hover:to-[#005f7a] text-white font-bold text-sm rounded-xl shadow-xs transition-all cursor-pointer">
          Simpan Password Baru
        </button>
      </div>
    </form>

    <section class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-4" aria-labelledby="judulKeluar">
      <div>
        <h2 id="judulKeluar" class="text-sm font-bold text-slate-900">Keluar dari Akun</h2>
        <p class="mt-1 text-[11px] text-slate-500">Akhiri sesi di perangkat ini.</p>
      </div>
      <button type="button" onclick="openLogoutModal()"
              class="w-full sm:w-auto min-h-11 inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl text-xs font-bold text-rose-600 bg-white hover:bg-rose-50 border border-rose-200 transition-colors cursor-pointer shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500">
        <span class="material-symbols-outlined text-base">logout</span>
        Keluar / Logout
      </button>
    </section>
  </main>
</div>

<!-- ================= MODAL KONFIRMASI LOGOUT ================= -->
<div id="modalLogoutConfirm" 
     class="fixed inset-0 z-[70] hidden items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs transition-opacity duration-200" 
     role="dialog" 
     aria-modal="true" 
     aria-labelledby="logoutModalTitle"
     onclick="if (event.target === this) closeLogoutModal()">
  <div class="bg-white border border-slate-200/90 rounded-2xl max-w-sm w-full shadow-2xl p-6 text-center transform transition-all animate-in fade-in zoom-in-95 duration-150">
    <!-- Icon Warning / Logout -->
    <div class="w-14 h-14 rounded-2xl bg-rose-50 border border-rose-100 text-rose-600 flex items-center justify-center mx-auto mb-4 shadow-2xs">
      <span class="material-symbols-outlined text-3xl">logout</span>
    </div>

    <!-- Title & Description -->
    <h3 id="logoutModalTitle" class="text-base font-bold text-slate-800 mb-1.5">Konfirmasi Keluar</h3>
    <p class="text-xs text-slate-500 mb-6 leading-relaxed">
      Apakah Anda yakin ingin keluar dari sistem? Anda harus masuk kembali dengan username dan password dinas untuk mengakses logbook satwa liar.
    </p>

    <!-- Action Buttons -->
    <div class="flex items-center gap-3">
      <button type="button" 
              onclick="closeLogoutModal()" 
              class="flex-1 py-2.5 px-4 rounded-xl text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-200/80 transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-400">
        Batal
      </button>

      <form id="logoutFormModal" action="{{ route('logout') }}" method="POST" class="flex-1 m-0">
        @csrf
        <button type="submit" 
                class="w-full py-2.5 px-4 rounded-xl text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 shadow-sm shadow-rose-600/30 transition-all active:scale-[0.98] cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500">
          Ya, Keluar
        </button>
      </form>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
  document.getElementById('tampilkanPassword').addEventListener('change', function () {
    document.querySelectorAll('input[name^="password_"]').forEach((input) => {
      input.type = this.checked ? 'text' : 'password';
    });
  });

  function openLogoutModal() {
    const modal = document.getElementById('modalLogoutConfirm');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.body.classList.add('overflow-hidden');
  }

  function closeLogoutModal() {
    const modal = document.getElementById('modalLogoutConfirm');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    document.body.classList.remove('overflow-hidden');
  }

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !document.getElementById('modalLogoutConfirm').classList.contains('hidden')) {
      closeLogoutModal();
    }
  });
</script>
@endsection
