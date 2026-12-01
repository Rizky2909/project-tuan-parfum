@extends('layouts.admin')

@section('title', 'Manajemen Stok – Admin Tuan Parfum')

@section('content')
<div class="space-y-6">

  <!-- Header -->
  <div class="reveal-on-scroll flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-white/10 pb-4">
    <div>
      <h1 class="font-serif text-2xl sm:text-3xl font-bold text-white tracking-wide">Manajemen Stok Inventaris</h1>
      <p class="text-xs text-[#A0AAB9] uppercase tracking-[0.14em] mt-1">Pantau dan perbarui ketersediaan unit botol parfum di toko ({{ $parfums->count() }} Varian)</p>
    </div>
    <a href="{{ route('admin.parfum') }}"
       class="px-4 py-2 rounded-sm border border-white/10 hover:border-[#C9A227] text-xs font-semibold uppercase tracking-wider text-[#A0AAB9] hover:text-[#C9A227] transition-colors inline-flex items-center gap-2 self-start sm:self-auto">
      <i class="bi bi-droplet"></i> Lihat Koleksi Parfum
    </a>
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

  <!-- Search & Filter Bar -->
  <div class="reveal-on-scroll flex items-center gap-3">
    <div class="relative flex-1">
      <i class="bi bi-search absolute left-4 top-1/2 -translate-y-1/2 text-[#A0AAB9] text-sm pointer-events-none"></i>
      <input type="text"
             id="stok-search"
             value="{{ request('q') }}"
             placeholder="Cari varian parfum untuk cek stok..."
             class="w-full bg-[#161E2E] border border-white/10 rounded-sm pl-11 pr-4 py-2.5 text-xs text-white placeholder-[#6E7889] focus:outline-none focus:border-[#C9A227]">
    </div>
  </div>

  <!-- Form Penyesuaian Stok -->
  <form id="stok-form" action="{{ route('admin.stok.update') }}" method="POST" class="reveal-on-scroll card-luxury p-6 rounded-sm bg-[#101623] border border-white/10 space-y-4">
    @csrf

    @if($parfums->isEmpty())
      <div class="py-10 text-center space-y-3">
        <p class="text-sm text-[#A0AAB9]">Belum ada produk parfum di koleksi.</p>
        <a href="{{ route('admin.parfum.create') }}" class="btn-gold px-5 py-2 text-xs uppercase tracking-wider inline-block">
          Tambah Parfum Baru
        </a>
      </div>
    @else
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-[#E8ECF2]">
          <thead class="bg-[#161E2E] text-xs uppercase tracking-[0.1em] text-[#A0AAB9] border-b border-white/10">
            <tr>
              <th class="py-3 px-4">Nama Varian Parfum</th>
              <th class="py-3 px-4 text-center">Stok Saat Ini</th>
              <th class="py-3 px-4 text-center">Penyesuaian (+/-)</th>
              <th class="py-3 px-4">Status Ketersediaan</th>
            </tr>
          </thead>
          <tbody id="stok-table-body" class="divide-y divide-white/5 text-xs">
            @foreach($parfums as $item)
              @php
                $oldAdj = (int) old('adjustments.' . $item->id, 0);
              @endphp
              <tr class="stok-row hover:bg-white/[0.02] transition-colors"
                  data-search="{{ strtolower($item->nama . ' ' . $item->kategori . ' ' . $item->volume) }}"
                  data-current-stok="{{ $item->stok }}">
                <td class="py-3.5 px-4 font-medium text-white">
                  <a href="{{ route('admin.parfum.edit', $item->id) }}" class="hover:text-[#C9A227] transition-colors">
                    {{ $item->nama }} ({{ $item->volume }} ml)
                  </a>
                  <span class="block text-[10px] text-[#A0AAB9]">{{ $item->kategori }} • {{ $item->harga_rupiah }}</span>
                </td>

                <td class="py-3.5 px-4 text-center tabular-nums">
                  <span class="text-sm font-semibold {{ $item->stok <= 2 ? 'text-[#F87171]' : ($item->stok <= 5 ? 'text-[#FBBF24]' : 'text-white') }}">
                    {{ $item->stok }}
                  </span>
                  <span class="stok-preview block text-[10px] mt-0.5 text-[#A0AAB9] hidden"></span>
                </td>

                <td class="py-3.5 px-4 text-center">
                  <div class="inline-flex items-center gap-1">
                    <button type="button"
                            class="stok-step-btn w-7 h-7 rounded-sm bg-[#161E2E] border border-white/10 hover:border-[#C9A227] text-white text-xs font-bold transition-colors cursor-pointer"
                            data-step="-1"
                            aria-label="Kurangi penyesuaian">-</button>
                    <input type="number"
                           name="adjustments[{{ $item->id }}]"
                           value="{{ $oldAdj }}"
                           step="1"
                           min="-{{ $item->stok }}"
                           class="stok-adj-input w-20 bg-[#161E2E] border border-white/10 rounded-sm px-2 py-1 text-center text-xs text-white focus:outline-none focus:border-[#C9A227] tabular-nums">
                    <button type="button"
                            class="stok-step-btn w-7 h-7 rounded-sm bg-[#161E2E] border border-white/10 hover:border-[#C9A227] text-white text-xs font-bold transition-colors cursor-pointer"
                            data-step="1"
                            aria-label="Tambah penyesuaian">+</button>
                  </div>
                </td>

                <td class="py-3.5 px-4">
                  @if($item->stok === 0)
                    <span class="px-2.5 py-0.5 bg-[#F87171]/15 border border-[#F87171]/40 text-[#F87171] rounded-sm font-medium">
                      Stok Habis (0 Botol)
                    </span>
                  @elseif($item->stok <= 2)
                    <span class="px-2.5 py-0.5 bg-[#F87171]/10 border border-[#F87171]/30 text-[#F87171] rounded-sm font-medium">
                      Menipis (Sisa {{ $item->stok }} Botol)
                    </span>
                  @elseif($item->stok <= 5)
                    <span class="px-2.5 py-0.5 bg-[#FBBF24]/10 border border-[#FBBF24]/30 text-[#FBBF24] rounded-sm font-medium">
                      Perlu Restock (Sisa {{ $item->stok }} Botol)
                    </span>
                  @else
                    <span class="px-2.5 py-0.5 bg-[#34D399]/10 border border-[#34D399]/30 text-[#34D399] rounded-sm font-medium">
                      Aman ({{ $item->stok }} Botol)
                    </span>
                  @endif
                </td>
              </tr>
            @endforeach
            <tr id="stok-empty-filter" class="hidden">
              <td colspan="4" class="py-8 text-center text-xs text-[#A0AAB9]">
                Tidak ada varian parfum yang cocok dengan pencarian Anda.
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="pt-4 border-t border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <span class="text-[11px] text-[#A0AAB9]">
          Masukkan angka positif (mis. <strong class="text-white">5</strong>) untuk menambah stok, atau negatif (mis. <strong class="text-white">-2</strong>) untuk mengurangi.
        </span>
        <button type="submit" id="stok-submit-btn"
                class="btn-gold px-6 py-2.5 rounded-sm text-xs font-semibold uppercase tracking-wider cursor-pointer">
          Simpan Penyesuaian Stok
        </button>
      </div>
    @endif
  </form>

</div>

<script>
  document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('stok-search');
    const rows = Array.from(document.querySelectorAll('.stok-row'));
    const emptyFilterRow = document.getElementById('stok-empty-filter');
    const stokForm = document.getElementById('stok-form');
    const submitBtn = document.getElementById('stok-submit-btn');

    function updateRowPreview(row) {
      const current = parseInt(row.dataset.currentStok || '0', 10);
      const input = row.querySelector('.stok-adj-input');
      const preview = row.querySelector('.stok-preview');
      if (!input || !preview) return;

      const delta = parseInt(input.value || '0', 10);
      if (Number.isNaN(delta) || delta === 0) {
        preview.classList.add('hidden');
        preview.textContent = '';
        return;
      }

      const nextStok = current + delta;
      preview.classList.remove('hidden', 'text-[#34D399]', 'text-[#F87171]', 'text-[#FBBF24]');
      if (nextStok < 0) {
        preview.classList.add('text-[#F87171]');
        preview.textContent = `Tidak valid (${nextStok})`;
      } else {
        preview.classList.add(delta > 0 ? 'text-[#34D399]' : 'text-[#FBBF24]');
        preview.textContent = `Menjadi ${nextStok} botol`;
      }
    }

    rows.forEach((row) => {
      const input = row.querySelector('.stok-adj-input');
      if (input) {
        updateRowPreview(row);
        input.addEventListener('input', () => updateRowPreview(row));
      }

      row.querySelectorAll('.stok-step-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
          if (!input) return;
          const step = parseInt(btn.dataset.step || '0', 10);
          const currentVal = parseInt(input.value || '0', 10) || 0;
          const minVal = parseInt(input.min || '-999999', 10);
          const nextVal = Math.max(minVal, currentVal + step);
          input.value = String(nextVal);
          updateRowPreview(row);
        });
      });
    });

    if (searchInput && rows.length > 0) {
      const applyFilter = () => {
        const keyword = searchInput.value.trim().toLowerCase();
        let visibleCount = 0;

        rows.forEach((row) => {
          const hay = row.dataset.search || '';
          const match = !keyword || hay.includes(keyword);
          row.classList.toggle('hidden', !match);
          if (match) visibleCount++;
        });

        if (emptyFilterRow) {
          emptyFilterRow.classList.toggle('hidden', visibleCount > 0);
        }
      };

      searchInput.addEventListener('input', applyFilter);
      if (searchInput.value.trim() !== '') applyFilter();
    }

    if (stokForm && submitBtn) {
      let submitting = false;
      stokForm.addEventListener('submit', (e) => {
        if (submitting) {
          e.preventDefault();
          return;
        }
        submitting = true;
        submitBtn.disabled = true;
        submitBtn.classList.add('opacity-60', 'cursor-not-allowed');
        submitBtn.textContent = 'Menyimpan...';
      });
    }
  });
</script>
@endsection
