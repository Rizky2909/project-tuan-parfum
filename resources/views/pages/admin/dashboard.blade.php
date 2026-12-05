@extends('layouts.admin')

@section('title', 'Dashboard Statistik – Admin Tuan Parfum')

@section('content')
<div class="space-y-8">

  <!-- Header -->
  <div class="reveal-on-scroll flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-white/10 pb-4">
    <div>
      <h1 class="font-serif text-2xl sm:text-3xl font-bold text-white tracking-wide">Dashboard Statistik</h1>
      <p class="text-xs text-[#A0AAB9] uppercase tracking-[0.14em] mt-1">Ringkasan performa penjualan dan status operasional inventaris</p>
    </div>
    <div class="text-xs text-[#A0AAB9]">
      Pembaruan: <span class="text-white font-medium">{{ date('d M Y, H:i') }} WIB</span>
    </div>
  </div>

  <!-- KPI Metrik Cards -->
  <div class="stagger-parent grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">

    <!-- Card 1: Menunggu Verifikasi -->
    <a href="{{ route('admin.pesanan', ['status' => 'menunggu_verifikasi']) }}"
       class="stagger-item card-interactive card-luxury p-5 rounded-sm bg-[#101623] border {{ ($menungguVerifikasiCount ?? 0) > 0 ? 'border-indigo-500/50 bg-indigo-950/20' : 'border-white/10' }} space-y-2 block">
      <div class="flex items-center justify-between text-xs text-[#A0AAB9] uppercase tracking-wider">
        <span>Menunggu Verifikasi</span>
        <i class="bi bi-clock-history text-indigo-400 text-base"></i>
      </div>
      <div class="text-2xl sm:text-3xl font-bold text-indigo-300 tabular-nums">
        {{ $menungguVerifikasiCount ?? 0 }}
      </div>
      <p class="text-[11px] {{ ($menungguVerifikasiCount ?? 0) > 0 ? 'text-indigo-300 font-semibold' : 'text-[#A0AAB9]' }}">
        {{ ($menungguVerifikasiCount ?? 0) > 0 ? 'Perlu tindakan verifikasi segera' : 'Semua bukti telah diperiksa' }}
      </p>
    </a>

    <!-- Card 2: Perlu Dikirim / Diproses -->
    <a href="{{ route('admin.pesanan', ['status' => 'diproses']) }}"
       class="stagger-item card-interactive card-luxury p-5 rounded-sm bg-[#101623] border border-white/10 space-y-2 block">
      <div class="flex items-center justify-between text-xs text-[#A0AAB9] uppercase tracking-wider">
        <span>Perlu Dikirim</span>
        <i class="bi bi-box-seam text-[#C9A227] text-base"></i>
      </div>
      <div class="text-2xl sm:text-3xl font-bold text-[#C9A227] tabular-nums">
        {{ $perluDikirimCount ?? 0 }}
      </div>
      <p class="text-[11px] text-[#A0AAB9]">Pesanan dalam proses kemas/antar</p>
    </a>

    <!-- Card 3: Total Pendapatan Selesai -->
    <div class="stagger-item card-interactive card-luxury p-5 rounded-sm bg-[#101623] border border-white/10 space-y-2">
      <div class="flex items-center justify-between text-xs text-[#A0AAB9] uppercase tracking-wider">
        <span>Total Pendapatan</span>
        <i class="bi bi-cash-stack text-[#34D399] text-base"></i>
      </div>
      <div class="text-2xl sm:text-3xl font-bold text-[#34D399] tabular-nums">
        Rp {{ number_format($totalPendapatan ?? 0, 0, ',', '.') }}
      </div>
      <p class="text-[11px] text-[#A0AAB9]">Dari {{ $pesananSelesaiCount ?? 0 }} transaksi pesanan selesai</p>
    </div>

    <!-- Card 4: Stok Menipis -->
    <a href="{{ route('admin.stok') }}"
       class="stagger-item card-interactive card-luxury p-5 rounded-sm bg-[#101623] border {{ ($stokRendahCount ?? 0) > 0 ? 'border-amber-500/50' : 'border-white/10' }} space-y-2 block">
      <div class="flex items-center justify-between text-xs text-[#A0AAB9] uppercase tracking-wider">
        <span>Stok Menipis</span>
        <i class="bi bi-exclamation-triangle text-[#F87171] text-base"></i>
      </div>
      <div class="text-2xl sm:text-3xl font-bold text-[#F87171] tabular-nums">
        {{ $stokRendahCount ?? 0 }} Varian
      </div>
      <p class="text-[11px] text-[#A0AAB9]">Sisa stok &le; 5 botol wewangian</p>
    </a>

  </div>

  <!-- Layout Tengah: Grafik Penjualan & Peringatan Stok Rendah -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-stretch">

    <!-- Grafik Penjualan -->
    @php
      $defaultChartKey = 'semua';
      $activeChart = $grafikPenjualan[$defaultChartKey] ?? ['items' => [], 'max' => 0, 'total' => 0, 'total_count' => 0];
    @endphp
    <div class="lg:col-span-7 reveal-on-scroll">
      <div class="card-luxury p-6 rounded-sm bg-[#101623] border border-white/10 h-full flex flex-col justify-between space-y-6">
        <!-- Header Grafik -->
        <div class="flex flex-wrap items-start justify-between gap-3">
          <div>
            <h2 class="font-serif text-xl font-bold text-white tracking-wide">Grafik Penjualan</h2>
            <p id="sales-chart-subtitle" class="text-xs text-[#A0AAB9] mt-0.5">
              {{ $activeChart['subtitle'] ?? 'Seluruh transaksi selesai (Semua Periode)' }}
            </p>
          </div>
          <div>
            <label for="sales-chart-period" class="sr-only">Periode Grafik Penjualan</label>
            <select id="sales-chart-period"
                    class="bg-[#161E2E] border border-white/15 hover:border-[#C9A227]/60 focus:border-[#C9A227] rounded-sm px-3 py-1.5 text-xs font-medium text-[#E8ECF2] focus:outline-none transition-colors cursor-pointer">
              <option value="semua" selected>Semua Periode</option>
              <option value="bulanan">6 Bulan Terakhir</option>
              <option value="mingguan">7 Hari Terakhir</option>
            </select>
          </div>
        </div>

        <!-- Area Bar Chart -->
        @include('partials.sales-chart-bars', ['chart' => $activeChart, 'containerId' => 'sales-chart-bars'])

        <!-- Footer Grafik -->
        <div class="border-t border-white/10 pt-4 flex flex-wrap items-center justify-between gap-3 text-xs">
          <div class="text-[#A0AAB9]">
            <span id="sales-chart-avg-label">{{ $activeChart['avg_label'] ?? 'Rata-rata penjualan bulanan:' }}</span>
            <strong id="sales-chart-avg-value" class="text-white font-semibold tabular-nums ml-1">
              Rp {{ number_format($activeChart['avg_value'] ?? 0, 0, ',', '.') }}
            </strong>
            <span id="sales-chart-total-meta" class="text-[11px] text-[#9AA3B2] ml-2 tabular-nums">
              (Total Rp {{ number_format($activeChart['total'] ?? 0, 0, ',', '.') }} &bull; {{ $activeChart['total_count'] ?? 0 }} transaksi)
            </span>
          </div>
          <a id="sales-chart-report-link"
             href="{{ $activeChart['report_url'] ?? route('admin.laporan') }}"
             class="text-[#C9A227] hover:text-[#DFB942] font-semibold transition-colors">
            Lihat Laporan Lengkap &rarr;
          </a>
        </div>
      </div>
    </div>

    <!-- Peringatan Stok Rendah -->
    <div class="lg:col-span-5 reveal-on-scroll">
      <div class="card-luxury p-6 rounded-sm bg-[#101623] border border-white/10 h-full flex flex-col justify-between space-y-5">
        <div class="space-y-4">
          <div class="flex items-center justify-between border-b border-white/10 pb-3">
            <h2 class="font-serif text-xl font-bold text-white tracking-wide">Stok Menipis</h2>
            @if(($stokRendahCount ?? 0) > 0)
              <span class="px-2.5 py-1 bg-rose-500/15 border border-rose-500/40 text-rose-300 text-[11px] font-semibold rounded-sm">
                Perhatian Segera
              </span>
            @else
              <a href="{{ route('admin.stok') }}" class="text-xs text-[#C9A227] hover:underline uppercase tracking-wider">
                Kelola Stok
              </a>
            @endif
          </div>

          <div class="space-y-3">
            @forelse($stokRendah ?? [] as $parfum)
              <div class="p-3.5 rounded-sm bg-[#161E2E] border border-amber-500/20 flex items-center justify-between gap-3">
                <div>
                  <h4 class="font-serif font-bold text-white text-sm">{{ $parfum->nama }} ({{ $parfum->volume }} ml)</h4>
                  <p class="text-xs text-[#F87171]">Sisa {{ $parfum->stok }} botol</p>
                </div>
                <span class="w-2 h-2 rounded-full shrink-0 {{ $parfum->stok <= 2 ? 'bg-rose-400' : 'bg-amber-400' }}"></span>
              </div>
            @empty
              <div class="p-6 text-center text-xs text-[#A0AAB9] bg-[#161E2E]/60 border border-white/5 rounded-sm">
                Semua stok parfum dalam batas aman (&gt; 5 botol).
              </div>
            @endforelse
          </div>
        </div>

        <a href="{{ route('admin.stok') }}"
           class="btn-gold w-full py-2.5 px-4 rounded-sm text-xs font-bold uppercase tracking-wider text-center block">
          Restock Stok Gudang
        </a>
      </div>
    </div>

  </div>

  <!-- Ringkasan Status Operasional & Pengiriman -->
  <div class="reveal-on-scroll card-luxury p-5 rounded-sm bg-[#101623] border border-white/10">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-center text-xs">
      <div class="p-3.5 rounded-sm bg-[#151B2C] border border-white/5 flex items-center justify-between">
        <div>
          <span class="text-[#9AA3B2] uppercase tracking-wider text-[10px] block">Belum Dibayar</span>
          <span class="text-[11px] text-[#A0AAB9]">Menunggu transfer pelanggan</span>
        </div>
        <div class="text-xl font-bold text-white tabular-nums">{{ $menungguPembayaranCount ?? 0 }}</div>
      </div>

      <div class="p-3.5 rounded-sm bg-[#151B2C] border border-white/5 flex items-center justify-between">
        <div>
          <span class="text-[#9AA3B2] uppercase tracking-wider text-[10px] block">Pesanan Selesai</span>
          <span class="text-[11px] text-[#A0AAB9]">Paket berhasil terantar</span>
        </div>
        <div class="text-xl font-bold text-emerald-400 tabular-nums">{{ $pesananSelesaiCount ?? 0 }}</div>
      </div>

      <div class="p-3.5 rounded-sm bg-[#151B2C] border border-white/5 flex items-center justify-between gap-3">
        <div>
          <span class="font-bold text-white block">Pengiriman Toko</span>
          <span class="text-[11px] text-[#A0AAB9]">Padang flat Rp 15.000 &bull; Gratis &ge; Rp 500rb</span>
        </div>
        <a href="{{ route('admin.pesanan') }}" class="btn-gold px-3.5 py-2 rounded-sm text-[11px] uppercase tracking-wider shrink-0">
          Buka Pesanan
        </a>
      </div>
    </div>
  </div>

  <!-- Tabel 5 Pesanan Terbaru -->
  <div class="reveal-on-scroll card-luxury p-6 rounded-sm bg-[#101623] border border-white/10 space-y-4">
    <div class="flex items-center justify-between border-b border-white/10 pb-3">
      <h2 class="font-serif text-lg font-bold text-white">Pesanan Masuk Terbaru</h2>
      <a href="{{ route('admin.pesanan') }}" class="text-xs text-[#C9A227] hover:underline uppercase tracking-wider">
        Lihat Semua Pesanan &rarr;
      </a>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm text-[#E8ECF2]">
        <thead class="bg-[#161E2E] text-xs uppercase tracking-[0.1em] text-[#A0AAB9] border-b border-white/10">
          <tr>
            <th class="py-3 px-4">No. Pesanan</th>
            <th class="py-3 px-4">Pelanggan</th>
            <th class="py-3 px-4">Tanggal</th>
            <th class="py-3 px-4">Total</th>
            <th class="py-3 px-4">Status Pesanan</th>
            <th class="py-3 px-4 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-white/5">
          @forelse($pesananTerbaru ?? [] as $order)
            <tr class="hover:bg-white/[0.02] transition-colors">
              <td class="py-3.5 px-4 font-mono font-bold text-white">#{{ $order->kode_order }}</td>
              <td class="py-3.5 px-4">
                <span class="font-medium text-white block">{{ $order->penerima_nama }}</span>
                <span class="text-[11px] text-[#9AA3B2]">{{ $order->metode_pengiriman_label }}</span>
              </td>
              <td class="py-3.5 px-4 text-xs text-[#A0AAB9] font-mono tabular-nums">
                {{ $order->created_at->format('d M Y, H:i') }}
              </td>
              <td class="py-3.5 px-4 font-semibold text-[#C9A227] tabular-nums">
                {{ $order->total_harga_rupiah }}
              </td>
              <td class="py-3.5 px-4">
                <x-order-status-badge :status="$order->status" />
              </td>
              <td class="py-3.5 px-4 text-right">
                <a href="{{ route('admin.pesanan.detail', $order->id) }}"
                   class="px-3 py-1.5 rounded-sm border border-white/10 hover:border-[#C9A227] text-xs uppercase tracking-wider text-white hover:text-[#C9A227] transition-colors inline-block">
                  Kelola
                </a>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="py-6 text-center text-xs text-[#A0AAB9]">
                Belum ada pesanan yang masuk ke sistem.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

</div>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    const chartDatasets = @json($grafikPenjualan ?? []);
    const periodSelect = document.getElementById('sales-chart-period');
    const barsContainer = document.getElementById('sales-chart-bars');
    const subtitleEl = document.getElementById('sales-chart-subtitle');
    const avgLabelEl = document.getElementById('sales-chart-avg-label');
    const avgValueEl = document.getElementById('sales-chart-avg-value');
    const totalMetaEl = document.getElementById('sales-chart-total-meta');
    const reportLinkEl = document.getElementById('sales-chart-report-link');

    if (!periodSelect || !barsContainer) return;

    function formatRupiah(amount) {
      return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
    }

    function escapeHtml(str) {
      return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
    }

    function renderSalesChart(period) {
      const data = chartDatasets[period];
      if (!data || !Array.isArray(data.items)) return;

      const items = data.items;
      const maxVal = Number(data.max || 0);

      subtitleEl.textContent = data.subtitle || '';
      avgLabelEl.textContent = data.avg_label || '';
      avgValueEl.textContent = formatRupiah(data.avg_value || 0);
      if (totalMetaEl) {
        totalMetaEl.textContent = `(Total ${formatRupiah(data.total || 0)} • ${Number(data.total_count || 0)} transaksi)`;
      }
      if (reportLinkEl && data.report_url) {
        reportLinkEl.setAttribute('href', data.report_url);
      }

      barsContainer.style.gridTemplateColumns = `repeat(${Math.max(1, items.length)}, minmax(0, 1fr))`;

      barsContainer.innerHTML = items.map((bar) => {
        const total = Number(bar.total || 0);
        const count = Number(bar.count || 0);
        const isPeak = maxVal > 0 && total === maxVal;
        const heightPct = maxVal > 0 && total > 0 ? Math.max(16, Math.round((total / maxVal) * 100)) : 8;

        const barClass = isPeak
          ? 'bg-gradient-to-t from-[#C9A227] to-[#ECC953] shadow-[0_0_24px_rgba(201,162,39,0.28)]'
          : (total > 0 ? 'bg-[#2B3447] group-hover:bg-[#3A4660]' : 'bg-[#1C2333] group-hover:bg-[#2A3348]');

        const labelClass = isPeak
          ? 'text-[#ECC953] font-semibold'
          : 'text-[#9AA3B2] group-hover:text-white';

        return `
          <div class="group relative flex flex-col items-center h-full justify-end">
            <div class="pointer-events-none print:hidden opacity-0 group-hover:opacity-100 transition-opacity duration-200 absolute -top-2 -translate-y-full left-1/2 -translate-x-1/2 z-20 whitespace-nowrap bg-[#0A0E17] border border-[#C9A227]/50 rounded-sm px-2.5 py-1.5 shadow-lg text-center">
              <span class="block text-[10px] text-[#A0AAB9]">${escapeHtml(bar.full_label)}</span>
              <span class="block text-xs font-bold text-[#C9A227] tabular-nums">${formatRupiah(total)}</span>
              <span class="block text-[10px] text-white/80 tabular-nums">${count} transaksi</span>
            </div>
            <div class="w-full max-w-[40px] flex-1 flex items-end justify-center pb-2.5">
              <div style="height: ${heightPct}%;" class="w-full rounded-t-md transition-all duration-500 ${barClass}"></div>
            </div>
            <span class="text-[11px] font-medium truncate max-w-full ${labelClass} transition-colors">${escapeHtml(bar.label)}</span>
          </div>
        `;
      }).join('');
    }

    periodSelect.addEventListener('change', function (e) {
      renderSalesChart(e.target.value);
    });
  });
</script>
@endsection
