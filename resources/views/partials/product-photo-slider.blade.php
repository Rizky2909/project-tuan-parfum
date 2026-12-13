@php
  $photos = $parfum->gallery_photos ?? [];
  $photoCount = count($photos);
  $variant = $variant ?? 'card';
  $href = $href ?? null;
  $stockMode = $stockMode ?? 'katalog';
@endphp

@if($variant === 'detail')
  <div data-tp-slider-root class="space-y-3">
    <div data-tp-detail-media class="card-luxury card-interactive aspect-[3/4] w-full rounded-sm overflow-hidden bg-[#131824] relative border border-white/10 flex items-center justify-center group">
      @if($photoCount > 0)
        <div data-tp-slider-track class="flex w-full h-full overflow-x-auto snap-x snap-mandatory scroll-smooth tp-no-scrollbar cursor-grab active:cursor-grabbing">
          @foreach($photos as $idx => $photoPath)
            <div data-tp-slider-slide class="w-full h-full shrink-0 snap-center relative overflow-hidden">
              <img src="{{ asset($photoPath) }}"
                   alt="{{ $parfum->nama }} – Foto {{ $idx + 1 }}"
                   data-tp-detail-zoom
                   draggable="false"
                   class="w-full h-full object-cover select-none">
            </div>
          @endforeach
        </div>

        <!-- Overlay Kategori & Volume -->
        <div class="absolute top-4 left-4 right-4 flex justify-between items-center pointer-events-none z-10">
          <span class="px-2.5 py-1 bg-[#0A0E17]/80 backdrop-blur-sm border border-white/10 text-xs uppercase font-semibold text-white">
            {{ $parfum->kategori }}
          </span>
          <div class="flex items-center gap-2">
            @if($photoCount > 1)
              <span data-tp-slider-counter class="px-2.5 py-1 bg-[#0A0E17]/80 backdrop-blur-sm border border-[#C9A227]/40 text-xs font-mono font-semibold text-[#C9A227] tabular-nums">
                1 / {{ $photoCount }}
              </span>
            @endif
            <span class="px-2.5 py-1 bg-[#0A0E17]/80 backdrop-blur-sm border border-white/10 text-xs uppercase font-medium text-[#A0AAB9]">
              {{ $parfum->volume }} ml
            </span>
          </div>
        </div>

        @if($photoCount > 1)
          <!-- Tombol Navigasi Slide -->
          <button type="button"
                  data-tp-slider-prev
                  aria-label="Foto sebelumnya"
                  class="absolute left-3 top-1/2 -translate-y-1/2 z-20 w-9 h-9 rounded-full bg-[#0A0E17]/80 border border-white/20 hover:border-[#C9A227] text-white hover:text-[#C9A227] flex items-center justify-center transition-all shadow-lg cursor-pointer">
            <i class="bi bi-chevron-left text-sm"></i>
          </button>
          <button type="button"
                  data-tp-slider-next
                  aria-label="Foto berikutnya"
                  class="absolute right-3 top-1/2 -translate-y-1/2 z-20 w-9 h-9 rounded-full bg-[#0A0E17]/80 border border-white/20 hover:border-[#C9A227] text-white hover:text-[#C9A227] flex items-center justify-center transition-all shadow-lg cursor-pointer">
            <i class="bi bi-chevron-right text-sm"></i>
          </button>

          <!-- Indikator Dots -->
          <div class="absolute bottom-3 left-1/2 -translate-x-1/2 z-20 flex items-center gap-1.5 px-2.5 py-1.5 rounded-full bg-[#0A0E17]/75 backdrop-blur-sm border border-white/10">
            @foreach($photos as $idx => $photoPath)
              <button type="button"
                      data-tp-slider-dot
                      aria-label="Pilih foto {{ $idx + 1 }}"
                      class="h-1.5 rounded-full transition-all duration-300 cursor-pointer {{ $idx === 0 ? 'w-4 bg-[#C9A227]' : 'w-1.5 bg-white/40 hover:bg-white/70' }}">
              </button>
            @endforeach
          </div>
        @endif
      @else
        <!-- Placeholder Siluet Botol -->
        <div data-tp-detail-zoom class="w-full h-full p-8 flex flex-col justify-between items-center text-center">
          <div class="w-full flex justify-between items-center text-xs text-[#A0AAB9] uppercase tracking-wider">
            <span class="px-2.5 py-1 bg-[#0A0E17] border border-white/10 text-white font-medium">
              {{ $parfum->kategori }}
            </span>
            <span>{{ $parfum->volume }} ml</span>
          </div>

          <div class="my-auto flex flex-col items-center">
            <svg data-tp-bottle-svg class="w-16 h-24 stroke-[#C9A227] fill-none stroke-[1.2] mb-3 opacity-85 group-hover:opacity-100 group-hover:scale-105 transition-all duration-300" viewBox="0 0 24 38">
              <rect x="7" y="2" width="10" height="6" rx="0.5" stroke="currentColor"/>
              <rect x="9" y="8" width="6" height="2" stroke="currentColor"/>
              <rect x="3" y="10" width="18" height="25" rx="1" stroke="currentColor"/>
              <rect x="6" y="15" width="12" height="15" rx="0.5" stroke="currentColor" stroke-dasharray="1 1" opacity="0.6"/>
              <text x="12" y="24" text-anchor="middle" font-size="5" fill="#C9A227" font-family="serif" font-weight="bold">TP</text>
            </svg>
            <span class="font-serif text-lg text-white font-semibold tracking-wider block">
              {{ $parfum->nama }}
            </span>
            <span class="text-[10px] uppercase tracking-[0.28em] text-[#C9A227] mt-1 font-sans">
              Tuan Parfum Padang
            </span>
          </div>

          <div class="w-full text-center text-xs text-[#6E7889]">
            Format Botol Rasio 3:4 Vertikal
          </div>
        </div>
      @endif
    </div>

    @if($photoCount > 1)
      <!-- Strip Thumbnail yang Bisa Digulir -->
      <div class="flex items-center gap-2.5 overflow-x-auto pb-1 tp-no-scrollbar">
        @foreach($photos as $idx => $photoPath)
          <button type="button"
                  data-tp-slider-thumb
                  aria-label="Pratinjau foto {{ $idx + 1 }}"
                  class="shrink-0 w-16 aspect-[3/4] rounded-sm overflow-hidden border transition-all cursor-pointer bg-[#131824] {{ $idx === 0 ? 'border-[#C9A227] ring-1 ring-[#C9A227]/60 opacity-100' : 'border-white/15 opacity-65 hover:opacity-100' }}">
            <img src="{{ asset($photoPath) }}" alt="Thumbnail {{ $idx + 1 }}" class="w-full h-full object-cover" draggable="false">
          </button>
        @endforeach
      </div>
    @endif
  </div>
