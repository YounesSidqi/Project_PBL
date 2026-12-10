@extends('layouts.app', [
  'title' => 'Ubah Password - SIM-PKL JTIK PNJ',
  'pageTitle' => 'Ubah Password',
  'breadcrumbParent' => 'Akun Saya',
  'activePage' => 'change_password'
])

@section('content')
<div class="max-w-xl mx-auto space-y-5">
  <div class="flex items-center justify-between gap-3">
    <h1 class="text-xl font-extrabold font-heading text-slate-900">Ubah Password</h1>
    <a href="{{ route('dashboard') }}" class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 font-bold text-xs inline-flex items-center gap-1.5 shadow-sm transition-colors">
      <span class="material-symbols-outlined text-[16px]">arrow_back</span>
      <span>Kembali</span>
    </a>
  </div>

  <!-- Info Akun -->
  <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm flex items-center gap-3.5">
    <div class="w-11 h-11 rounded-xl bg-gradient-to-tr from-[#0056B3] to-[#02796B] text-white flex items-center justify-center font-bold text-sm shrink-0">
      {{ strtoupper(substr($user->name, 0, 2)) }}
    </div>
    <div class="min-w-0">
      <div class="text-sm font-bold text-slate-900 truncate">{{ $user->name }}</div>
      <div class="text-xs text-slate-500 font-mono truncate">{{ $user->identifier ?: '-' }} • {{ $user->email }}</div>
    </div>
  </div>

  <!-- Form Ubah Password -->
  <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-card">
    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
      @csrf
      @method('PUT')

      <div>
        <label for="current_password" class="block text-xs font-bold text-slate-700 mb-1.5">
          Password Saat Ini <span class="text-rose-500">*</span>
        </label>
        <div class="relative">
          <input type="password" id="current_password" name="current_password" required autocomplete="current-password"
                 placeholder="Masukkan password saat ini"
                 class="w-full h-10 pl-3.5 pr-10 rounded-xl border {{ $errors->has('current_password') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300 bg-slate-50/60 focus:bg-white' }} text-xs focus:border-[#0056B3] focus:ring-2 focus:ring-[#0056B3]/15 focus:outline-none transition-all">
          <button type="button" onclick="togglePasswordVisibility('current_password', this)" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-1" aria-label="Tampilkan password">
            <span class="material-symbols-outlined text-[18px]">visibility</span>
          </button>
        </div>
        @error('current_password')
          <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
        @enderror
      </div>

      <div>
        <label for="new_password" class="block text-xs font-bold text-slate-700 mb-1.5">
          Password Baru <span class="text-rose-500">*</span>
        </label>
        <div class="relative">
          <input type="password" id="new_password" name="password" required minlength="8" autocomplete="new-password"
                 placeholder="Minimal 8 karakter"
                 class="w-full h-10 pl-3.5 pr-10 rounded-xl border {{ $errors->has('password') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300 bg-slate-50/60 focus:bg-white' }} text-xs focus:border-[#0056B3] focus:ring-2 focus:ring-[#0056B3]/15 focus:outline-none transition-all">
          <button type="button" onclick="togglePasswordVisibility('new_password', this)" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-1" aria-label="Tampilkan password">
            <span class="material-symbols-outlined text-[18px]">visibility</span>
          </button>
        </div>
        @error('password')
          <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
        @enderror
      </div>

      <div>
        <label for="password_confirmation" class="block text-xs font-bold text-slate-700 mb-1.5">
          Konfirmasi Password Baru <span class="text-rose-500">*</span>
        </label>
        <div class="relative">
          <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password"
                 placeholder="Ulangi password baru"
                 class="w-full h-10 pl-3.5 pr-10 rounded-xl border {{ $errors->has('password_confirmation') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300 bg-slate-50/60 focus:bg-white' }} text-xs focus:border-[#0056B3] focus:ring-2 focus:ring-[#0056B3]/15 focus:outline-none transition-all">
          <button type="button" onclick="togglePasswordVisibility('password_confirmation', this)" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-1" aria-label="Tampilkan password">
            <span class="material-symbols-outlined text-[18px]">visibility</span>
          </button>
        </div>
        @error('password_confirmation')
          <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
        @enderror
      </div>

      <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
        <a href="{{ route('dashboard') }}" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100 transition-colors">
          Batal
        </a>
        <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#0056B3] hover:bg-[#00428A] text-white font-bold text-xs inline-flex items-center gap-1.5 shadow-sm transition-colors">
          <span class="material-symbols-outlined text-[16px]">lock_reset</span>
          <span>Simpan Password</span>
        </button>
      </div>
    </form>
  </div>
</div>
@endsection

@push('scripts')
<script>
  function togglePasswordVisibility(inputId, btn) {
    const input = document.getElementById(inputId);
    const icon = btn.querySelector('.material-symbols-outlined');
    if (!input || !icon) return;

    const isPassword = input.type === 'password';
    input.type = isPassword ? 'text' : 'password';
    icon.textContent = isPassword ? 'visibility_off' : 'visibility';
  }
</script>
@endpush
