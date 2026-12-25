@extends('layouts.app')

@section('title', ($parfum->nama ?? 'Detail Parfum') . ' – Tuan Parfum')

@section('content')
<div class="space-y-10 animate-subtle-in">

  <!-- Breadcrumbs Navigasi (R-24) -->
  <nav class="flex items-center gap-2 text-xs text-[#A0AAB9]">
    <a href="{{ route('beranda') }}" class="hover:text-white transition-colors">Beranda</a>
    <span>/</span>
    <a href="{{ route('katalog') }}" class="hover:text-white transition-colors">Katalog</a>
    <span>/</span>
    <span class="text-[#C9A227] font-medium">{{ $parfum->nama ?? ('Parfum #' . $id) }}</span>
  </nav>

  @if(!$parfum)
    <!-- Empty State jika ID tidak ditemukan (R-27) -->
    <div class="card-luxury p-12 text-center rounded-sm bg-[#101623] border border-white/10 space-y-4">
      <h2 class="font-serif text-2xl font-bold text-white">Parfum Tidak Ditemukan</h2>
      <p class="text-xs text-[#A0AAB9]">Produk wewangian yang Anda cari tidak tersedia dalam basis data inventaris.</p>
      <a href="{{ route('katalog') }}" class="btn-gold px-6 py-2.5 rounded-sm text-xs font-semibold uppercase tracking-wider inline-block">
        Kembali ke Katalog
      </a>
    </div>
  @else
    <!-- Layout 2 Kolom (Sesuai Dokumentasi 7.1) -->
    <div data-tp-detail-root class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">

      <!-- Kolom Kiri: Visual Showcase 3:4 Sticky (Galeri Multi-Foto Bisa Digulir) -->
      <div class="reveal-on-scroll lg:col-span-5 lg:sticky lg:top-24 space-y-4">
        @include('partials.product-photo-slider', [
            'parfum'  => $parfum,
            'variant' => 'detail',
        ])
      </div>

      <!-- Kolom Kanan: Rincian Produk, Profil Aroma & Pemesanan -->
      <div class="lg:col-span-7 space-y-6">

        <!-- Title & Category -->
        <div data-tp-detail-stagger>
          <span class="text-xs font-semibold uppercase tracking-[0.16em] text-[#C9A227] block mb-1">
            {{ $parfum->kategori }} • {{ $parfum->volume }} ml
          </span>
          <h1 class="font-serif text-3xl sm:text-4xl font-bold text-white tracking-wide">
            {{ $parfum->nama }}
          </h1>
        </div>

        <!-- Price & Stock Status Bar -->
        <div data-tp-detail-stagger class="flex flex-wrap items-center gap-4 py-4 border-y border-white/10">
          <div>
            <span class="text-[10px] uppercase tracking-wider text-[#6E7889] block">Harga Satuan</span>
            <span data-tp-price-countup data-price="{{ (int) $parfum->harga }}" class="font-semibold text-2xl sm:text-3xl text-[#C9A227] tabular-nums">
              {{ $parfum->harga_rupiah ?? ('Rp ' . number_format($parfum->harga, 0, ',', '.')) }}
            </span>
          </div>

          <div class="ml-auto">
            @if($parfum->stok > 5)
              <span class="px-3 py-1.5 bg-[#34D399]/10 border border-[#34D399]/30 text-[#34D399] text-xs font-medium rounded-sm">
                Stok Tersedia ({{ $parfum->stok }} Botol)
              </span>
            @elseif($parfum->stok > 0)
              <span class="px-3 py-1.5 bg-[#FBBF24]/10 border border-[#FBBF24]/30 text-[#FBBF24] text-xs font-medium rounded-sm">
                Stok Terbatas (Sisa {{ $parfum->stok }} Botol)
              </span>
            @else
              <span class="px-3 py-1.5 bg-[#F87171]/10 border border-[#F87171]/30 text-[#F87171] text-xs font-medium rounded-sm">
                Stok Habis
              </span>
            @endif
          </div>
        </div>

        <!-- Deskripsi Produk (hanya tampil jika diisi oleh admin) -->
        @if(!empty(trim($parfum->deskripsi ?? '')))
          <div data-tp-detail-stagger class="space-y-2">
            <h3 class="text-xs uppercase font-semibold tracking-wider text-white">Deskripsi Aroma</h3>
            <p class="text-sm leading-relaxed text-[#A0AAB9] font-light">
              {{ $parfum->deskripsi }}
            </p>
          </div>
        @endif

        <!-- Tombol Aksi Desktop -->
        <div class="space-y-3 pt-3">
          @if($parfum->stok > 0)
            @auth
              <form action="{{ route('keranjang.store') }}" method="POST" class="space-y-3">
                @csrf
                <input type="hidden" name="parfum_id" value="{{ $parfum->id }}">
                <div class="flex items-center gap-3">
                  <div class="inline-flex items-center border border-white/10 rounded-sm bg-[#161E2E] h-12">
                    <button type="button" onclick="let q = document.getElementById('detail-qty'); if(q.value > 1) q.value--;" class="px-3 py-2 text-white hover:text-[#C9A227] transition-colors">-</button>
                    <input type="number" id="detail-qty" name="qty" value="1" min="1" max="{{ $parfum->stok }}" class="w-12 bg-transparent text-center font-bold text-sm text-white tabular-nums border-none focus:outline-none">
                    <button type="button" onclick="let q = document.getElementById('detail-qty'); if(parseInt(q.value) < {{ $parfum->stok }}) q.value++;" class="px-3 py-2 text-white hover:text-[#C9A227] transition-colors">+</button>
                  </div>
                  <button type="submit" name="tambah_keranjang" value="1" class="flex-1 h-12 rounded-sm border border-[#C9A227]/60 hover:border-[#C9A227] text-[#C9A227] hover:bg-[#C9A227]/10 text-xs font-semibold uppercase tracking-wider flex items-center justify-center gap-2 transition-colors">
                    <i class="bi bi-cart-plus"></i> + Keranjang
                  </button>
                </div>
                <button type="submit" name="beli_sekarang" value="1" class="btn-gold w-full h-12 rounded-sm text-xs font-semibold uppercase tracking-wider flex items-center justify-center gap-2 shadow-md">
                  <i class="bi bi-bag-check-fill"></i> Pesan Langsung
                </button>
              </form>
            @else
              <a href="{{ route('login', ['pesan' => 1]) }}"
                 class="btn-gold w-full h-12 rounded-sm text-xs font-semibold uppercase tracking-wider flex items-center justify-center gap-2 shadow-md">
                <i class="bi bi-bag"></i> Masuk untuk Memesan
              </a>
            @endauth
          @else
            <button type="button" disabled
                    class="w-full h-12 rounded-sm text-xs font-semibold uppercase tracking-wider bg-white/5 text-[#6E7889] border border-white/5 cursor-not-allowed flex items-center justify-center">
              Produk Sedang Habis
            </button>
          @endif

          @guest
            <div class="p-3 bg-[#161E2E] border border-white/5 rounded-sm text-center">
              <p class="text-[11px] text-[#A0AAB9] font-light">
                Sebagai pengunjung, Anda akan diarahkan ke halaman login untuk melanjutkan pemesanan.
              </p>
            </div>
          @endguest

          <div>
            <a href="{{ route('katalog') }}" class="text-xs text-[#A0AAB9] hover:text-[#C9A227] transition-colors inline-flex items-center gap-1.5">
              <i class="bi bi-arrow-left"></i> Kembali ke Katalog
            </a>
          </div>
        </div>

      </div>

    </div>

    <!-- Sticky Bottom Action Bar Khusus Mobile (Dokumentasi 7.1) -->
    <div class="sm:hidden fixed bottom-0 left-0 right-0 z-40 bg-[#0A0E17]/95 backdrop-blur-md border-t border-white/10 p-3 px-4 flex items-center justify-between gap-4">
      <div>
        <span class="text-[10px] uppercase tracking-wider text-[#6E7889] block">Total</span>
        <span class="font-semibold text-lg text-[#C9A227] tabular-nums">
          {{ $parfum->harga_rupiah ?? ('Rp ' . number_format($parfum->harga, 0, ',', '.')) }}
        </span>
      </div>

      @if($parfum->stok > 0)
        @auth
          <form action="{{ route('keranjang.store') }}" method="POST" class="flex-1 max-w-[200px] m-0">
            @csrf
            <input type="hidden" name="parfum_id" value="{{ $parfum->id }}">
            <input type="hidden" name="beli_sekarang" value="1">
            <button type="submit" class="btn-gold w-full h-11 px-4 rounded-sm text-xs font-semibold uppercase tracking-wider flex items-center justify-center gap-2">
              Pesan Sekarang
            </button>
          </form>
        @else
          <a href="{{ route('login', ['pesan' => 1]) }}"
             class="btn-gold h-11 px-4 rounded-sm text-xs font-semibold uppercase tracking-wider flex items-center justify-center gap-2 flex-1 max-w-[200px]">
            Masuk & Pesan
          </a>
        @endauth
      @else
        <button disabled class="h-11 px-6 rounded-sm text-xs font-semibold uppercase tracking-wider bg-white/5 text-[#6E7889] flex items-center justify-center flex-1 max-w-[200px]">
          Habis
        </button>
      @endif
    </div>
  @endif

</div>
@endsection
