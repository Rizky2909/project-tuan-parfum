@extends('layouts.app')

@section('title', 'Profil Saya – Tuan Parfum')

@section('content')
<div class="space-y-8 pb-16">

  <div class="reveal-on-scroll border-b border-white/10 pb-4">
    <h1 class="font-serif text-3xl font-bold text-white tracking-wide">Profil Pelanggan</h1>
    <p class="text-xs text-[#A0AAB9] uppercase tracking-[0.14em] mt-1">Kelola informasi akun dan alamat pengantaran utama wewangian Anda</p>
  </div>

  <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

    <!-- Navigasi Profil (Kiri) -->
    <div class="lg:col-span-4 space-y-4 reveal-on-scroll">
      <div class="card-luxury p-6 text-center space-y-4 rounded-sm bg-[#101623] border border-white/10">
        <div class="w-16 h-16 rounded-sm border border-[#C9A227] mx-auto bg-[#131824] flex items-center justify-center text-[#C9A227] font-serif text-2xl font-bold">
          {{ strtoupper(substr(Auth::user()->name ?? 'P', 0, 2)) }}
        </div>
        <div>
          <h2 class="font-semibold text-white text-base">{{ Auth::user()->name }}</h2>
          <p class="text-xs text-[#A0AAB9]">{{ Auth::user()->email }}</p>
          <span class="inline-block mt-2 px-2.5 py-0.5 bg-[#C9A227]/10 border border-[#C9A227]/30 text-[#C9A227] text-[10px] font-semibold uppercase tracking-wider rounded-sm">
            Akun {{ ucfirst(Auth::user()->role) }} Aktif
          </span>
        </div>
      </div>

      <div class="card-luxury p-2 space-y-1 text-xs font-semibold uppercase tracking-wider rounded-sm bg-[#101623] border border-white/10">
        <a href="{{ route('profil') }}" class="flex items-center gap-3 px-4 py-2.5 rounded-sm bg-[#C9A227] text-[#0A0E17]">
          <i class="bi bi-person-badge"></i> Data Pribadi
        </a>
        <a href="{{ route('alamat.index') }}" class="flex items-center gap-3 px-4 py-2.5 rounded-sm text-[#A0AAB9] hover:bg-white/5 hover:text-white transition-colors">
          <i class="bi bi-geo-alt"></i> Buku Alamat
        </a>
        <a href="{{ route('pesanan') }}" class="flex items-center gap-3 px-4 py-2.5 rounded-sm text-[#A0AAB9] hover:bg-white/5 hover:text-white transition-colors">
          <i class="bi bi-bag-check"></i> Riwayat Pesanan
        </a>
      </div>
    </div>

    <!-- Form Data Pribadi (Kanan) -->
    <div class="lg:col-span-8 space-y-6 reveal-on-scroll">
      <div class="card-luxury p-6 sm:p-8 space-y-6 rounded-sm bg-[#101623] border border-white/10">
        <h2 class="font-serif text-xl font-bold text-white tracking-wide border-b border-white/10 pb-3">
          Informasi Akun
        </h2>

        <form action="{{ route('profil.update') }}" method="POST" class="space-y-5">
          @csrf

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-semibold uppercase tracking-[0.12em] text-[#A0AAB9] mb-1.5">
                Nama Lengkap
              </label>
              <input type="text" name="name" value="{{ old('name', Auth::user()->name) }}" required
                     class="w-full bg-[#161E2E] border border-white/10 rounded-sm px-4 py-2.5 text-sm text-white focus:outline-none focus:border-[#C9A227]">
              @error('name')
                <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
              @enderror
            </div>

            <div>
              <label class="block text-xs font-semibold uppercase tracking-[0.12em] text-[#A0AAB9] mb-1.5">
                Alamat Email
              </label>
              <input type="email" name="email" value="{{ old('email', Auth::user()->email) }}" required
                     class="w-full bg-[#161E2E] border border-white/10 rounded-sm px-4 py-2.5 text-sm text-white focus:outline-none focus:border-[#C9A227]">
              @error('email')
                <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
              @enderror
            </div>
          </div>

          <div class="flex items-center gap-3 pt-4 border-t border-white/10">
            <button type="submit"
                    class="btn-gold px-6 py-2.5 rounded-sm text-xs font-semibold uppercase tracking-wider">
              Simpan Perubahan
            </button>
            <a href="{{ route('alamat.index') }}"
               class="px-5 py-2.5 rounded-sm border border-white/10 text-xs font-semibold uppercase tracking-wider text-[#A0AAB9] hover:text-white transition-colors">
              Kelola Buku Alamat &rarr;
            </a>
          </div>
        </form>
      </div>

      <!-- Form Ubah Password -->
      <div class="card-luxury p-6 sm:p-8 space-y-6 rounded-sm bg-[#101623] border border-white/10">
        <div class="flex items-center justify-between border-b border-white/10 pb-3">
          <div>
            <h2 class="font-serif text-xl font-bold text-white tracking-wide">
              Ubah Password
            </h2>
            <p class="text-[11px] text-[#A0AAB9] mt-0.5">
              Perbarui kata sandi akun Anda secara berkala untuk keamanan tambahan
            </p>
          </div>
          <i class="bi bi-shield-lock text-[#C9A227] text-lg"></i>
        </div>

        <form action="{{ route('profil.password') }}" method="POST" class="space-y-5">
          @csrf
          @method('PUT')

          <div>
            <label for="current_password" class="block text-xs font-semibold uppercase tracking-[0.12em] text-[#A0AAB9] mb-1.5">
              Password Lama
            </label>
            <div class="relative">
              <input type="password" id="current_password" name="current_password" required autocomplete="current-password"
                     placeholder="Masukkan password lama Anda"
                     class="w-full bg-[#161E2E] border {{ $errors->has('current_password') ? 'border-rose-500/60' : 'border-white/10' }} rounded-sm pl-4 pr-11 py-2.5 text-sm text-white placeholder-[#6E7889] focus:outline-none focus:border-[#C9A227]">
              <button type="button" data-toggle-password="current_password" aria-label="Tampilkan password lama"
                      class="absolute right-3 top-1/2 -translate-y-1/2 text-[#9AA3B2] hover:text-[#C9A227] cursor-pointer">
                <i class="bi bi-eye"></i>
              </button>
            </div>
            @error('current_password')
              <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
            @enderror
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label for="new_password" class="block text-xs font-semibold uppercase tracking-[0.12em] text-[#A0AAB9] mb-1.5">
                Password Baru
              </label>
              <div class="relative">
                <input type="password" id="new_password" name="password" required minlength="8" autocomplete="new-password"
                       placeholder="Minimal 8 karakter"
                       class="w-full bg-[#161E2E] border {{ $errors->has('password') ? 'border-rose-500/60' : 'border-white/10' }} rounded-sm pl-4 pr-11 py-2.5 text-sm text-white placeholder-[#6E7889] focus:outline-none focus:border-[#C9A227]">
                <button type="button" data-toggle-password="new_password" aria-label="Tampilkan password baru"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-[#9AA3B2] hover:text-[#C9A227] cursor-pointer">
                  <i class="bi bi-eye"></i>
                </button>
              </div>
              @error('password')
                <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
              @enderror
            </div>

            <div>
              <label for="new_password_confirmation" class="block text-xs font-semibold uppercase tracking-[0.12em] text-[#A0AAB9] mb-1.5">
                Konfirmasi Password Baru
              </label>
              <div class="relative">
                <input type="password" id="new_password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password"
                       placeholder="Ulangi password baru"
                       class="w-full bg-[#161E2E] border border-white/10 rounded-sm pl-4 pr-11 py-2.5 text-sm text-white placeholder-[#6E7889] focus:outline-none focus:border-[#C9A227]">
                <button type="button" data-toggle-password="new_password_confirmation" aria-label="Tampilkan konfirmasi password baru"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-[#9AA3B2] hover:text-[#C9A227] cursor-pointer">
                  <i class="bi bi-eye"></i>
                </button>
              </div>
            </div>
          </div>

          <div class="flex items-center gap-3 pt-4 border-t border-white/10">
            <button type="submit"
                    class="btn-gold px-6 py-2.5 rounded-sm text-xs font-semibold uppercase tracking-wider cursor-pointer">
              Perbarui Password
            </button>
          </div>
        </form>
      </div>

      <!-- Ringkasan Alamat Pengiriman Utama -->
      @php
        $primaryAddress = $addresses->firstWhere('is_default', true) ?? $addresses->first();
      @endphp
      <div class="card-luxury p-6 sm:p-8 space-y-4 rounded-sm bg-[#101623] border border-white/10">
        <div class="flex items-center justify-between border-b border-white/10 pb-3">
          <h2 class="font-serif text-xl font-bold text-white tracking-wide">
            Alamat Pengiriman Utama
          </h2>
          <a href="{{ route('alamat.index') }}" class="text-xs text-[#C9A227] hover:underline uppercase tracking-wider font-semibold">
            {{ $primaryAddress ? 'Kelola Alamat' : '+ Tambah Alamat' }}
          </a>
        </div>

        @if($primaryAddress)
          <div class="text-xs space-y-1.5">
            <div class="flex items-center gap-2">
              <span class="font-bold text-white text-sm">{{ $primaryAddress->nama_penerima }}</span>
              <span class="px-2 py-0.5 bg-[#C9A227]/15 border border-[#C9A227]/30 text-[#C9A227] text-[10px] uppercase font-semibold rounded-sm">
                {{ $primaryAddress->label }}
              </span>
            </div>
            <p class="text-[#9AA3B2] font-mono">{{ $primaryAddress->no_hp }}</p>
            <p class="text-[#E6E9EF] leading-relaxed">{{ $primaryAddress->formatted_full }}</p>
            <p class="text-[#C9A227] font-semibold tabular-nums pt-1">
              Perkiraan jarak dari toko: {{ $primaryAddress->estimated_jarak_km }} km (Ongkir: Rp {{ number_format($primaryAddress->estimated_ongkir, 0, ',', '.') }})
            </p>
          </div>
        @else
          <div class="p-4 rounded-sm bg-amber-500/10 border border-amber-500/30 text-xs text-amber-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <span>Alamat di profil Anda masih kosong. Tambahkan alamat untuk pengantaran kurir toko (Rp {{ number_format(\App\Models\Address::SHIPPING_RATE_PER_KM, 0, ',', '.') }}/km).</span>
            <a href="{{ route('alamat.index') }}" class="btn-gold px-4 py-2 rounded-sm text-[11px] uppercase tracking-wider whitespace-nowrap">
              Isi Alamat Sekarang
            </a>
          </div>
        @endif
      </div>
    </div>

  </div>

</div>

<script>
  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const input = document.getElementById(btn.dataset.togglePassword);
        const icon = btn.querySelector('i');
        if (!input || !icon) return;
        const isPassword = input.type === 'password';
        input.type = isPassword ? 'text' : 'password';
        icon.classList.toggle('bi-eye', !isPassword);
        icon.classList.toggle('bi-eye-slash', isPassword);
      });
    });
  });
</script>
@endsection
