@extends('layouts.admin')

@section('title', isset($parfum) ? 'Ubah Koleksi Parfum' : 'Tambah Koleksi Parfum Baru')

@section('content')
<div class="space-y-8 max-w-4xl">

  <!-- Header -->
  <div class="reveal-on-scroll border-b border-white/10 pb-4 flex justify-between items-center">
    <div>
      <h2 class="font-serif text-2xl sm:text-3xl font-bold text-white tracking-wide">
        {{ isset($parfum) ? 'Ubah Parfum: ' . $parfum->nama : 'Tambah Koleksi Parfum Baru' }}
      </h2>
      <p class="text-xs text-[#9AA3B2] uppercase tracking-[0.16em] mt-1">
        Input spesifikasi aroma, volume, harga, dan visual kemasan
      </p>
    </div>
    <a href="{{ route('admin.parfum') }}" class="text-xs text-[#9AA3B2] hover:text-[#C9A227] uppercase tracking-wider transition-colors">
      &larr; Kembali ke Inventaris
    </a>
  </div>

  <!-- Error Alerts -->
  @if($errors->any())
    <div class="reveal-on-scroll p-4 rounded-sm bg-red-500/10 border border-red-500/30 text-red-300 text-xs tracking-wide">
      <ul class="list-disc list-inside space-y-1">
        @foreach($errors->all() as $err)
          <li>{{ $err }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <!-- Form -->
  <form id="parfum-form"
        action="{{ isset($parfum) ? route('admin.parfum.update', $parfum->id) : route('admin.parfum.store') }}"
        method="POST"
        enctype="multipart/form-data"
        class="reveal-on-scroll card-luxury p-6 sm:p-8 rounded-sm space-y-6">
    @csrf
    @if(isset($parfum))
      @method('PUT')
    @endif

    <div class="grid grid-cols-1 md:grid-cols-12 gap-8 items-start">

      <!-- Left Column: Specs -->
      <div class="md:col-span-7 space-y-5">
        <div>
          <label class="form-label">Nama Parfum / Varian Extrait</label>
          <input type="text" name="nama" required
                 value="{{ old('nama', $parfum->nama ?? '') }}"
                 placeholder="Contoh: Oud Imperial Extrait"
                 class="form-control">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="form-label">Kategori Aroma</label>
            <select name="kategori" class="form-select">
              @php
                $currentCat = old('kategori', $parfum->kategori ?? 'Unisex');
              @endphp
              <option value="Unisex" {{ $currentCat == 'Unisex' ? 'selected' : '' }}>Unisex</option>
              <option value="Pria" {{ $currentCat == 'Pria' ? 'selected' : '' }}>Pria</option>
              <option value="Wanita" {{ $currentCat == 'Wanita' ? 'selected' : '' }}>Wanita</option>
              <option value="Koleksi Eksklusif" {{ $currentCat == 'Koleksi Eksklusif' ? 'selected' : '' }}>Koleksi Eksklusif</option>
            </select>
          </div>

          <div>
            <label class="form-label">Volume (ml)</label>
            <input type="number" name="volume" required min="1"
                   value="{{ old('volume', $parfum->volume ?? 100) }}"
                   placeholder="100"
                   class="form-control">
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="form-label">Harga (Rp)</label>
            <input type="number" name="harga" required min="0" step="1"
                   value="{{ old('harga', $parfum->harga ?? 125000) }}"
                   placeholder="150000"
                   class="form-control">
          </div>

          <div>
            <label class="form-label">Stok Awal (Botol)</label>
            <input type="number" name="stok" required min="0"
                   value="{{ old('stok', $parfum->stok ?? 15) }}"
                   placeholder="20"
                   class="form-control">
          </div>
        </div>

        <div>
          <label class="form-label">Deskripsi & Karakteristik Notes</label>
          <textarea name="deskripsi" rows="4"
                    placeholder="Jelaskan aroma piramida (top, heart, base notes) dan ketahanan extrait..."
                    class="form-control">{{ old('deskripsi', $parfum->deskripsi ?? '') }}</textarea>
        </div>
      </div>

      <!-- Right Column: Multi-Photo Upload & Scrollable Preview -->
      <div class="md:col-span-5 space-y-4">
        <div class="flex items-center justify-between">
          <label class="form-label mb-0">Galeri Foto Produk (Bisa Digulir)</label>
          <span id="preview-photo-count" class="text-[11px] text-[#C9A227] font-mono">
            {{ isset($parfum) ? count($parfum->gallery_photos) : 0 }} foto
          </span>
        </div>

        <!-- Preview Box 3:4 (Mendukung Multi-Slide Scrollable) -->
        <div class="aspect-[3/4] max-w-[240px] mx-auto w-full rounded-sm overflow-hidden border border-white/10 bg-[#131824] relative">
          <div id="form-preview-track" class="flex w-full h-full overflow-x-auto snap-x snap-mandatory scroll-smooth tp-no-scrollbar">
            @if(isset($parfum) && count($parfum->gallery_photos) > 0)
              @foreach($parfum->gallery_photos as $idx => $photoPath)
                <div class="w-full h-full shrink-0 snap-center relative">
                  <img src="{{ asset($photoPath) }}" alt="Foto {{ $idx + 1 }}" class="w-full h-full object-cover">
                </div>
              @endforeach
            @else
              <div id="form-preview-placeholder" class="w-full h-full shrink-0 p-4 flex flex-col justify-between items-center text-center">
                <div class="w-full flex justify-between items-center text-[10px] text-[#9AA3B2]">
                  <span class="px-2 py-0.5 bg-[#0A0E17] border border-white/10 text-white font-medium uppercase">Kategori</span>
                  <span>100 ml</span>
                </div>
                <div class="my-auto flex flex-col items-center">
                  <svg class="w-8 h-12 stroke-[#C9A227] fill-none stroke-[1.2] mb-2" viewBox="0 0 24 38">
                    <rect x="7" y="2" width="10" height="6" rx="0.5" stroke="currentColor"/>
                    <rect x="9" y="8" width="6" height="2" stroke="currentColor"/>
                    <rect x="3" y="10" width="18" height="25" rx="1" stroke="currentColor"/>
                    <text x="12" y="24" text-anchor="middle" font-size="5" fill="#C9A227" font-family="serif" font-weight="bold">TP</text>
                  </svg>
                  <span class="font-serif text-sm text-white font-semibold tracking-wider block">Preview Botol</span>
                  <span class="text-[9px] uppercase tracking-wider text-[#C9A227] mt-0.5">Tuan Parfum</span>
                </div>
                <div class="text-[9px] text-[#9AA3B2]/60 text-right w-full">Rasio 3:4 Vertikal</div>
              </div>
            @endif
          </div>
          <button type="button" id="form-preview-prev" class="hidden absolute left-2 top-1/2 -translate-y-1/2 w-7 h-7 rounded-full bg-[#0A0E17]/80 border border-white/20 text-white hover:text-[#C9A227] items-center justify-center cursor-pointer">
            <i class="bi bi-chevron-left text-xs"></i>
          </button>
          <button type="button" id="form-preview-next" class="hidden absolute right-2 top-1/2 -translate-y-1/2 w-7 h-7 rounded-full bg-[#0A0E17]/80 border border-white/20 text-white hover:text-[#C9A227] items-center justify-center cursor-pointer">
            <i class="bi bi-chevron-right text-xs"></i>
          </button>
        </div>

        @if(isset($parfum) && $parfum->photos->isNotEmpty())
          <div class="space-y-2 pt-2 border-t border-white/10">
            <span class="block text-[11px] uppercase tracking-wider text-[#A0AAB9] font-semibold">
              Foto Tersimpan ({{ $parfum->photos->count() }})
            </span>
            <div class="flex items-center gap-2.5 overflow-x-auto pb-1.5">
              @foreach($parfum->photos as $photo)
                <div class="shrink-0 w-24 p-1.5 rounded-sm bg-[#161E2E] border border-white/10 space-y-1.5 text-[10px]">
                  <div class="aspect-[3/4] w-full rounded-sm overflow-hidden bg-black/30">
                    <img src="{{ asset($photo->path) }}" alt="Foto produk" class="w-full h-full object-cover">
                  </div>
                  <label class="flex items-center gap-1 text-[#E8ECF2] cursor-pointer">
                    <input type="radio" name="primary_photo_id" value="{{ $photo->id }}" {{ $photo->is_primary ? 'checked' : '' }} class="accent-[#C9A227]">
                    <span>Utama</span>
                  </label>
                  <label class="flex items-center gap-1 text-rose-300 cursor-pointer">
                    <input type="checkbox" name="delete_photos[]" value="{{ $photo->id }}" class="accent-rose-500">
                    <span>Hapus</span>
                  </label>
                </div>
              @endforeach
            </div>
          </div>
        @endif

        <div>
          <label for="parfum-fotos-input" class="form-label text-xs">Unggah Foto Produk (Bisa Pilih Lebih dari 1)</label>
          <input type="file" id="parfum-fotos-input" name="fotos[]" accept="image/jpeg,image/png,image/webp" multiple class="form-control text-xs">
          <p class="text-[11px] text-[#9AA3B2] mt-1 font-light leading-relaxed">
            * Pilih 1 hingga 8 foto sekaligus (JPG, PNG, WEBP, maks 2 MB/foto). Pelanggan dapat menggulir/menggeser seluruh foto di katalog &amp; detail produk.
          </p>
        </div>

        <!-- Preview Foto Baru yang Dipilih -->
        <div id="new-fotos-strip" class="hidden space-y-1.5 pt-1">
          <span class="block text-[11px] uppercase tracking-wider text-[#C9A227] font-semibold">Foto Baru Dipilih:</span>
          <div id="new-fotos-list" class="flex items-center gap-2 overflow-x-auto pb-1"></div>
        </div>
      </div>

    </div>

    <!-- Actions -->
    <div class="pt-6 border-t border-white/10 flex items-center gap-4">
      <button type="submit" id="parfum-submit-btn" class="btn-gold px-8 py-3 rounded-sm text-xs font-semibold uppercase tracking-[0.16em] shadow-md">
        {{ isset($parfum) ? 'Perbarui Data Parfum' : 'Simpan Koleksi Parfum' }}
      </button>
      <a href="{{ route('admin.parfum') }}" class="px-6 py-3 rounded-sm border border-white/10 text-xs font-semibold uppercase tracking-[0.16em] text-[#9AA3B2] hover:text-white transition-colors">
        Batal
      </a>
    </div>

  </form>

</div>

<script>
  document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('parfum-form');
    const submitBtn = document.getElementById('parfum-submit-btn');
    const fotosInput = document.getElementById('parfum-fotos-input');
    const previewTrack = document.getElementById('form-preview-track');
    const previewCount = document.getElementById('preview-photo-count');
    const prevBtn = document.getElementById('form-preview-prev');
    const nextBtn = document.getElementById('form-preview-next');
    const newStrip = document.getElementById('new-fotos-strip');
    const newList = document.getElementById('new-fotos-list');

    const initialSlides = previewTrack ? Array.from(previewTrack.children).map((el) => el.outerHTML) : [];
    const existingCount = {{ isset($parfum) ? count($parfum->gallery_photos) : 0 }};

    function updateNavButtons(totalCount) {
      const show = totalCount > 1;
      [prevBtn, nextBtn].forEach((btn) => {
        if (!btn) return;
        btn.classList.toggle('hidden', !show);
        btn.classList.toggle('flex', show);
      });
    }

    updateNavButtons(existingCount);

    if (prevBtn && previewTrack) {
      prevBtn.addEventListener('click', () => {
        previewTrack.scrollBy({ left: -previewTrack.clientWidth, behavior: 'smooth' });
      });
    }
    if (nextBtn && previewTrack) {
      nextBtn.addEventListener('click', () => {
        previewTrack.scrollBy({ left: previewTrack.clientWidth, behavior: 'smooth' });
      });
    }

    if (fotosInput && previewTrack) {
      fotosInput.addEventListener('change', () => {
        const files = Array.from(fotosInput.files || []);
        if (files.length === 0) {
          previewTrack.innerHTML = initialSlides.join('');
          if (previewCount) previewCount.textContent = `${existingCount} foto`;
          if (newStrip) newStrip.classList.add('hidden');
          updateNavButtons(existingCount);
          return;
        }

        const existingOnly = existingCount > 0 ? initialSlides : [];
        const newSlideHtml = [];
        const thumbHtml = [];

        files.forEach((file, idx) => {
          const url = URL.createObjectURL(file);
          newSlideHtml.push(`
            <div class="w-full h-full shrink-0 snap-center relative">
              <img src="${url}" alt="Baru ${idx + 1}" class="w-full h-full object-cover">
            </div>
          `);
          thumbHtml.push(`
            <div class="shrink-0 w-14 aspect-[3/4] rounded-sm overflow-hidden border border-[#C9A227]/50 bg-black/30">
              <img src="${url}" alt="Baru ${idx + 1}" class="w-full h-full object-cover">
            </div>
          `);
        });

        previewTrack.innerHTML = existingOnly.concat(newSlideHtml).join('');
        const total = existingCount + files.length;
        if (previewCount) previewCount.textContent = `${total} foto`;
        if (newStrip && newList) {
          newList.innerHTML = thumbHtml.join('');
          newStrip.classList.remove('hidden');
        }
        updateNavButtons(total);
        previewTrack.scrollTo({ left: existingCount * previewTrack.clientWidth, behavior: 'smooth' });
      });
    }

    if (!form || !submitBtn) return;

    let isSubmitting = false;
    form.addEventListener('submit', (event) => {
      if (isSubmitting) {
        event.preventDefault();
        return;
      }
      isSubmitting = true;
      submitBtn.disabled = true;
      submitBtn.classList.add('opacity-60', 'cursor-not-allowed');
      submitBtn.textContent = 'Menyimpan...';
    });
  });
</script>
@endsection
