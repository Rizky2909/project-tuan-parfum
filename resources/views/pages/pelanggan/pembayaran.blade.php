@extends('layouts.app')

@section('title', 'Pembayaran Pesanan – ' . $order->kode_order)

@section('content')
<div class="space-y-8 animate-subtle-in pb-16">

  <!-- Stepper Alur Transaksi -->
  <div class="reveal-on-scroll card-luxury p-4 rounded-sm bg-[#101623] border border-white/10">
    <div class="grid grid-cols-3 text-center text-xs font-semibold uppercase tracking-wider">
      <div class="flex flex-col sm:flex-row items-center justify-center gap-2 text-[#34D399] pb-2 sm:pb-0">
        <span class="w-6 h-6 rounded-sm bg-[#34D399]/20 border border-[#34D399]/40 text-[#34D399] flex items-center justify-center text-xs font-bold">✓</span>
        <span>1. Keranjang</span>
      </div>
      <div class="flex flex-col sm:flex-row items-center justify-center gap-2 text-[#34D399] pb-2 sm:pb-0">
        <span class="w-6 h-6 rounded-sm bg-[#34D399]/20 border border-[#34D399]/40 text-[#34D399] flex items-center justify-center text-xs font-bold">✓</span>
        <span>2. Alamat &amp; Kirim</span>
      </div>
      <div class="flex flex-col sm:flex-row items-center justify-center gap-2 text-[#C9A227] pb-2 sm:pb-0 border-b-2 sm:border-b-0 border-[#C9A227]">
        <span class="w-6 h-6 rounded-sm bg-[#C9A227] text-[#0A0E17] flex items-center justify-center text-xs font-bold">3</span>
        <span>3. Pembayaran</span>
      </div>
    </div>
  </div>

  <!-- Header & Status -->
  <div class="reveal-on-scroll flex flex-wrap justify-between items-center gap-4 border-b border-white/10 pb-4">
    <div>
      <div class="flex flex-wrap items-center gap-3">
        <h1 class="font-serif text-2xl sm:text-3xl font-bold text-white tracking-wide">
          {{ $order->isAutomaticPayment() ? 'Pembayaran Otomatis' : 'Instruksi Pembayaran' }}
        </h1>
        <span class="font-mono text-sm text-[#C9A227] font-semibold">#{{ $order->kode_order }}</span>
        @if($order->isAutomaticPayment())
          <span class="px-2.5 py-0.5 rounded-sm bg-sky-500/10 border border-sky-500/30 text-sky-300 text-[10px] font-semibold uppercase tracking-wider">
            Mode Sandbox {{ $driver === 'midtrans' ? 'Midtrans' : 'Simulator API' }}
          </span>
        @endif
      </div>
      <p class="text-xs text-[#A0AAB9] uppercase tracking-[0.14em] mt-1">
        @if($order->isAutomaticPayment())
          Verifikasi otomatis via Payment Gateway tanpa perlu unggah foto bukti transfer
        @else
          Selesaikan transfer bank untuk memproses pesanan wewangian Anda
        @endif
      </p>
    </div>
    <div id="order-status-badge-wrap">
      <x-order-status-badge :status="$order->status" />
    </div>
  </div>

  @if(!empty($gatewayError))
    <div class="p-4 rounded-sm bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs flex items-start gap-3">
      <i class="bi bi-exclamation-octagon-fill text-base mt-0.5"></i>
      <div>
        <span class="font-bold uppercase tracking-wider block">Kendala Koneksi Gateway Sandbox</span>
        <p class="mt-0.5">{{ $gatewayError }}</p>
      </div>
    </div>
  @endif

  @if($order->isAutomaticPayment())
    {{-- =========================================================
         TAMPILAN PEMBAYARAN OTOMATIS (BANK VA / E-WALLET / QRIS)
         ========================================================= --}}
    @php
      $isPaid = $order->payment_status === 'paid' || in_array($order->status, ['diproses', 'dikirim', 'selesai'], true);
      $isCancelled = $order->status === 'dibatalkan';
      $qrisRaw = $order->payment_payload['qris_raw'] ?? $order->payment_reference ?? $order->kode_order;
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

      <!-- Kolom Kiri: Detail Tagihan & Channel Pembayaran -->
      <div class="lg:col-span-6 space-y-6 reveal-on-scroll">
        <div class="card-luxury p-6 sm:p-8 space-y-6 rounded-sm bg-[#101623] border border-white/10">
          <div class="flex items-center justify-between border-b border-white/10 pb-3">
            <h2 class="font-serif text-xl font-bold text-white tracking-wide">
              Rincian Tagihan
            </h2>
            <span class="text-xs font-semibold text-[#C9A227]">{{ $order->metode_pembayaran_label }}</span>
          </div>

          <!-- Total Tagihan -->
          <div class="p-4 rounded-sm bg-[#151B2C] border border-[#C9A227]/30 flex items-center justify-between gap-3">
            <div>
              <span class="text-[11px] uppercase tracking-wider text-[#9AA3B2] block">Total Pembayaran:</span>
              <span id="nominal-text" class="text-2xl sm:text-3xl font-bold text-[#C9A227] font-mono tabular-nums">
                {{ $order->total_harga_rupiah }}
              </span>
            </div>
            <button type="button" onclick="copyText('{{ $order->total_harga }}', 'btn-copy-nominal', 'Nominal')" id="btn-copy-nominal"
                    class="px-3.5 py-2 rounded-sm bg-[#C9A227]/10 hover:bg-[#C9A227]/20 border border-[#C9A227]/40 text-[#C9A227] text-xs font-semibold uppercase tracking-wider transition-colors inline-flex items-center gap-1.5 active:scale-95 cursor-pointer">
              <i class="bi bi-clipboard"></i>
              <span>Salin</span>
            </button>
          </div>

          @if($driver === 'simulator')
            @if($order->metode_pembayaran === 'bank_va')
              <!-- Nomor Virtual Account -->
              <div class="p-5 rounded-sm bg-[#151B2C] border border-white/10 space-y-4 text-xs text-[#E6E9EF]">
                <div class="flex items-center justify-between border-b border-white/10 pb-3">
                  <span class="text-[#9AA3B2] uppercase tracking-wider text-[11px]">Bank Tujuan:</span>
                  <span class="font-bold text-white text-sm">{{ $order->metode_pembayaran_label }}</span>
                </div>
                <div class="flex items-center justify-between gap-3 py-1">
                  <div>
                    <span class="text-[11px] uppercase tracking-wider text-[#9AA3B2] block">Nomor Virtual Account (Sandbox):</span>
                    <span id="va-number" class="text-white font-mono font-bold text-lg sm:text-xl tracking-wider">
                      {{ $order->payment_reference }}
                    </span>
                  </div>
                  <button type="button" onclick="copyText('{{ $order->payment_reference }}', 'btn-copy-va', 'No. VA')" id="btn-copy-va"
                          class="px-3.5 py-2 rounded-sm bg-[#C9A227]/10 hover:bg-[#C9A227]/20 border border-[#C9A227]/40 text-[#C9A227] text-xs font-semibold uppercase tracking-wider transition-colors inline-flex items-center gap-1.5 active:scale-95 cursor-pointer">
                    <i class="bi bi-clipboard"></i>
                    <span>Salin</span>
                  </button>
                </div>
                <div class="flex items-center justify-between border-t border-white/10 pt-3">
                  <span class="text-[#9AA3B2] uppercase tracking-wider text-[11px]">Atas Nama:</span>
                  <span class="font-medium text-white">Tuan Parfum Checkout</span>
                </div>
              </div>
            @elseif($order->metode_pembayaran === 'ewallet')
              <!-- Informasi Dompet Digital -->
              <div class="p-5 rounded-sm bg-[#151B2C] border border-white/10 space-y-4 text-xs text-[#E6E9EF]">
                <div class="flex items-center justify-between border-b border-white/10 pb-3">
                  <span class="text-[#9AA3B2] uppercase tracking-wider text-[11px]">Dompet Digital:</span>
                  <span class="font-bold text-white text-sm">{{ $order->metode_pembayaran_label }}</span>
                </div>
                <div class="flex items-center justify-between gap-3">
                  <div>
                    <span class="text-[11px] uppercase tracking-wider text-[#9AA3B2] block">ID Transaksi Sandbox:</span>
                    <span class="text-white font-mono font-bold text-sm tracking-wider">{{ $order->payment_reference }}</span>
                  </div>
                  <span class="px-2.5 py-1 rounded-sm bg-[#C9A227]/15 border border-[#C9A227]/40 text-[#C9A227] text-[10px] font-semibold uppercase">
                    Siap Bayar
                  </span>
                </div>
                <p class="text-[11px] text-[#A0AAB9] leading-relaxed border-t border-white/10 pt-3">
                  Pada mode demo, gunakan panel Simulator Sandbox di sebelah kanan untuk menyetujui pembayaran {{ $order->metode_pembayaran_label }} secara instan.
                </p>
              </div>
            @elseif($order->metode_pembayaran === 'qris')
              <!-- QRIS Dinamis -->
              <div class="p-5 rounded-sm bg-[#151B2C] border border-white/10 flex flex-col items-center text-center space-y-4">
                <div class="flex items-center justify-between w-full border-b border-white/10 pb-2.5 text-xs">
                  <span class="font-bold tracking-widest text-white uppercase">QRIS Dinamis</span>
                  <span class="font-mono text-[11px] text-[#C9A227]">{{ $order->payment_reference }}</span>
                </div>
                <div class="p-3 bg-white rounded-sm shadow-lg">
                  <div id="sandbox-qris-svg" data-qris="{{ $qrisRaw }}" class="w-44 h-44 flex items-center justify-center"></div>
                </div>
                <div class="text-[11px] text-[#A0AAB9] space-y-1">
                  <p class="text-white font-semibold">TUAN PARFUM HAUTE PARFUMERIE</p>
                  <p>Nominal otomatis terkunci: <strong class="text-[#C9A227]">{{ $order->total_harga_rupiah }}</strong></p>
                </div>
              </div>
            @endif
          @else
            <!-- Info Ringkas Midtrans Sandbox -->
            <div class="p-5 rounded-sm bg-[#151B2C] border border-white/10 space-y-3 text-xs text-[#E6E9EF]">
              <div class="flex items-center justify-between">
                <span class="text-[#9AA3B2] uppercase tracking-wider text-[11px]">Gateway:</span>
                <span class="font-bold text-white">Midtrans Snap (Sandbox)</span>
              </div>
              <div class="flex items-center justify-between">
                <span class="text-[#9AA3B2] uppercase tracking-wider text-[11px]">Metode Dipilih:</span>
                <span class="font-semibold text-[#C9A227]">{{ $order->metode_pembayaran_label }}</span>
              </div>
              <div class="flex items-center justify-between">
                <span class="text-[#9AA3B2] uppercase tracking-wider text-[11px]">Batas Waktu:</span>
                <span class="font-mono text-white">{{ $order->payment_expires_at ? $order->payment_expires_at->format('d M Y, H:i') : '-' }} WIB</span>
              </div>
            </div>
          @endif

          <!-- Batas Waktu & Status Live -->
          <div class="space-y-2 pt-2 border-t border-white/10 text-xs text-[#A0AAB9]">
            <div class="flex items-center justify-between">
              <span>Batas Waktu Pembayaran:</span>
              <span class="text-white font-mono">{{ $order->payment_expires_at ? $order->payment_expires_at->format('d M Y, H:i') : '-' }} WIB</span>
            </div>
            <div class="flex items-center justify-between">
              <span>Status Verifikasi Otomatis:</span>
              <span id="live-payment-status-text" class="font-semibold {{ $isPaid ? 'text-[#34D399]' : ($isCancelled ? 'text-rose-400' : 'text-amber-300') }}">
                {{ $isPaid ? 'Terverifikasi Otomatis (Lunas)' : ($isCancelled ? 'Kedaluwarsa / Dibatalkan' : 'Menunggu Pembayaran') }}
              </span>
            </div>
          </div>
        </div>
      </div>

      <!-- Kolom Kanan: Aksi Pembayaran Otomatis (Midtrans Snap / Simulator Webhook) -->
      <div class="lg:col-span-6 space-y-6 reveal-on-scroll">
        <div class="card-luxury p-6 sm:p-8 space-y-6 rounded-sm bg-[#101623] border border-white/10">
          <div class="flex items-center justify-between border-b border-white/10 pb-3">
            <h2 class="font-serif text-xl font-bold text-white tracking-wide">
              Verifikasi Otomatis Gateway
            </h2>
            @if(!$isPaid && !$isCancelled)
              <span class="inline-flex items-center gap-1.5 text-[11px] text-[#34D399]">
                <span class="w-2 h-2 rounded-full bg-[#34D399] animate-pulse"></span>
                <span>Listening Webhook</span>
              </span>
            @endif
          </div>

          @if($isPaid)
            <div id="payment-success-panel" class="space-y-4 text-center p-6 rounded-sm bg-emerald-500/10 border border-emerald-500/30">
              <div class="w-12 h-12 rounded-full bg-emerald-500/20 text-[#34D399] border border-emerald-500/40 mx-auto flex items-center justify-center text-2xl">
                <i class="bi bi-check2-circle"></i>
              </div>
              <div class="space-y-1">
                <h3 class="font-serif font-bold text-white text-lg">Pembayaran Terverifikasi Otomatis!</h3>
                <p class="text-xs text-[#A0AAB9] leading-relaxed max-w-sm mx-auto">
                  Dana telah dikonfirmasi oleh Payment Gateway Sandbox pada {{ $order->dibayar_at ? $order->dibayar_at->format('d M Y, H:i') : now()->format('d M Y, H:i') }} WIB. Pesanan otomatis masuk ke status <strong>Sedang Diproses</strong>.
                </p>
              </div>
              <div class="pt-2">
                <a href="{{ route('pesanan.detail', $order->kode_order) }}"
                   class="btn-gold px-6 py-2.5 rounded-sm text-xs font-semibold uppercase tracking-wider inline-flex items-center gap-2">
                  Lihat Detail Pesanan <i class="bi bi-arrow-right"></i>
                </a>
              </div>
            </div>
          @elseif($isCancelled)
            <div class="space-y-4 text-center p-6 rounded-sm bg-rose-500/10 border border-rose-500/30">
              <div class="w-12 h-12 rounded-full bg-rose-500/20 text-rose-400 border border-rose-500/40 mx-auto flex items-center justify-center text-2xl">
                <i class="bi bi-x-circle"></i>
              </div>
              <div class="space-y-1">
                <h3 class="font-serif font-bold text-white text-lg">Pembayaran Dibatalkan / Kedaluwarsa</h3>
                <p class="text-xs text-[#A0AAB9]">
                  {{ $order->alasan_batal ?? 'Transaksi telah kedaluwarsa dan stok parfum telah dikembalikan otomatis.' }}
                </p>
              </div>
              <a href="{{ route('pesanan.detail', $order->kode_order) }}"
                 class="px-5 py-2.5 rounded-sm border border-white/15 text-xs font-semibold uppercase tracking-wider text-white hover:border-[#C9A227] inline-flex items-center gap-2">
                Lihat Detail Pesanan
              </a>
            </div>
          @else
            <div id="payment-pending-panel" class="space-y-5">
              @if($driver === 'midtrans' && !empty($order->payment_snap_token))
                <div class="p-4 rounded-sm bg-[#151B2C] border border-[#C9A227]/30 space-y-3 text-xs text-[#A0AAB9]">
                  <p class="leading-relaxed">
                    Klik tombol di bawah untuk membuka jendela pembayaran <strong class="text-white">Midtrans Snap (Sandbox)</strong>. Setelah selesai, sistem akan memverifikasi status pembayaran Anda secara otomatis.
                  </p>
                  <button type="button" id="btn-midtrans-pay"
                          class="btn-gold w-full h-12 rounded-sm text-xs font-semibold uppercase tracking-wider flex items-center justify-center gap-2 shadow-lg cursor-pointer">
                    <i class="bi bi-shield-check"></i> Bayar via Midtrans Sandbox
                  </button>
                  <button type="button" id="btn-check-status"
                          class="w-full h-10 rounded-sm border border-white/15 hover:border-[#C9A227] text-xs font-semibold uppercase tracking-wider text-white transition-colors cursor-pointer">
                    <i class="bi bi-arrow-clockwise mr-1"></i> Cek Status Pembayaran
                  </button>
                </div>
              @elseif($driver === 'simulator' && !empty($simulatorPayloads))
                <div class="p-5 rounded-sm bg-[#151B2C] border border-[#C9A227]/30 space-y-4">
                  <div class="flex items-start gap-3">
                    <div class="w-9 h-9 rounded-sm bg-[#C9A227]/15 border border-[#C9A227]/40 text-[#C9A227] flex items-center justify-center shrink-0">
                      <i class="bi bi-cpu text-base"></i>
                    </div>
                    <div class="space-y-1 text-xs">
                      <h3 class="font-bold text-white uppercase tracking-wider">Simulator Webhook Sandbox API</h3>
                      <p class="text-[#A0AAB9] leading-relaxed">
                        Untuk keperluan demo, tombol di bawah mengirim request <strong>Webhook API</strong> bertanda tangan HMAC ke <code class="text-[#C9A227]">POST /api/payment/webhook</code> dan langsung memverifikasi pesanan tanpa campur tangan admin.
                      </p>
                    </div>
                  </div>

                  <div class="p-3 rounded-sm bg-[#0A0E17] border border-white/10 text-[11px] font-mono text-[#9AA3B2] space-y-1">
                    <div><span class="text-[#6E7889]">Order ID:</span> <span class="text-white">{{ $order->kode_order }}</span></div>
                    <div><span class="text-[#6E7889]">Channel:</span> <span class="text-[#C9A227]">{{ $order->metode_pembayaran_label }}</span></div>
                    <div><span class="text-[#6E7889]">Reference:</span> <span class="text-white">{{ $order->payment_reference }}</span></div>
                  </div>

                  <div class="space-y-2.5">
                    <button type="button"
                            id="btn-sim-settle"
                            onclick="triggerSandboxWebhook('settlement')"
                            class="btn-gold w-full h-12 rounded-sm text-xs font-semibold uppercase tracking-wider flex items-center justify-center gap-2 shadow-lg cursor-pointer">
                      <i class="bi bi-lightning-charge-fill"></i> Simulasikan Pembayaran Berhasil (Otomatis)
                    </button>

                    <button type="button"
                            id="btn-sim-expire"
                            onclick="triggerSandboxWebhook('expire')"
                            class="w-full h-10 rounded-sm border border-rose-500/30 hover:border-rose-500/60 bg-rose-500/10 text-rose-300 text-xs font-semibold uppercase tracking-wider flex items-center justify-center gap-2 transition-colors cursor-pointer">
                      <i class="bi bi-clock-history"></i> Simulasikan Kedaluwarsa (Auto-Batal)
                    </button>
                  </div>

                  <pre id="webhook-log-output" class="hidden p-3 rounded-sm bg-[#0A0E17] border border-emerald-500/30 text-[11px] font-mono text-emerald-300 overflow-x-auto"></pre>
                </div>
              @endif

              <div class="text-center pt-1">
                <a href="{{ route('pesanan.detail', $order->kode_order) }}" class="text-xs text-[#9AA3B2] hover:text-white uppercase tracking-wider">
                  Kembali ke Detail Pesanan
                </a>
              </div>
            </div>

            <!-- Panel Sukses Dinamis (Ditampilkan JS setelah webhook sukses) -->
            <div id="payment-success-panel" class="hidden space-y-4 text-center p-6 rounded-sm bg-emerald-500/10 border border-emerald-500/30">
              <div class="w-12 h-12 rounded-full bg-emerald-500/20 text-[#34D399] border border-emerald-500/40 mx-auto flex items-center justify-center text-2xl">
                <i class="bi bi-check2-circle"></i>
              </div>
              <div class="space-y-1">
                <h3 class="font-serif font-bold text-white text-lg">Pembayaran Terverifikasi Otomatis!</h3>
                <p class="text-xs text-[#A0AAB9] leading-relaxed max-w-sm mx-auto">
                  Webhook Payment Gateway telah memverifikasi pembayaran Anda. Status pesanan kini otomatis berubah menjadi <strong>Sedang Diproses</strong>.
                </p>
              </div>
              <div class="pt-2">
                <a href="{{ route('pesanan.detail', $order->kode_order) }}"
                   class="btn-gold px-6 py-2.5 rounded-sm text-xs font-semibold uppercase tracking-wider inline-flex items-center gap-2">
                  Lihat Detail Pesanan <i class="bi bi-arrow-right"></i>
                </a>
              </div>
            </div>
          @endif
        </div>
      </div>

    </div>
  @else
    {{-- =========================================================
         FALLBACK LEGACY: TRANSFER BANK MANUAL (PESANAN LAMA)
         ========================================================= --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
      <div class="lg:col-span-6 space-y-6 reveal-on-scroll">
        <div class="card-luxury p-6 sm:p-8 space-y-6 rounded-sm bg-[#101623] border border-white/10">
          <h2 class="font-serif text-xl font-bold text-white tracking-wide border-b border-white/10 pb-3">
            Rincian Pembayaran
          </h2>
          <div class="p-4 rounded-sm bg-[#151B2C] border border-[#C9A227]/30 flex items-center justify-between">
            <div>
              <span class="text-[11px] uppercase tracking-wider text-[#9AA3B2] block">Total Nominal Transfer:</span>
              <span id="nominal-text" class="text-2xl sm:text-3xl font-bold text-[#C9A227] font-mono tabular-nums">
                {{ $order->total_harga_rupiah }}
              </span>
            </div>
            <button type="button" onclick="copyText('{{ $order->total_harga }}', 'btn-copy-nominal', 'Nominal')" id="btn-copy-nominal"
                    class="px-3.5 py-2 rounded-sm bg-[#C9A227]/10 hover:bg-[#C9A227]/20 border border-[#C9A227]/40 text-[#C9A227] text-xs font-semibold uppercase tracking-wider transition-colors inline-flex items-center gap-1.5">
              <i class="bi bi-clipboard"></i><span>Salin</span>
            </button>
          </div>
          <div class="p-5 rounded-sm bg-[#151B2C] border border-white/10 space-y-4 text-xs text-[#E6E9EF]">
            <div class="flex items-center justify-between border-b border-white/10 pb-3">
              <span class="text-[#9AA3B2] uppercase tracking-wider text-[11px]">Bank Tujuan:</span>
              <span class="font-bold text-white text-sm">{{ $rekeningInfo['bank'] }}</span>
            </div>
            <div class="flex items-center justify-between py-1">
              <div>
                <span class="text-[11px] uppercase tracking-wider text-[#9AA3B2] block">Nomor Rekening Resmi:</span>
                <span id="rekening-number" class="text-white font-mono font-bold text-lg tracking-wider">{{ $rekeningInfo['nomor'] }}</span>
              </div>
              <button type="button" onclick="copyText('{{ $rekeningInfo['nomor'] }}', 'btn-copy-rek', 'No. Rekening')" id="btn-copy-rek"
                      class="px-3.5 py-2 rounded-sm bg-[#C9A227]/10 hover:bg-[#C9A227]/20 border border-[#C9A227]/40 text-[#C9A227] text-xs font-semibold uppercase tracking-wider transition-colors inline-flex items-center gap-1.5">
                <i class="bi bi-clipboard"></i><span>Salin</span>
              </button>
            </div>
            <div class="flex items-center justify-between border-t border-white/10 pt-3">
              <span class="text-[#9AA3B2] uppercase tracking-wider text-[11px]">Atas Nama Rekening:</span>
              <span class="font-medium text-white">{{ $rekeningInfo['atas_nama'] }}</span>
            </div>
          </div>
        </div>
      </div>

      <div class="lg:col-span-6 space-y-6 reveal-on-scroll">
        <div class="card-luxury p-6 sm:p-8 space-y-6 rounded-sm bg-[#101623] border border-white/10">
          <h2 class="font-serif text-xl font-bold text-white tracking-wide border-b border-white/10 pb-3">
            Konfirmasi Bukti Transfer
          </h2>
          @if($order->status === 'menunggu_verifikasi' && $order->bukti_bayar)
            <div class="space-y-4 text-center p-6 rounded-sm bg-[#151B2C] border border-indigo-500/30">
              <h3 class="font-serif font-bold text-white text-base">Bukti Transfer Sedang Diverifikasi</h3>
              <div class="aspect-[4/3] max-w-xs mx-auto rounded-sm overflow-hidden border border-white/10 bg-black/40">
                <img src="{{ asset($order->bukti_bayar) }}" alt="Bukti Transfer" class="w-full h-full object-contain">
              </div>
              <a href="{{ route('pesanan.detail', $order->kode_order) }}" class="btn-gold px-6 py-2.5 rounded-sm text-xs font-semibold uppercase tracking-wider inline-flex items-center gap-2">
                Lihat Detail Pesanan <i class="bi bi-arrow-right"></i>
              </a>
            </div>
          @else
            <form action="{{ route('pembayaran.upload', $order->kode_order) }}" method="POST" enctype="multipart/form-data" class="space-y-5">
              @csrf
              <input type="file" name="bukti_bayar" id="bukti_bayar" accept="image/jpeg,image/png,image/webp" required class="form-control text-xs">
              <button type="submit" class="btn-gold w-full h-12 rounded-sm text-xs font-semibold uppercase tracking-wider flex items-center justify-center gap-2">
                <i class="bi bi-send-check"></i> Kirim Bukti Pembayaran
              </button>
            </form>
          @endif
        </div>
      </div>
    </div>
  @endif

</div>

@if($driver === 'midtrans' && $order->isAutomaticPayment() && !empty($midtransClientKey))
  <script src="{{ $midtransSnapUrl }}" data-client-key="{{ $midtransClientKey }}"></script>
@endif

<script>
  function copyText(text, btnId, label) {
    navigator.clipboard.writeText(text).then(function() {
      const btn = document.getElementById(btnId);
      if (!btn) return;
      const originalHtml = btn.innerHTML;
      btn.innerHTML = '<i class="bi bi-check2 text-emerald-400"></i> <span class="text-emerald-400">' + label + ' Tersalin!</span>';
      setTimeout(function() {
        btn.innerHTML = originalHtml;
      }, 2000);
    });
  }

  // Render QRIS visual matrix deterministik (tanpa dependensi eksternal)
  (function renderSandboxQris() {
    const target = document.getElementById('sandbox-qris-svg');
    if (!target) return;

    const raw = target.dataset.qris || 'QRIS-TUAN-PARFUM';
    const size = 25;
    let hash = 2166136261;
    for (let i = 0; i < raw.length; i++) {
      hash ^= raw.charCodeAt(i);
      hash = Math.imul(hash, 16777619);
    }

    const inFinder = (r, c) =>
      (r < 7 && c < 7) ||
      (r < 7 && c >= size - 7) ||
      (r >= size - 7 && c < 7);

    const finderPixel = (r, c, top, left) => {
      const lr = r - top;
      const lc = c - left;
      if (lr === 0 || lr === 6 || lc === 0 || lc === 6) return true;
      if (lr >= 2 && lr <= 4 && lc >= 2 && lc <= 4) return true;
      return false;
    };

    let rects = '';
    for (let r = 0; r < size; r++) {
      for (let c = 0; c < size; c++) {
        let on = false;
        if (r < 7 && c < 7) on = finderPixel(r, c, 0, 0);
        else if (r < 7 && c >= size - 7) on = finderPixel(r, c, 0, size - 7);
        else if (r >= size - 7 && c < 7) on = finderPixel(r, c, size - 7, 0);
        else if (!inFinder(r, c)) {
          const seed = Math.imul(hash ^ (r * 31 + c * 17), 2654435761) >>> 0;
          on = (seed % 11) < 5;
        }
        if (on) {
          rects += `<rect x="${c}" y="${r}" width="1" height="1" fill="#0A0E17"/>`;
        }
      }
    }

    target.innerHTML = `<svg viewBox="0 0 ${size} ${size}" class="w-full h-full" shape-rendering="crispEdges" role="img" aria-label="Kode QRIS Sandbox">${rects}</svg>`;
  })();

  const statusUrl = @json(route('pembayaran.status', $order->kode_order));
  const webhookUrl = @json(route('api.payment.webhook'));
  const simulatorPayloads = @json($simulatorPayloads ?? null);
  const snapToken = @json($order->payment_snap_token);
  let paymentPollTimer = null;

  function applyPaidUi(redirectUrl) {
    if (paymentPollTimer) {
      clearInterval(paymentPollTimer);
      paymentPollTimer = null;
    }

    const pendingPanel = document.getElementById('payment-pending-panel');
    const successPanel = document.getElementById('payment-success-panel');
    const statusText = document.getElementById('live-payment-status-text');
    const badgeWrap = document.getElementById('order-status-badge-wrap');

    if (pendingPanel) pendingPanel.classList.add('hidden');
    if (successPanel) successPanel.classList.remove('hidden');
    if (statusText) {
      statusText.textContent = 'Terverifikasi Otomatis (Lunas)';
      statusText.className = 'font-semibold text-[#34D399]';
    }
    if (badgeWrap) {
      badgeWrap.innerHTML = '<span class="px-3 py-1 rounded-sm text-xs font-semibold uppercase tracking-wider border bg-[#C9A227]/10 border-[#C9A227]/30 text-[#C9A227]">Sedang Diproses</span>';
    }
    if (redirectUrl) {
      setTimeout(() => {
        window.location.href = redirectUrl;
      }, 1500);
    }
  }

  async function pollPaymentStatus(redirectOnPaid = false) {
    try {
      const res = await fetch(statusUrl, { headers: { 'Accept': 'application/json' } });
      if (!res.ok) return;
      const data = await res.json();
      if (data.is_paid) {
        applyPaidUi(redirectOnPaid ? data.redirect_url : null);
      } else if (data.status === 'dibatalkan') {
        window.location.reload();
      }
    } catch (e) {
      // Abaikan error jaringan sementara
    }
  }

  async function triggerSandboxWebhook(action) {
    if (!simulatorPayloads || !simulatorPayloads[action]) return;

    const btnSettle = document.getElementById('btn-sim-settle');
    const btnExpire = document.getElementById('btn-sim-expire');
    const logOutput = document.getElementById('webhook-log-output');

    if (btnSettle) btnSettle.disabled = true;
    if (btnExpire) btnExpire.disabled = true;

    try {
      const res = await fetch(webhookUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: JSON.stringify(simulatorPayloads[action]),
      });

      const data = await res.json();
      if (logOutput) {
        logOutput.classList.remove('hidden');
        logOutput.textContent = `HTTP ${res.status} (${webhookUrl})\n` + JSON.stringify(data, null, 2);
      }

      if (res.ok && data.ok) {
        if (action === 'settlement') {
          applyPaidUi(@json(route('pesanan.detail', $order->kode_order)));
        } else {
          setTimeout(() => window.location.reload(), 900);
        }
      }
    } catch (err) {
      if (logOutput) {
        logOutput.classList.remove('hidden');
        logOutput.textContent = 'Gagal menghubungi endpoint webhook: ' + err.message;
      }
      if (btnSettle) btnSettle.disabled = false;
      if (btnExpire) btnExpire.disabled = false;
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    const isPendingAutomatic = @json($order->isAutomaticPayment() && $order->status === 'menunggu_pembayaran');
    if (isPendingAutomatic) {
      paymentPollTimer = setInterval(() => pollPaymentStatus(true), 4000);
    }

    const btnMidtrans = document.getElementById('btn-midtrans-pay');
    if (btnMidtrans && snapToken && typeof window.snap !== 'undefined') {
      btnMidtrans.addEventListener('click', () => {
        window.snap.pay(snapToken, {
          onSuccess: () => pollPaymentStatus(true),
          onPending: () => pollPaymentStatus(false),
          onError: () => pollPaymentStatus(false),
          onClose: () => pollPaymentStatus(false),
        });
      });
    }

    const btnCheck = document.getElementById('btn-check-status');
    if (btnCheck) {
      btnCheck.addEventListener('click', () => pollPaymentStatus(true));
    }
  });
</script>
@endsection
