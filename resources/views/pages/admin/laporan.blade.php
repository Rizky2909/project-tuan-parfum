@extends('layouts.admin')

@section('title', 'Laporan Penjualan – Admin Tuan Parfum')

@section('content')
<div class="space-y-6">

  <!-- Header -->
  <div class="reveal-on-scroll flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-white/10 pb-4">
    <div>
      <h1 class="font-serif text-2xl sm:text-3xl font-bold text-white tracking-wide">Laporan Penjualan</h1>
      <p class="text-xs text-[#A0AAB9] uppercase tracking-[0.14em] mt-1">
        @if($tanggalAwal && $tanggalAkhir)
          Rekapitulasi pendapatan dan kuantitas produk terdistribusi ({{ \Carbon\Carbon::parse($tanggalAwal)->format('d M Y') }} – {{ \Carbon\Carbon::parse($tanggalAkhir)->format('d M Y') }})
        @elseif($tanggalAwal)
          Rekapitulasi pendapatan dan kuantitas produk terdistribusi (Mulai {{ \Carbon\Carbon::parse($tanggalAwal)->format('d M Y') }})
        @elseif($tanggalAkhir)
          Rekapitulasi pendapatan dan kuantitas produk terdistribusi (Sampai {{ \Carbon\Carbon::parse($tanggalAkhir)->format('d M Y') }})
        @else
          Rekapitulasi pendapatan dan kuantitas produk terdistribusi (Semua Periode)
        @endif
      </p>
    </div>
  </div>

  <!-- Error Validation Alerts -->
  @if($errors->any())
    <div class="reveal-on-scroll p-4 rounded-sm bg-red-500/10 border border-red-500/30 text-red-300 text-xs tracking-wide">
      <ul class="list-disc list-inside space-y-1">
        @foreach($errors->all() as $err)
          <li>{{ $err }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <!-- Inline Client Date Warning -->
  <div id="laporan-date-error" class="hidden p-4 rounded-sm bg-red-500/10 border border-red-500/30 text-red-300 text-xs tracking-wide">
    Tanggal akhir tidak boleh lebih awal dari tanggal awal.
  </div>

  <!-- Filter Tanggal & Aksi Cetak -->
  <div class="reveal-on-scroll card-luxury p-5 rounded-sm bg-[#101623] border border-white/10">
    <form id="laporan-filter-form" action="{{ route('admin.laporan') }}" method="GET" class="flex flex-col sm:flex-row sm:items-end gap-3 text-xs">
      <div class="flex-1">
        <label for="tanggal_awal" class="block text-xs font-semibold uppercase tracking-[0.1em] text-[#A0AAB9] mb-1">Tanggal Awal</label>
        <input type="date"
               id="tanggal_awal"
               name="tanggal_awal"
               value="{{ old('tanggal_awal', $tanggalAwal) }}"
               @if(old('tanggal_akhir', $tanggalAkhir)) max="{{ old('tanggal_akhir', $tanggalAkhir) }}" @endif
               class="w-full bg-[#161E2E] border border-white/10 rounded-sm px-3 py-2 text-white focus:outline-none focus:border-[#C9A227] [color-scheme:dark]">
      </div>
      <div class="flex-1">
        <label for="tanggal_akhir" class="block text-xs font-semibold uppercase tracking-[0.1em] text-[#A0AAB9] mb-1">Tanggal Akhir</label>
        <input type="date"
               id="tanggal_akhir"
               name="tanggal_akhir"
               value="{{ old('tanggal_akhir', $tanggalAkhir) }}"
               @if(old('tanggal_awal', $tanggalAwal)) min="{{ old('tanggal_awal', $tanggalAwal) }}" @endif
               class="w-full bg-[#161E2E] border border-white/10 rounded-sm px-3 py-2 text-white focus:outline-none focus:border-[#C9A227] [color-scheme:dark]">
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <button type="submit" class="btn-gold px-5 py-2.5 rounded-sm text-xs font-semibold uppercase tracking-wider cursor-pointer">
          Tampilkan
        </button>
        @if($tanggalAwal || $tanggalAkhir)
          <a href="{{ route('admin.laporan') }}"
             class="px-4 py-2.5 rounded-sm border border-white/10 text-xs font-semibold uppercase tracking-wider text-[#A0AAB9] hover:border-[#C9A227] hover:text-white transition-colors">
            Reset
          </a>
        @endif
        <button type="button" onclick="window.print()"
                class="px-4 py-2.5 rounded-sm border border-white/10 text-xs font-semibold uppercase tracking-wider text-white hover:border-[#C9A227] hover:text-[#C9A227] transition-colors inline-flex items-center gap-1.5 cursor-pointer">
          <i class="bi bi-printer"></i> Cetak Laporan
        </button>
      </div>
    </form>
  </div>

  <!-- Ringkasan Statistik Laporan -->
  <div class="stagger-parent grid grid-cols-1 sm:grid-cols-3 gap-5">
    <div class="stagger-item card-interactive card-luxury p-5 rounded-sm bg-[#101623] border border-white/10 space-y-1">
      <span class="text-xs text-[#A0AAB9] uppercase tracking-wider block">Total Pesanan Selesai</span>
      <div class="text-2xl font-bold text-white tabular-nums">{{ $totalTransaksi }} Transaksi</div>
    </div>
    <div class="stagger-item card-interactive card-luxury p-5 rounded-sm bg-[#101623] border border-white/10 space-y-1">
      <span class="text-xs text-[#A0AAB9] uppercase tracking-wider block">Total Pendapatan Bersih</span>
      <div class="text-2xl font-bold text-[#34D399] tabular-nums">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</div>
    </div>
    <div class="stagger-item card-interactive card-luxury p-5 rounded-sm bg-[#101623] border border-white/10 space-y-1">
      <span class="text-xs text-[#A0AAB9] uppercase tracking-wider block">Botol Extrait Terjual</span>
      <div class="text-2xl font-bold text-[#C9A227] tabular-nums">{{ $totalBotol }} Botol</div>
    </div>
  </div>

  <!-- Grafik Penjualan Sesuai Filter Laporan -->
  <div class="reveal-on-scroll card-luxury p-6 rounded-sm bg-[#101623] border border-white/10 space-y-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div>
        <h2 class="font-serif text-lg font-bold text-white tracking-wide">Grafik Penjualan</h2>
        <p class="text-xs text-[#A0AAB9] mt-0.5">{{ $grafikLaporan['subtitle'] ?? 'Performa transaksi selesai' }}</p>
      </div>
      <div class="text-xs text-[#A0AAB9] tabular-nums">
        {{ $grafikLaporan['avg_label'] ?? 'Rata-rata:' }}
        <strong class="text-white ml-1">Rp {{ number_format($grafikLaporan['avg_value'] ?? 0, 0, ',', '.') }}</strong>
      </div>
    </div>

    @include('partials.sales-chart-bars', ['chart' => $grafikLaporan])
  </div>

  <!-- Tabel Rekap Transaksi -->
  <div class="reveal-on-scroll card-luxury p-6 rounded-sm bg-[#101623] border border-white/10 space-y-4">
    <h2 class="font-serif text-lg font-bold text-white border-b border-white/10 pb-3">
      Rincian Transaksi ({{ $totalTransaksi }} Pesanan Selesai)
    </h2>

    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm text-[#E8ECF2]">
        <thead class="bg-[#161E2E] text-xs uppercase tracking-[0.1em] text-[#A0AAB9] border-b border-white/10">
          <tr>
            <th class="py-3 px-4">No. Pesanan</th>
            <th class="py-3 px-4">Tanggal Transaksi</th>
            <th class="py-3 px-4">Varian Parfum</th>
            <th class="py-3 px-4 text-center">Jumlah Botol</th>
            <th class="py-3 px-4 text-right">Total Transaksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-white/5 text-xs">
          @forelse($orders as $order)
            @php
              $orderBotol = $order->items->sum('qty');
              $varianText = $order->items
                ->map(fn ($item) => $item->nama_parfum . ' (' . $item->qty . 'x)')
                ->join(', ');
            @endphp
            <tr class="hover:bg-white/[0.02] transition-colors">
              <td class="py-3.5 px-4 font-mono font-bold text-white">
                <a href="{{ route('admin.pesanan.detail', $order->id) }}" class="hover:text-[#C9A227] transition-colors">
                  #{{ $order->kode_order }}
                </a>
              </td>
              <td class="py-3.5 px-4 text-[#A0AAB9]">{{ $order->created_at->format('d M Y, H:i') }}</td>
              <td class="py-3.5 px-4">{{ $varianText ?: '-' }}</td>
              <td class="py-3.5 px-4 text-center tabular-nums">{{ $orderBotol }}</td>
              <td class="py-3.5 px-4 text-right font-semibold text-[#C9A227] tabular-nums">{{ $order->total_harga_rupiah }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="py-10 text-center text-xs text-[#A0AAB9]">
                {{ ($tanggalAwal || $tanggalAkhir) ? 'Belum ada transaksi pesanan selesai pada rentang tanggal ini.' : 'Belum ada transaksi pesanan selesai.' }}
              </td>
            </tr>
          @endforelse
        </tbody>
        <tfoot class="border-t border-white/10 text-xs font-semibold">
          <tr>
            <td colspan="4" class="py-3 px-4 uppercase text-[#A0AAB9]">Subtotal Transaksi Ditampilkan:</td>
            <td class="py-3 px-4 text-right text-base text-[#C9A227] tabular-nums">
              Rp {{ number_format($totalPendapatan, 0, ',', '.') }}
            </td>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>

</div>

<script>
  document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('laporan-filter-form');
    const startInput = document.getElementById('tanggal_awal');
    const endInput = document.getElementById('tanggal_akhir');
    const dateError = document.getElementById('laporan-date-error');

    if (!form || !startInput || !endInput) return;

    function syncBounds(changedField) {
      const startVal = startInput.value;
      const endVal = endInput.value;

      if (startVal) {
        endInput.min = startVal;
      } else {
        endInput.removeAttribute('min');
      }

      if (endVal) {
        startInput.max = endVal;
      } else {
        startInput.removeAttribute('max');
      }

      if (startVal && endVal && startVal > endVal) {
        if (changedField === 'start') {
          endInput.value = startVal;
          startInput.max = startVal;
        } else {
          startInput.value = endVal;
          endInput.min = endVal;
        }
      }

      if (dateError) {
        dateError.classList.add('hidden');
      }
    }

    startInput.addEventListener('change', () => syncBounds('start'));
    endInput.addEventListener('change', () => syncBounds('end'));

    form.addEventListener('submit', (e) => {
      if (startInput.value && endInput.value && startInput.value > endInput.value) {
        e.preventDefault();
        if (dateError) {
          dateError.classList.remove('hidden');
        }
        return;
      }
    });

    syncBounds();
  });
</script>
@endsection
