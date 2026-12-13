@extends('layouts.app')

@section('title', 'Alamat & Pengiriman – Tuan Parfum')

@section('content')
<div class="space-y-8 pb-16">

  <!-- Stepper Alur Transaksi -->
  <div class="reveal-on-scroll card-luxury p-4 rounded-sm bg-[#101623] border border-white/10">
    <div class="grid grid-cols-3 text-center text-xs font-semibold uppercase tracking-wider">
      <a href="{{ route('keranjang') }}" class="flex flex-col sm:flex-row items-center justify-center gap-2 text-[#34D399] pb-2 sm:pb-0 hover:text-white transition-colors">
        <span class="w-6 h-6 rounded-sm bg-[#34D399]/20 border border-[#34D399]/40 text-[#34D399] flex items-center justify-center text-xs font-bold">✓</span>
        <span>1. Keranjang</span>
      </a>
      <div class="flex flex-col sm:flex-row items-center justify-center gap-2 text-[#C9A227] pb-2 sm:pb-0 border-b-2 sm:border-b-0 border-[#C9A227]">
        <span class="w-6 h-6 rounded-sm bg-[#C9A227] text-[#0A0E17] flex items-center justify-center text-xs font-bold">2</span>
        <span>2. Alamat &amp; Kirim</span>
      </div>
      <div class="flex flex-col sm:flex-row items-center justify-center gap-2 text-[#6E7889] pb-2 sm:pb-0">
        <span class="w-6 h-6 rounded-sm bg-white/5 border border-white/10 flex items-center justify-center text-xs">3</span>
        <span>3. Pembayaran</span>
      </div>
    </div>
  </div>

  <div class="reveal-on-scroll border-b border-white/10 pb-4">
    <h1 class="font-serif text-3xl font-bold text-white tracking-wide">Penyelesaian Pesanan</h1>
    <p class="text-xs text-[#A0AAB9] uppercase tracking-[0.14em] mt-1">Konfirmasi alamat, opsi pengiriman, dan metode pembayaran Anda</p>
  </div>

  @if($errors->any())
    <div class="p-4 rounded-sm bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs">
      <ul class="list-disc list-inside space-y-1">
        @foreach($errors->all() as $err)
          <li>{{ $err }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <div id="checkout-address-warning" class="hidden p-4 rounded-sm bg-amber-500/10 border border-amber-500/30 text-amber-200 text-xs">
    Silakan tambahkan atau pilih alamat pengiriman terlebih dahulu untuk metode Kurir Toko, atau pilih <strong>Ambil di Toko Fisik</strong> untuk gratis ongkir.
  </div>

  <form action="{{ route('checkout.process') }}" method="POST" id="checkout-form" class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
    @csrf

    <!-- Kolom Kiri: Form Alamat & Opsi Pengiriman (7 Kolom) -->
    <div class="lg:col-span-7 space-y-6 reveal-on-scroll">

      <!-- Step 1: Opsi Pengiriman -->
      <div class="card-luxury p-6 sm:p-7 space-y-5 rounded-sm bg-[#101623] border border-white/10">
        <div class="flex items-center gap-3 border-b border-white/10 pb-3">
          <i class="bi bi-truck text-[#C9A227] text-lg"></i>
          <h2 class="font-serif text-xl font-bold text-white">1. Metode Pengiriman</h2>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <!-- Kurir Toko (Padang) -->
          <label class="shipping-card relative flex flex-col justify-between p-4 rounded-sm bg-[#151B2C] border-2 border-[#C9A227] cursor-pointer hover:border-[#DFB942] transition-colors">
            <div class="space-y-1">
              <div class="flex items-center justify-between">
                <span class="text-sm font-bold text-white">Kurir Toko (Kota Padang)</span>
                <input type="radio" name="metode_pengiriman" value="kurir_toko" checked class="accent-[#C9A227] w-4 h-4" onchange="updateShipping(this.value)">
              </div>
              <p class="text-xs text-[#A0AAB9] leading-relaxed">
                Pengantaran langsung oleh kurir Tuan Parfum ke alamat Anda di wilayah Padang & sekitarnya.
              </p>
            </div>
            <div class="pt-3 mt-2 border-t border-white/5 flex items-baseline justify-between gap-2">
              <span class="text-[11px] text-[#9AA3B2] uppercase tracking-wider">Ongkir:</span>
              <span id="kurir-card-ongkir" class="text-xs font-semibold text-right tabular-nums {{ $defaultOngkir !== null ? 'text-[#C9A227]' : 'text-[#FBBF24]' }}">
                @if($defaultOngkir !== null)
                  Rp {{ number_format($defaultOngkir, 0, ',', '.') }} ({{ $selectedAddress->estimated_jarak_km }} km)
                @else
                  Rp {{ number_format($ratePerKm, 0, ',', '.') }}/km (Isi alamat)
                @endif
              </span>
            </div>
          </label>

          <!-- Ambil di Toko -->
          <label class="shipping-card relative flex flex-col justify-between p-4 rounded-sm bg-[#151B2C] border border-white/10 cursor-pointer hover:border-white/30 transition-colors">
            <div class="space-y-1">
              <div class="flex items-center justify-between">
                <span class="text-sm font-bold text-white">Ambil di Toko Fisik</span>
                <input type="radio" name="metode_pengiriman" value="ambil_di_toko" class="accent-[#C9A227] w-4 h-4" onchange="updateShipping(this.value)">
              </div>
              <p class="text-xs text-[#A0AAB9] leading-relaxed">
                Ambil langsung di Toko Tuan Parfum, Sungai Bangek, Balai Gadang, Koto Tangah.
              </p>
            </div>
            <div class="pt-3 mt-2 border-t border-white/5 flex items-baseline justify-between">
              <span class="text-[11px] text-[#9AA3B2] uppercase tracking-wider">Ongkir:</span>
              <span class="text-xs font-semibold text-[#34D399] tabular-nums">Rp 0 (Gratis)</span>
            </div>
          </label>
        </div>
      </div>

      <!-- Step 2: Alamat Pengiriman (Hanya aktif untuk Kurir Toko) -->
      <div id="section-alamat" class="card-luxury p-6 sm:p-7 space-y-5 rounded-sm bg-[#101623] border border-white/10">
        <div class="flex items-center justify-between border-b border-white/10 pb-3">
          <div class="flex items-center gap-3">
            <i class="bi bi-geo-alt text-[#C9A227] text-lg"></i>
            <h2 class="font-serif text-xl font-bold text-white">2. Alamat Tujuan Pengiriman</h2>
          </div>
          <button type="button" onclick="openAddressModal()" class="text-xs text-[#C9A227] hover:underline uppercase tracking-wider font-semibold inline-flex items-center gap-1">
            <i class="bi bi-plus-lg"></i> Tambah Alamat
          </button>
        </div>

        @if($addresses->isEmpty())
          <div class="p-6 text-center border border-dashed border-white/20 rounded-sm space-y-3 bg-[#151B2C]">
            <p class="text-xs text-[#A0AAB9]">Anda belum memiliki alamat tersimpan untuk pengantaran.</p>
            <button type="button" onclick="openAddressModal()" class="btn-gold px-5 py-2 text-xs uppercase tracking-wider inline-flex items-center gap-2">
              <i class="bi bi-plus-circle"></i> Tambah Alamat Pertama
            </button>
          </div>
        @else
          <div class="space-y-3">
            @foreach($addresses as $addr)
              <label class="address-card relative flex items-start gap-3 p-4 rounded-sm bg-[#151B2C] border {{ $addr->id === ($selectedAddress->id ?? null) ? 'border-[#C9A227]' : 'border-white/10' }} cursor-pointer hover:border-white/30 transition-colors">
                <input type="radio"
                       name="address_id"
                       value="{{ $addr->id }}"
                       data-jarak="{{ $addr->estimated_jarak_km }}"
                       data-ongkir="{{ $addr->estimated_ongkir }}"
                       onchange="updateShipping()"
                       {{ $addr->id === ($selectedAddress->id ?? null) ? 'checked' : '' }}
                       class="accent-[#C9A227] mt-1">
                <div class="flex-1 space-y-1 text-xs">
                  <div class="flex items-center gap-2">
                    <span class="font-bold text-white text-sm">{{ $addr->nama_penerima }}</span>
                    <span class="px-2 py-0.5 bg-white/5 border border-white/10 text-[#9AA3B2] text-[10px] uppercase font-medium rounded-sm">
                      {{ $addr->label }}
                    </span>
                    @if($addr->is_default)
                      <span class="px-2 py-0.5 bg-[#C9A227]/15 border border-[#C9A227]/30 text-[#C9A227] text-[10px] uppercase font-semibold rounded-sm">
                        Utama
                      </span>
                    @endif
                  </div>
                  <p class="text-[#9AA3B2] font-mono tabular-nums">{{ $addr->no_hp }}</p>
                  <p class="text-[#E6E9EF] leading-relaxed">{{ $addr->formatted_full }}</p>
                  <div class="flex flex-wrap items-center gap-2 pt-0.5">
                    <span class="text-[#C9A227] text-[11px] font-semibold tabular-nums">
                      Perkiraan jarak: {{ $addr->estimated_jarak_km }} km &bull; Ongkir: Rp {{ number_format($addr->estimated_ongkir, 0, ',', '.') }}
                    </span>
                    @if($addr->has_pinned_map)
                      <a href="{{ $addr->maps_link }}" target="_blank" onclick="event.stopPropagation()"
                         class="text-[10px] px-1.5 py-0.5 rounded-sm bg-white/5 border border-white/15 text-[#34D399] hover:border-[#34D399] inline-flex items-center gap-1">
                        <i class="bi bi-pin-map"></i> Pin Maps
                      </a>
                    @endif
                  </div>
                </div>
              </label>
            @endforeach
          </div>
        @endif
      </div>

      <!-- Info Alamat Toko Fisik (Muncul otomatis saat Ambil di Toko) -->
      <div id="section-toko-fisik" class="hidden card-luxury p-6 rounded-sm bg-[#151B2C] border border-[#C9A227]/30 space-y-3">
        <div class="flex items-center gap-2 text-sm font-bold text-white">
          <i class="bi bi-shop text-[#C9A227]"></i>
          <span>Lokasi Pengambilan: Toko Fisik Tuan Parfum</span>
        </div>
        <p class="text-xs text-[#E6E9EF] leading-relaxed">
          Jl. Raya Sungai Bangek, RT 02 / RW 05, Kelurahan Balai Gadang, Kecamatan Koto Tangah, Kota Padang, Sumatera Barat 25175.
        </p>
        <p class="text-[11px] text-[#A0AAB9]">
          * Jam Operasional: Setiap hari 09:00 – 21:00 WIB. Tunjukkan kode order kepada staf kami saat pengambilan.
        </p>
      </div>

      <!-- Step 3: Metode Pembayaran -->
      <div class="card-luxury p-6 sm:p-7 space-y-5 rounded-sm bg-[#101623] border border-white/10">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-white/10 pb-3">
          <div class="flex items-center gap-3">
            <i class="bi bi-credit-card text-[#C9A227] text-lg"></i>
            <h2 class="font-serif text-xl font-bold text-white">3. Metode Pembayaran</h2>
          </div>
          <span class="px-2.5 py-1 rounded-sm bg-[#C9A227]/10 border border-[#C9A227]/30 text-[#C9A227] text-[10px] font-semibold uppercase tracking-wider">
            Verifikasi Otomatis (Sandbox)
          </span>
        </div>

        @php
          $oldMethod = old('metode_pembayaran', 'bank_va');
          $oldChannel = old('payment_channel', 'bca_va');
        @endphp
        <input type="hidden" name="payment_channel" id="payment_channel_input" value="{{ $oldChannel }}">

        <div class="space-y-3" id="payment-methods-group">
          <!-- 1. Bank Virtual Account -->
          <div class="payment-option-card rounded-sm bg-[#151B2C] border {{ $oldMethod === 'bank_va' ? 'border-2 border-[#C9A227]' : 'border border-white/10' }} transition-colors" data-method-card="bank_va">
            <label class="flex items-start gap-3 p-4 cursor-pointer">
              <input type="radio" name="metode_pembayaran" value="bank_va" {{ $oldMethod === 'bank_va' ? 'checked' : '' }}
                     onchange="selectPaymentMethod('bank_va')" class="accent-[#C9A227] mt-1 w-4 h-4">
              <div class="flex-1">
                <div class="flex flex-wrap items-center justify-between gap-2">
                  <span class="text-sm font-bold text-white">Transfer Bank Otomatis (Virtual Account)</span>
                  <span class="text-[10px] px-2 py-0.5 rounded-sm bg-[#34D399]/10 border border-[#34D399]/30 text-[#34D399] font-semibold uppercase">Instan</span>
                </div>
                <p class="text-xs text-[#A0AAB9] mt-0.5">
                  Dapatkan nomor Virtual Account unik. Pembayaran terkonfirmasi otomatis tanpa upload bukti transfer.
                </p>
              </div>
            </label>
            <div class="px-4 pb-4 pt-1 pl-11 {{ $oldMethod === 'bank_va' ? '' : 'hidden' }}" data-channel-panel="bank_va">
              <span class="text-[10px] uppercase tracking-wider text-[#9AA3B2] block mb-2">Pilih Bank Virtual Account:</span>
              <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                @foreach(['bca_va' => 'BCA VA', 'bni_va' => 'BNI VA', 'bri_va' => 'BRI VA', 'mandiri_va' => 'Mandiri VA'] as $chKey => $chLabel)
                  <button type="button"
                          data-channel-btn="{{ $chKey }}"
                          data-parent-method="bank_va"
                          onclick="selectPaymentChannel('bank_va', '{{ $chKey }}')"
                          class="px-3 py-2 rounded-sm text-xs font-semibold border transition-colors cursor-pointer {{ $oldMethod === 'bank_va' && $oldChannel === $chKey ? 'bg-[#C9A227] text-[#0A0E17] border-[#C9A227]' : 'bg-[#0A0E17] text-[#E6E9EF] border-white/15 hover:border-[#C9A227]/60' }}">
                    {{ $chLabel }}
                  </button>
                @endforeach
              </div>
            </div>
          </div>

          <!-- 2. Dompet Digital (E-Wallet) -->
          <div class="payment-option-card rounded-sm bg-[#151B2C] border {{ $oldMethod === 'ewallet' ? 'border-2 border-[#C9A227]' : 'border border-white/10' }} transition-colors" data-method-card="ewallet">
            <label class="flex items-start gap-3 p-4 cursor-pointer">
              <input type="radio" name="metode_pembayaran" value="ewallet" {{ $oldMethod === 'ewallet' ? 'checked' : '' }}
                     onchange="selectPaymentMethod('ewallet')" class="accent-[#C9A227] mt-1 w-4 h-4">
              <div class="flex-1">
                <div class="flex flex-wrap items-center justify-between gap-2">
                  <span class="text-sm font-bold text-white">Dompet Digital (E-Wallet)</span>
                  <span class="text-[10px] px-2 py-0.5 rounded-sm bg-[#34D399]/10 border border-[#34D399]/30 text-[#34D399] font-semibold uppercase">Otomatis</span>
                </div>
                <p class="text-xs text-[#A0AAB9] mt-0.5">
                  Bayar cepat menggunakan GoPay, OVO, DANA, atau ShopeePay dengan verifikasi otomatis via API Payment Gateway.
                </p>
              </div>
            </label>
            <div class="px-4 pb-4 pt-1 pl-11 {{ $oldMethod === 'ewallet' ? '' : 'hidden' }}" data-channel-panel="ewallet">
              <span class="text-[10px] uppercase tracking-wider text-[#9AA3B2] block mb-2">Pilih Dompet Digital:</span>
              <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                @foreach(['gopay' => 'GoPay', 'ovo' => 'OVO', 'dana' => 'DANA', 'shopeepay' => 'ShopeePay'] as $chKey => $chLabel)
                  <button type="button"
                          data-channel-btn="{{ $chKey }}"
                          data-parent-method="ewallet"
                          onclick="selectPaymentChannel('ewallet', '{{ $chKey }}')"
                          class="px-3 py-2 rounded-sm text-xs font-semibold border transition-colors cursor-pointer {{ $oldMethod === 'ewallet' && $oldChannel === $chKey ? 'bg-[#C9A227] text-[#0A0E17] border-[#C9A227]' : 'bg-[#0A0E17] text-[#E6E9EF] border-white/15 hover:border-[#C9A227]/60' }}">
                    {{ $chLabel }}
                  </button>
                @endforeach
              </div>
            </div>
          </div>

          <!-- 3. QRIS Otomatis -->
          <div class="payment-option-card rounded-sm bg-[#151B2C] border {{ $oldMethod === 'qris' ? 'border-2 border-[#C9A227]' : 'border border-white/10' }} transition-colors" data-method-card="qris">
            <label class="flex items-start gap-3 p-4 cursor-pointer">
              <input type="radio" name="metode_pembayaran" value="qris" {{ $oldMethod === 'qris' ? 'checked' : '' }}
                     onchange="selectPaymentMethod('qris')" class="accent-[#C9A227] mt-1 w-4 h-4">
              <div class="flex-1">
                <div class="flex flex-wrap items-center justify-between gap-2">
                  <span class="text-sm font-bold text-white">QRIS Otomatis (Semua Bank &amp; E-Wallet)</span>
                  <span class="text-[10px] px-2 py-0.5 rounded-sm bg-[#34D399]/10 border border-[#34D399]/30 text-[#34D399] font-semibold uppercase">Scan QR</span>
                </div>
                <p class="text-xs text-[#A0AAB9] mt-0.5">
                  Tampilkan kode QRIS dinamis sesuai nominal pesanan. Status pesanan langsung diproses begitu pembayaran sukses.
                </p>
              </div>
            </label>
          </div>

          <!-- 4. Bayar di Tempat (COD) -->
          <div class="payment-option-card rounded-sm bg-[#151B2C] border {{ $oldMethod === 'cod' ? 'border-2 border-[#C9A227]' : 'border border-white/10' }} transition-colors" data-method-card="cod">
            <label class="flex items-start gap-3 p-4 cursor-pointer">
              <input type="radio" name="metode_pembayaran" value="cod" {{ $oldMethod === 'cod' ? 'checked' : '' }}
                     onchange="selectPaymentMethod('cod')" class="accent-[#C9A227] mt-1 w-4 h-4">
              <div>
                <span class="text-sm font-bold text-white block">Bayar di Tempat (COD)</span>
                <p class="text-xs text-[#A0AAB9] mt-0.5">
                  Bayar tunai kepada kurir kami saat paket wewangian sampai di rumah Anda (Wilayah Kota Padang).
                </p>
              </div>
            </label>
          </div>
        </div>
      </div>

      <!-- Step 4: Catatan Pesanan -->
      <div class="card-luxury p-6 rounded-sm bg-[#101623] border border-white/10 space-y-3">
        <label class="block text-xs font-semibold uppercase tracking-[0.12em] text-[#A0AAB9]">
          4. Catatan untuk Penjual / Kurir (Opsional)
        </label>
        <textarea name="catatan_pembeli" rows="2"
                  placeholder="Contoh: Mohon dikemas rapi untuk kado, titip di satpam jika rumah kosong..."
                  class="w-full bg-[#151B2C] border border-white/10 rounded-sm px-4 py-2.5 text-xs text-white placeholder-[#6E7889] focus:outline-none focus:border-[#C9A227] transition-colors"></textarea>
      </div>

    </div>

    <!-- Kolom Kanan: Ringkasan & Tombol Buat Pesanan (5 Kolom Desktop) -->
    <div class="lg:col-span-5 reveal-on-scroll">
      <div class="card-luxury p-6 sm:p-7 space-y-6 sticky top-28 rounded-sm bg-[#101623] border border-white/10">
        <h3 class="font-serif text-xl font-bold text-white tracking-wide border-b border-white/10 pb-3">
          Rincian Pesanan
        </h3>

        <!-- Daftar Item Ringkas -->
        <div class="space-y-3 max-h-60 overflow-y-auto pr-1">
          @foreach($cartItems as $item)
            <div class="flex items-center justify-between text-xs text-[#E6E9EF] border-b border-white/5 pb-2">
              <div>
                <p class="font-medium text-white">{{ $item->parfum->nama }}</p>
                <p class="text-[11px] text-[#9AA3B2] tabular-nums">{{ $item->qty }} x {{ $item->parfum->harga_rupiah }}</p>
              </div>
              <span class="font-semibold tabular-nums text-[#C9A227]">{{ $item->subtotal_rupiah }}</span>
            </div>
          @endforeach
        </div>

        <!-- Perhitungan Ongkir & Total -->
        <div class="space-y-3 text-sm pt-2 border-t border-white/10">
          <div class="flex justify-between text-[#A0AAB9]">
            <span>Subtotal Produk:</span>
            <span class="text-white font-medium tabular-nums" id="display-subtotal" data-val="{{ $subtotal }}">
              Rp {{ number_format($subtotal, 0, ',', '.') }}
            </span>
          </div>

          <div class="flex justify-between text-[#A0AAB9]">
            <span>Biaya Pengiriman:</span>
            <span class="font-medium tabular-nums {{ $defaultOngkir !== null ? 'text-white' : 'text-[#FBBF24]' }}" id="display-ongkir">
              @if($defaultOngkir !== null)
                Rp {{ number_format($defaultOngkir, 0, ',', '.') }} ({{ $selectedAddress->estimated_jarak_km }} km)
              @else
                Belum ada alamat
              @endif
            </span>
          </div>

          <div class="border-t border-white/10 pt-4 flex justify-between items-baseline">
            <div>
              <span class="text-xs font-semibold uppercase tracking-wider text-white block">Total Tagihan:</span>
              <span id="display-total-note" class="text-[10px] text-[#FBBF24] {{ $defaultOngkir === null ? '' : 'hidden' }}">
                Belum termasuk ongkir (Rp {{ number_format($ratePerKm, 0, ',', '.') }}/km)
              </span>
            </div>
            <span class="font-semibold text-2xl text-[#C9A227] tabular-nums" id="display-total">
              Rp {{ number_format($defaultTotal, 0, ',', '.') }}
            </span>
          </div>
        </div>

        <button type="submit" id="btn-submit-order"
                class="btn-gold w-full h-12 rounded-sm text-xs font-semibold uppercase tracking-wider flex items-center justify-center gap-2 shadow-lg">
          <i class="bi bi-lock-fill"></i> Buat Pesanan Sekarang
        </button>

        <p class="text-center text-[11px] text-[#6E7889] leading-relaxed">
          Dengan membuat pesanan, Anda menyetujui transaksi wewangian resmi di Tuan Parfum Padang.
        </p>
      </div>
    </div>

  </form>
</div>

<!-- Modal Tambah Alamat Baru -->
<div id="address-modal" class="fixed inset-0 z-50 hidden bg-black/80 backdrop-blur-sm flex items-center justify-center p-4">
  <div class="card-luxury p-6 sm:p-8 rounded-sm bg-[#101623] border border-white/20 w-full max-w-lg max-h-[90vh] overflow-y-auto space-y-5 animate-subtle-in">
    <div class="flex items-center justify-between border-b border-white/10 pb-3">
      <h3 class="font-serif text-lg font-bold text-white">Tambah Alamat Baru</h3>
      <button type="button" onclick="closeAddressModal()" class="text-[#A0AAB9] hover:text-white text-lg">&times;</button>
    </div>

    <form action="{{ route('alamat.store') }}" method="POST" class="space-y-4 text-xs">
      @csrf
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block font-semibold uppercase tracking-wider text-[#A0AAB9] mb-1">Label Alamat</label>
          <input type="text" name="label" required placeholder="Rumah / Kantor" class="w-full bg-[#151B2C] border border-white/10 rounded-sm px-3 py-2 text-white focus:outline-none focus:border-[#C9A227]">
        </div>
        <div>
          <label class="block font-semibold uppercase tracking-wider text-[#A0AAB9] mb-1">Nama Penerima</label>
          <input type="text" name="nama_penerima" required value="{{ Auth::user()->name }}" class="w-full bg-[#151B2C] border border-white/10 rounded-sm px-3 py-2 text-white focus:outline-none focus:border-[#C9A227]">
        </div>
      </div>

      <div>
        <label class="block font-semibold uppercase tracking-wider text-[#A0AAB9] mb-1">Nomor WhatsApp / HP Aktif</label>
        <input type="text" name="no_hp" required placeholder="081234567890" class="w-full bg-[#151B2C] border border-white/10 rounded-sm px-3 py-2 text-white focus:outline-none focus:border-[#C9A227]">
      </div>

      <div>
        <label class="block font-semibold uppercase tracking-wider text-[#A0AAB9] mb-1">Alamat Lengkap</label>
        <textarea name="alamat_lengkap" rows="2" required placeholder="Nama jalan, nomor rumah, RT/RW..." class="w-full bg-[#151B2C] border border-white/10 rounded-sm px-3 py-2 text-white focus:outline-none focus:border-[#C9A227]"></textarea>
      </div>

      @include('partials.address-distance-fields')

      <label class="flex items-center gap-2 pt-1 cursor-pointer">
        <input type="checkbox" name="is_default" value="1" checked class="accent-[#C9A227]">
        <span class="text-[#A0AAB9]">Jadikan sebagai alamat pengantaran utama</span>
      </label>

      <div class="flex items-center justify-end gap-3 pt-3 border-t border-white/10">
        <button type="button" onclick="closeAddressModal()" class="px-4 py-2 rounded-sm border border-white/10 text-[#A0AAB9] hover:text-white uppercase tracking-wider">
          Batal
        </button>
        <button type="submit" class="btn-gold px-5 py-2 rounded-sm uppercase tracking-wider font-semibold">
          Simpan Alamat
        </button>
      </div>
    </form>
  </div>
</div>

<script>
  function getSelectedMethod() {
    const checked = document.querySelector('input[name="metode_pengiriman"]:checked');
    return checked ? checked.value : 'kurir_toko';
  }

  function getSelectedAddressRadio() {
    return document.querySelector('input[name="address_id"]:checked');
  }

  function updateShipping(methodOverride) {
    const method = methodOverride || getSelectedMethod();
    const subtotal = parseInt(document.getElementById('display-subtotal').getAttribute('data-val'), 10);
    const sectionAlamat = document.getElementById('section-alamat');
    const sectionToko = document.getElementById('section-toko-fisik');
    const displayOngkir = document.getElementById('display-ongkir');
    const displayTotal = document.getElementById('display-total');
    const displayTotalNote = document.getElementById('display-total-note');
    const kurirCardOngkir = document.getElementById('kurir-card-ongkir');
    const addrWarning = document.getElementById('checkout-address-warning');

    if (addrWarning) addrWarning.classList.add('hidden');

    let ongkir = 0;

    if (method === 'ambil_di_toko') {
      ongkir = 0;
      sectionAlamat.classList.add('hidden');
      sectionToko.classList.remove('hidden');
      displayOngkir.innerText = 'Gratis (Ambil di Toko)';
      displayOngkir.className = 'font-medium tabular-nums text-[#34D399]';
      if (displayTotalNote) displayTotalNote.classList.add('hidden');
    } else {
      sectionAlamat.classList.remove('hidden');
      sectionToko.classList.add('hidden');

      const addrRadio = getSelectedAddressRadio();
      if (!addrRadio) {
        ongkir = 0;
        displayOngkir.innerText = 'Belum ada alamat';
        displayOngkir.className = 'font-medium tabular-nums text-[#FBBF24]';
        if (displayTotalNote) displayTotalNote.classList.remove('hidden');
        if (kurirCardOngkir) {
          kurirCardOngkir.innerText = 'Rp {{ number_format($ratePerKm, 0, ",", ".") }}/km (Isi alamat)';
          kurirCardOngkir.className = 'text-xs font-semibold text-right tabular-nums text-[#FBBF24]';
        }
      } else {
        const jarak = parseInt(addrRadio.getAttribute('data-jarak') || '1', 10);
        ongkir = parseInt(addrRadio.getAttribute('data-ongkir') || '{{ $ratePerKm }}', 10);
        const ongkirText = 'Rp ' + ongkir.toLocaleString('id-ID') + ' (' + jarak + ' km)';
        displayOngkir.innerText = ongkirText;
        displayOngkir.className = 'font-medium tabular-nums text-white';
        if (displayTotalNote) displayTotalNote.classList.add('hidden');
        if (kurirCardOngkir) {
          kurirCardOngkir.innerText = ongkirText;
          kurirCardOngkir.className = 'text-xs font-semibold text-right tabular-nums text-[#C9A227]';
        }
      }
    }

    const total = subtotal + ongkir;
    displayTotal.innerText = 'Rp ' + total.toLocaleString('id-ID');
  }

  function openAddressModal() {
    document.getElementById('address-modal').classList.remove('hidden');
  }

  function closeAddressModal() {
    document.getElementById('address-modal').classList.add('hidden');
  }

  // Validasi alamat & anti double submit
  document.getElementById('checkout-form').addEventListener('submit', function(e) {
    if (getSelectedMethod() === 'kurir_toko' && !getSelectedAddressRadio()) {
      e.preventDefault();
      const addrWarning = document.getElementById('checkout-address-warning');
      if (addrWarning) addrWarning.classList.remove('hidden');
      document.getElementById('section-alamat').scrollIntoView({ behavior: 'smooth', block: 'center' });
      return;
    }

    const btn = document.getElementById('btn-submit-order');
    btn.disabled = true;
    btn.innerHTML = '<span class="animate-spin inline-block mr-2">⟳</span> Memproses Pesanan...';
  });

  const DEFAULT_CHANNELS = {
    bank_va: 'bca_va',
    ewallet: 'gopay',
    qris: 'qris',
    cod: '',
  };

  function selectPaymentChannel(method, channel) {
    const channelInput = document.getElementById('payment_channel_input');
    if (channelInput) {
      channelInput.value = channel;
    }

    document.querySelectorAll('[data-channel-btn]').forEach((btn) => {
      const active = btn.dataset.parentMethod === method && btn.dataset.channelBtn === channel;
      btn.className = active
        ? 'px-3 py-2 rounded-sm text-xs font-semibold border transition-colors cursor-pointer bg-[#C9A227] text-[#0A0E17] border-[#C9A227]'
        : 'px-3 py-2 rounded-sm text-xs font-semibold border transition-colors cursor-pointer bg-[#0A0E17] text-[#E6E9EF] border-white/15 hover:border-[#C9A227]/60';
    });
  }

  function selectPaymentMethod(method) {
    document.querySelectorAll('[data-method-card]').forEach((card) => {
      const isSelected = card.dataset.methodCard === method;
      card.classList.toggle('border-2', isSelected);
      card.classList.toggle('border-[#C9A227]', isSelected);
      card.classList.toggle('border-white/10', !isSelected);
    });

    document.querySelectorAll('[data-channel-panel]').forEach((panel) => {
      panel.classList.toggle('hidden', panel.dataset.channelPanel !== method);
    });

    const channelInput = document.getElementById('payment_channel_input');
    const currentChannel = channelInput ? channelInput.value : '';
    const validForMethod = Array.from(document.querySelectorAll(`[data-parent-method="${method}"]`))
      .map((b) => b.dataset.channelBtn);

    if (method === 'bank_va' || method === 'ewallet') {
      const nextChannel = validForMethod.includes(currentChannel) ? currentChannel : DEFAULT_CHANNELS[method];
      selectPaymentChannel(method, nextChannel);
    } else if (channelInput) {
      channelInput.value = DEFAULT_CHANNELS[method] || '';
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    updateShipping();
    const checkedMethod = document.querySelector('input[name="metode_pembayaran"]:checked');
    if (checkedMethod) {
      selectPaymentMethod(checkedMethod.value);
    }
  });
</script>
@endsection
