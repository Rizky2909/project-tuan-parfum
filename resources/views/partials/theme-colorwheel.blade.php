<div class="relative inline-block" id="tp-colorwheel-widget">
  <!-- Tombol Color Wheel (Selalu terlihat di Navbar) -->
  <button type="button"
          id="tp-cw-toggle"
          aria-expanded="false"
          aria-controls="tp-cw-popover"
          title="Ubah Warna Background atau Navbar"
          class="inline-flex items-center gap-2 px-2.5 sm:px-3 py-1.5 rounded-full bg-[#101623] border border-[#C9A227]/60 hover:border-[#DFB942] text-[#E8ECF2] text-[11px] font-semibold tracking-wider uppercase shadow-sm transition-all cursor-pointer select-none">
    <span class="tp-colorwheel-icon w-4 h-4 sm:w-[18px] sm:h-[18px] rounded-full border border-white/40 flex items-center justify-center shrink-0">
      <span class="w-1.5 h-1.5 rounded-full bg-[#101623]"></span>
    </span>
    <span class="hidden sm:inline">Warna</span>
    <span class="flex items-center gap-1 pl-0.5 border-l border-white/15">
      <span id="tp-cw-dot-bg" class="w-2.5 h-2.5 rounded-full border border-white/40" style="background-color: #0A0E17;" title="Warna Background"></span>
      <span id="tp-cw-dot-nav" class="w-2.5 h-2.5 rounded-full border border-white/40" style="background-color: #0D121D;" title="Warna Navbar"></span>
    </span>
  </button>

  <!-- Popover Color Wheel -->
  <div id="tp-cw-popover"
       role="dialog"
       aria-label="Pengaturan Warna Background dan Navbar"
       class="hidden fixed sm:absolute right-3 sm:right-0 top-16 sm:top-full sm:mt-2.5 w-[290px] sm:w-[308px] rounded-sm bg-[#101623] border border-[#C9A227]/50 shadow-2xl p-4 z-[120] text-[#E8ECF2] normal-case tracking-normal">

    <!-- Header Popover -->
    <div class="flex items-center justify-between pb-2.5 mb-3 border-b border-white/10">
      <div class="flex items-center gap-2">
        <span class="tp-colorwheel-icon w-3.5 h-3.5 rounded-full border border-white/40 inline-block"></span>
        <span class="text-xs font-semibold uppercase tracking-[0.14em] text-white">Color Wheel Tema</span>
      </div>
      <button type="button" id="tp-cw-close" class="text-[#A0AAB9] hover:text-white text-lg leading-none px-1 cursor-pointer" aria-label="Tutup">&times;</button>
    </div>

    <!-- Pilihan Target: Background atau Navbar -->
    <div class="grid grid-cols-2 gap-2 mb-3.5" role="tablist">
      <button type="button"
              id="tp-cw-tab-bg"
              data-target="bg"
              class="tp-cw-tab flex items-center justify-center gap-2 px-3 py-2 rounded-sm text-xs font-semibold border transition-all cursor-pointer">
        <span id="tp-cw-tab-dot-bg" class="w-3 h-3 rounded-full border border-white/50 shrink-0"></span>
        <span>Background</span>
      </button>
      <button type="button"
              id="tp-cw-tab-navbar"
              data-target="navbar"
              class="tp-cw-tab flex items-center justify-center gap-2 px-3 py-2 rounded-sm text-xs font-semibold border transition-all cursor-pointer">
        <span id="tp-cw-tab-dot-nav" class="w-3 h-3 rounded-full border border-white/50 shrink-0"></span>
        <span>Navbar</span>
      </button>
    </div>

    <!-- Area Color Wheel (Canvas Bulat) -->
    <div class="flex flex-col items-center mb-3.5">
      <div class="relative w-[184px] h-[184px] select-none touch-none rounded-full p-1 bg-white/10 ring-1 ring-[#C9A227]/40 shadow-lg">
        <canvas id="tp-cw-canvas" width="176" height="176" class="w-[176px] h-[176px] rounded-full cursor-crosshair block"></canvas>
        <div id="tp-cw-thumb"
             class="pointer-events-none absolute w-4 h-4 -ml-2 -mt-2 rounded-full border-2 border-white shadow-[0_0_0_2px_rgba(0,0,0,0.9)]"
             style="left: 50%; top: 50%;"></div>
      </div>
    </div>

    <!-- Slider Kecerahan (Brightness) -->
    <div class="mb-3.5">
      <div class="flex items-center justify-between text-[11px] text-[#A0AAB9] mb-1">
        <span>Kecerahan</span>
        <span id="tp-cw-val-label" class="font-mono text-white">9%</span>
      </div>
      <input type="range" id="tp-cw-brightness" min="0" max="100" value="9"
             class="w-full h-2 rounded-full appearance-none cursor-pointer accent-[#C9A227] border border-white/15">
    </div>

    <!-- Input Hex & Pemilih Sistem -->
    <div class="flex items-center gap-2 mb-3.5">
      <span id="tp-cw-preview" class="w-8 h-8 rounded-sm border border-white/25 shrink-0 shadow-inner" style="background-color: #0A0E17;" title="Pratinjau warna terpilih"></span>
      <div class="flex-1 flex items-center bg-[#0A0E17] border border-white/15 rounded-sm px-2.5 py-1.5 focus-within:border-[#C9A227]">
        <span class="text-[11px] text-[#6E7889] mr-1.5 select-none">HEX</span>
        <input type="text"
               id="tp-cw-hex"
               maxlength="7"
               value="#0A0E17"
               spellcheck="false"
               class="w-full bg-transparent text-xs font-mono text-white uppercase focus:outline-none">
      </div>
      <label class="relative w-9 h-8 rounded-sm border border-white/20 overflow-hidden cursor-pointer shrink-0 flex items-center justify-center" title="Buka pemilih warna bawaan">
        <input type="color" id="tp-cw-native" value="#0A0E17" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
        <i class="bi bi-eyedropper text-xs text-white pointer-events-none"></i>
        <span id="tp-cw-native-bg" class="absolute inset-0 -z-10" style="background-color: #0A0E17;"></span>
      </label>
    </div>

    <!-- Preset Cepat -->
    <div class="mb-3.5">
      <span class="block text-[10px] uppercase tracking-wider text-[#A0AAB9] mb-1.5">Pilihan Cepat</span>
      <div class="grid grid-cols-6 gap-2">
        @php
          $presets = [
            ['hex' => '#0A0E17', 'name' => 'Obsidian Default'],
            ['hex' => '#0D1B2A', 'name' => 'Royal Navy'],
            ['hex' => '#0A1F1C', 'name' => 'Deep Emerald'],
            ['hex' => '#240B14', 'name' => 'Burgundy Velvet'],
            ['hex' => '#1E162B', 'name' => 'Midnight Plum'],
            ['hex' => '#F4EFE6', 'name' => 'Ivory Cream'],
          ];
        @endphp
        @foreach($presets as $preset)
          <button type="button"
                  data-preset="{{ $preset['hex'] }}"
                  title="{{ $preset['name'] }} ({{ $preset['hex'] }})"
                  class="tp-cw-preset w-full h-7 rounded-sm border border-white/25 hover:scale-105 hover:border-[#C9A227] transition-transform cursor-pointer"
                  style="background-color: {{ $preset['hex'] }};"></button>
        @endforeach
      </div>
    </div>

    <!-- Aksi Reset -->
    <div class="pt-2.5 border-t border-white/10 flex items-center justify-between gap-2">
      <button type="button" id="tp-cw-reset-active"
              class="px-2.5 py-1.5 rounded-sm border border-white/15 hover:border-[#C9A227] text-[11px] font-medium text-[#A0AAB9] hover:text-white transition-colors cursor-pointer">
        Reset Pilihan Ini
      </button>
      <button type="button" id="tp-cw-reset-all"
              class="px-2.5 py-1.5 rounded-sm border border-red-500/30 hover:border-red-400 text-[11px] font-medium text-[#F87171] hover:text-white transition-colors cursor-pointer">
        Reset Semua
      </button>
    </div>

  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', () => {
    const STORAGE_KEY = 'tp_theme_colors_v1';
    const DEFAULTS = { bg: '#0A0E17', navbar: '#0D121D' };

    const toggleBtn = document.getElementById('tp-cw-toggle');
    const popover = document.getElementById('tp-cw-popover');
    const closeBtn = document.getElementById('tp-cw-close');
    const tabBg = document.getElementById('tp-cw-tab-bg');
    const tabNavbar = document.getElementById('tp-cw-tab-navbar');
    const canvas = document.getElementById('tp-cw-canvas');
    const thumb = document.getElementById('tp-cw-thumb');
    const brightnessInput = document.getElementById('tp-cw-brightness');
    const valLabel = document.getElementById('tp-cw-val-label');
    const hexInput = document.getElementById('tp-cw-hex');
    const previewSwatch = document.getElementById('tp-cw-preview');
    const nativeInput = document.getElementById('tp-cw-native');
    const nativeBg = document.getElementById('tp-cw-native-bg');
    const dotBg = document.getElementById('tp-cw-dot-bg');
    const dotNav = document.getElementById('tp-cw-dot-nav');
    const tabDotBg = document.getElementById('tp-cw-tab-dot-bg');
    const tabDotNav = document.getElementById('tp-cw-tab-dot-nav');
    const resetActiveBtn = document.getElementById('tp-cw-reset-active');
    const resetAllBtn = document.getElementById('tp-cw-reset-all');

    if (!toggleBtn || !popover || !canvas) return;

    const ctx = canvas.getContext('2d');
    const SIZE = canvas.width;
    const CENTER = SIZE / 2;
    const RADIUS = CENTER - 2;

    let activeTarget = 'bg';
    let currentHsv = { h: 222, s: 0.56, v: 0.09 };
    let userAdjustedBrightness = false;
    let wheelDrawn = false;
    let savedColors = loadColors();

    function loadColors() {
      try {
        const raw = JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}');
        return {
          bg: /^#[0-9a-fA-F]{6}$/.test(raw.bg) ? raw.bg.toUpperCase() : null,
          navbar: /^#[0-9a-fA-F]{6}$/.test(raw.navbar) ? raw.navbar.toUpperCase() : null,
        };
      } catch (e) {
        return { bg: null, navbar: null };
      }
    }

    function saveAndApply() {
      try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(savedColors));
      } catch (e) {
        // Abaikan jika storage penuh
      }
      if (typeof window.__tpApplyThemeColors === 'function') {
        window.__tpApplyThemeColors(savedColors);
      }
      syncSwatches();
    }

    function hsvToRgb(h, s, v) {
      const c = v * s;
      const x = c * (1 - Math.abs(((h / 60) % 2) - 1));
      const m = v - c;
      let r1 = 0, g1 = 0, b1 = 0;
      if (h < 60) { r1 = c; g1 = x; }
      else if (h < 120) { r1 = x; g1 = c; }
      else if (h < 180) { g1 = c; b1 = x; }
      else if (h < 240) { g1 = x; b1 = c; }
      else if (h < 300) { r1 = x; b1 = c; }
      else { r1 = c; b1 = x; }
      return [
        Math.round((r1 + m) * 255),
        Math.round((g1 + m) * 255),
        Math.round((b1 + m) * 255),
      ];
    }

    function rgbToHex(r, g, b) {
      return '#' + [r, g, b].map(n => n.toString(16).padStart(2, '0')).join('').toUpperCase();
    }

    function hsvToHex(h, s, v) {
      const [r, g, b] = hsvToRgb(h, s, v);
      return rgbToHex(r, g, b);
    }

    function hexToHsv(hex) {
      const r = parseInt(hex.slice(1, 3), 16) / 255;
      const g = parseInt(hex.slice(3, 5), 16) / 255;
      const b = parseInt(hex.slice(5, 7), 16) / 255;
      const max = Math.max(r, g, b);
      const min = Math.min(r, g, b);
      const d = max - min;
      let h = 0;
      if (d !== 0) {
        if (max === r) h = ((g - b) / d) % 6;
        else if (max === g) h = (b - r) / d + 2;
        else h = (r - g) / d + 4;
        h = Math.round(h * 60);
        if (h < 0) h += 360;
      }
      const s = max === 0 ? 0 : d / max;
      return { h, s, v: max };
    }

    function drawWheel() {
      if (wheelDrawn) return;
      const img = ctx.createImageData(SIZE, SIZE);
      const data = img.data;

      for (let y = 0; y < SIZE; y++) {
        for (let x = 0; x < SIZE; x++) {
          const dx = x - CENTER;
          const dy = y - CENTER;
          const dist = Math.hypot(dx, dy);
          const idx = (y * SIZE + x) * 4;

          if (dist <= RADIUS + 1) {
            const sat = Math.min(1, dist / RADIUS);
            let hue = (Math.atan2(dy, dx) * 180) / Math.PI;
            if (hue < 0) hue += 360;

            const [r, g, b] = hsvToRgb(hue, sat, 1);
            const alpha = dist <= RADIUS ? 255 : Math.max(0, Math.round((RADIUS + 1 - dist) * 255));
            data[idx] = r;
            data[idx + 1] = g;
            data[idx + 2] = b;
            data[idx + 3] = alpha;
          }
        }
      }
      ctx.putImageData(img, 0, 0);
      wheelDrawn = true;
    }

    function updateThumbAndSlider() {
      const angle = (currentHsv.h * Math.PI) / 180;
      const dist = currentHsv.s * RADIUS;
      const x = 4 + CENTER + dist * Math.cos(angle);
      const y = 4 + CENTER + dist * Math.sin(angle);

      thumb.style.left = `${x}px`;
      thumb.style.top = `${y}px`;

      const fullBrightHex = hsvToHex(currentHsv.h, currentHsv.s, 1);
      brightnessInput.style.background = `linear-gradient(to right, #000000, ${fullBrightHex})`;
      const pct = Math.round(currentHsv.v * 100);
      brightnessInput.value = String(pct);
      valLabel.textContent = `${pct}%`;
    }

    function syncInputsFromHex(hex) {
      hexInput.value = hex;
      if (previewSwatch) previewSwatch.style.backgroundColor = hex;
      nativeInput.value = hex;
      nativeBg.style.backgroundColor = hex;
    }

    function syncSwatches() {
      const effectiveBg = savedColors.bg || DEFAULTS.bg;
      const effectiveNav = savedColors.navbar || DEFAULTS.navbar;
      dotBg.style.backgroundColor = effectiveBg;
      tabDotBg.style.backgroundColor = effectiveBg;
      dotNav.style.backgroundColor = effectiveNav;
      tabDotNav.style.backgroundColor = effectiveNav;
    }

    function setActiveTab(target) {
      activeTarget = target;
      const isBg = target === 'bg';

      tabBg.className = `tp-cw-tab flex items-center justify-center gap-2 px-3 py-2 rounded-sm text-xs font-semibold border transition-all cursor-pointer ${
        isBg ? 'bg-[#C9A227]/20 border-[#C9A227] text-white' : 'bg-[#0A0E17] border-white/10 text-[#A0AAB9] hover:text-white'
      }`;
      tabNavbar.className = `tp-cw-tab flex items-center justify-center gap-2 px-3 py-2 rounded-sm text-xs font-semibold border transition-all cursor-pointer ${
        !isBg ? 'bg-[#C9A227]/20 border-[#C9A227] text-white' : 'bg-[#0A0E17] border-white/10 text-[#A0AAB9] hover:text-white'
      }`;

      const hex = savedColors[target] || DEFAULTS[target];
      userAdjustedBrightness = false;
      currentHsv = hexToHsv(hex);
      drawWheel();
      updateThumbAndSlider();
      syncInputsFromHex(hex);
    }

    function applyHexToActiveTarget(hex) {
      const normalized = hex.toUpperCase();
      savedColors[activeTarget] = normalized;
      syncInputsFromHex(normalized);
      saveAndApply();
    }

    function pickFromPointer(clientX, clientY) {
      const rect = canvas.getBoundingClientRect();
      const scaleX = SIZE / rect.width;
      const scaleY = SIZE / rect.height;
      const dx = (clientX - rect.left) * scaleX - CENTER;
      const dy = (clientY - rect.top) * scaleY - CENTER;

      const dist = Math.min(RADIUS, Math.hypot(dx, dy));
      let hue = (Math.atan2(dy, dx) * 180) / Math.PI;
      if (hue < 0) hue += 360;

      currentHsv.h = hue;
      currentHsv.s = dist / RADIUS;
      if (!userAdjustedBrightness && currentHsv.v < 0.45) {
        currentHsv.v = 0.65;
      }

      updateThumbAndSlider();
      applyHexToActiveTarget(hsvToHex(currentHsv.h, currentHsv.s, currentHsv.v));
    }

    // Event: Buka / tutup popover
    function openPopover() {
      popover.classList.remove('hidden');
      toggleBtn.setAttribute('aria-expanded', 'true');
      setActiveTab(activeTarget);
    }

    function closePopover() {
      popover.classList.add('hidden');
      toggleBtn.setAttribute('aria-expanded', 'false');
    }

    toggleBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      if (popover.classList.contains('hidden')) openPopover();
      else closePopover();
    });

    closeBtn.addEventListener('click', closePopover);

    document.addEventListener('click', (e) => {
      if (!popover.classList.contains('hidden') && !popover.contains(e.target) && !toggleBtn.contains(e.target)) {
        closePopover();
      }
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !popover.classList.contains('hidden')) {
        closePopover();
      }
    });

    // Event: Tab Background / Navbar
    tabBg.addEventListener('click', () => setActiveTab('bg'));
    tabNavbar.addEventListener('click', () => setActiveTab('navbar'));

    // Event: Drag / Klik pada Color Wheel Canvas
    let dragging = false;
    canvas.addEventListener('pointerdown', (e) => {
      dragging = true;
      canvas.setPointerCapture(e.pointerId);
      pickFromPointer(e.clientX, e.clientY);
    });
    canvas.addEventListener('pointermove', (e) => {
      if (dragging) pickFromPointer(e.clientX, e.clientY);
    });
    canvas.addEventListener('pointerup', () => { dragging = false; });
    canvas.addEventListener('pointercancel', () => { dragging = false; });

    // Event: Slider kecerahan
    brightnessInput.addEventListener('input', () => {
      userAdjustedBrightness = true;
      currentHsv.v = Number(brightnessInput.value) / 100;
      updateThumbAndSlider();
      applyHexToActiveTarget(hsvToHex(currentHsv.h, currentHsv.s, currentHsv.v));
    });

    // Event: Input Hex manual
    hexInput.addEventListener('input', () => {
      let val = hexInput.value.trim();
      if (val && !val.startsWith('#')) val = '#' + val;
      if (/^#[0-9a-fA-F]{6}$/.test(val)) {
        const upper = val.toUpperCase();
        currentHsv = hexToHsv(upper);
        updateThumbAndSlider();
        savedColors[activeTarget] = upper;
        if (previewSwatch) previewSwatch.style.backgroundColor = upper;
        nativeInput.value = upper;
        nativeBg.style.backgroundColor = upper;
        saveAndApply();
      }
    });

    // Event: Pemilih warna bawaan browser
    nativeInput.addEventListener('input', () => {
      const upper = nativeInput.value.toUpperCase();
      currentHsv = hexToHsv(upper);
      drawWheel();
      updateThumbAndSlider();
      applyHexToActiveTarget(upper);
    });

    // Event: Preset cepat
    popover.querySelectorAll('.tp-cw-preset').forEach((btn) => {
      btn.addEventListener('click', () => {
        const hex = btn.getAttribute('data-preset').toUpperCase();
        currentHsv = hexToHsv(hex);
        drawWheel();
        updateThumbAndSlider();
        applyHexToActiveTarget(hex);
      });
    });

    // Event: Reset
    resetActiveBtn.addEventListener('click', () => {
      savedColors[activeTarget] = null;
      saveAndApply();
      setActiveTab(activeTarget);
    });

    resetAllBtn.addEventListener('click', () => {
      savedColors = { bg: null, navbar: null };
      saveAndApply();
      setActiveTab(activeTarget);
    });

    // Inisialisasi awal
    syncSwatches();
    setActiveTab('bg');
  });
</script>