@else
  {{-- Mode Kartu (Beranda, Katalog, Admin Grid) --}}
  <div data-tp-slider-root class="relative aspect-[3/4] w-full overflow-hidden bg-[#151B28]">
    @if($photoCount > 0)
      <div data-tp-slider-track class="flex w-full h-full overflow-x-auto snap-x snap-mandatory scroll-smooth tp-no-scrollbar">
        @foreach($photos as $idx => $photoPath)
          <div data-tp-slider-slide class="w-full h-full shrink-0 snap-center relative overflow-hidden">
            @if($href)
              <a href="{{ $href }}" class="block w-full h-full">
                <img src="{{ asset($photoPath) }}"
                     alt="{{ $parfum->nama }} – Foto {{ $idx + 1 }}"
                     draggable="false"
                     class="w-full h-full object-cover object-center img-zoom-smooth select-none">
              </a>
            @else
              <img src="{{ asset($photoPath) }}"
                   alt="{{ $parfum->nama }} – Foto {{ $idx + 1 }}"
                   draggable="false"
                   class="w-full h-full object-cover object-center select-none">
            @endif
          </div>
        @endforeach
      </div>

      @if($photoCount > 1)
        <!-- Badge Hitungan Foto -->
        <div class="absolute top-2.5 right-2.5 z-20 pointer-events-none">
          <span data-tp-slider-counter class="px-2 py-0.5 rounded-sm bg-[#0A0E17]/80 backdrop-blur-sm border border-[#C9A227]/40 text-[10px] font-mono font-semibold text-[#C9A227] tabular-nums">
            1 / {{ $photoCount }}
          </span>
        </div>

        <!-- Panah Kiri / Kanan -->
        <button type="button"
                data-tp-slider-prev
                aria-label="Foto sebelumnya"
                class="absolute left-2 top-1/2 -translate-y-1/2 z-20 w-7 h-7 rounded-full bg-[#0A0E17]/80 border border-white/20 hover:border-[#C9A227] text-white hover:text-[#C9A227] flex items-center justify-center transition-all opacity-85 md:opacity-0 md:group-hover:opacity-100 cursor-pointer shadow">
          <i class="bi bi-chevron-left text-xs"></i>
        </button>
        <button type="button"
                data-tp-slider-next
                aria-label="Foto berikutnya"
                class="absolute right-2 top-1/2 -translate-y-1/2 z-20 w-7 h-7 rounded-full bg-[#0A0E17]/80 border border-white/20 hover:border-[#C9A227] text-white hover:text-[#C9A227] flex items-center justify-center transition-all opacity-85 md:opacity-0 md:group-hover:opacity-100 cursor-pointer shadow">
          <i class="bi bi-chevron-right text-xs"></i>
        </button>

        <!-- Dots Indikator -->
        <div class="absolute bottom-2.5 left-1/2 -translate-x-1/2 z-20 flex items-center gap-1 px-2 py-1 rounded-full bg-[#0A0E17]/75 backdrop-blur-sm border border-white/10">
          @foreach($photos as $idx => $photoPath)
            <button type="button"
                    data-tp-slider-dot
                    aria-label="Foto {{ $idx + 1 }}"
                    class="h-1.5 rounded-full transition-all duration-300 cursor-pointer {{ $idx === 0 ? 'w-4 bg-[#C9A227]' : 'w-1.5 bg-white/40 hover:bg-white/70' }}">
            </button>
          @endforeach
        </div>
      @endif
    @else
      @php
        $placeholderTag = $href ? 'a' : 'div';
      @endphp
      <{{ $placeholderTag }} @if($href) href="{{ $href }}" @endif
         class="w-full h-full bg-[#131824] p-5 flex flex-col justify-between items-center text-center relative border-b border-white/5 group-hover:bg-[#161D2C] transition-colors">
        <div class="w-full flex justify-between items-center text-[10px] text-[#9AA3B2] uppercase tracking-wider">
          <span class="px-2 py-0.5 bg-[#0A0E17] border border-white/10 text-white font-medium">
            {{ $parfum->kategori }}
          </span>
          <span>{{ $parfum->volume }} ml</span>
        </div>

        <div class="my-auto flex flex-col items-center">
          <svg data-tp-bottle-svg class="w-9 h-14 stroke-[#C9A227] fill-none stroke-[1.2] mb-2.5 opacity-80 group-hover:opacity-100 group-hover:scale-105 transition-all duration-300" viewBox="0 0 24 38">
            <rect x="7" y="2" width="10" height="6" rx="0.5" stroke="currentColor"/>
            <rect x="9" y="8" width="6" height="2" stroke="currentColor"/>
            <rect x="3" y="10" width="18" height="25" rx="1" stroke="currentColor"/>
            <rect x="6" y="15" width="12" height="15" rx="0.5" stroke="currentColor" stroke-dasharray="1 1" opacity="0.6"/>
            <text x="12" y="24" text-anchor="middle" font-size="5" fill="#C9A227" font-family="serif" font-weight="bold">TP</text>
          </svg>
          <span class="font-serif text-sm text-white font-semibold tracking-wider block leading-tight">
            {{ $parfum->nama }}
          </span>
          <span class="text-[9px] uppercase tracking-[0.25em] text-[#C9A227] mt-1 font-sans">
            Tuan Parfum
          </span>
        </div>

        @if($stockMode === 'admin')
          <div class="w-full text-right text-[9px] text-[#6E7889]">
            Foto Belum Diunggah
          </div>
        @else
          <div class="w-full text-left text-[9px]">
            @if($parfum->stok > 5)
              <span class="text-emerald-400 font-medium inline-flex items-center">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 mr-1.5 animate-soft-pulse"></span>
                Tersedia ({{ $parfum->stok }} Botol)
              </span>
            @elseif($parfum->stok > 0)
              <span class="text-amber-400 font-medium inline-flex items-center">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-400 mr-1.5 animate-soft-pulse"></span>
                Sisa {{ $parfum->stok }} Botol
              </span>
            @else
              <span class="text-red-400 font-medium inline-flex items-center">
                <span class="w-1.5 h-1.5 rounded-full bg-red-400 mr-1.5"></span>
                Stok Habis
              </span>
            @endif
          </div>
        @endif
      </{{ $placeholderTag }}>
    @endif
  </div>
@endif
