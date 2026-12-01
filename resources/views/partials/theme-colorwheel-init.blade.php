<style id="tp-theme-colorwheel-styles">
  /* Override Background & Navbar saat pengguna memilih warna kustom */
  html[data-tp-custom-bg="1"] body {
    background-color: var(--tp-bg-color) !important;
  }

  html[data-tp-custom-bg="1"] footer.tp-footer {
    background-color: var(--tp-bg-color) !important;
  }

  html[data-tp-custom-navbar="1"] .tp-navbar,
  html[data-tp-custom-navbar="1"] .tp-navbar-drawer {
    background-color: var(--tp-navbar-color) !important;
  }

  /* Penyesuaian kontras otomatis saat warna Navbar terang */
  html[data-tp-navbar-tone="light"] .tp-navbar,
  html[data-tp-navbar-tone="light"] .tp-navbar-drawer {
    border-color: rgba(17, 24, 39, 0.16) !important;
  }

  html[data-tp-navbar-tone="light"] .tp-navbar a:not(.bg-\[\#C9A227\]):not(.bg-\[\#60A5FA\]):not(#tp-cw-popover *),
  html[data-tp-navbar-tone="light"] .tp-navbar button:not(#tp-cw-toggle):not(#tp-cw-popover *),
  html[data-tp-navbar-tone="light"] .tp-navbar span:not(.bg-\[\#C9A227\]):not(#tp-cw-toggle *):not(#tp-cw-popover *),
  html[data-tp-navbar-tone="light"] .tp-navbar strong:not(#tp-cw-popover *),
  html[data-tp-navbar-tone="light"] .tp-navbar-drawer a:not(.bg-\[\#C9A227\]),
  html[data-tp-navbar-tone="light"] .tp-navbar-drawer button,
  html[data-tp-navbar-tone="light"] .tp-navbar-drawer span:not(.bg-\[\#C9A227\]) {
    color: #111827 !important;
  }

  html[data-tp-navbar-tone="light"] .tp-navbar .text-\[\#C9A227\]:not(#tp-cw-toggle *):not(#tp-cw-popover *),
  html[data-tp-navbar-tone="light"] .tp-navbar-drawer .text-\[\#C9A227\] {
    color: #8A6508 !important;
  }

  /* Penyesuaian kontras otomatis saat warna Background terang (tanpa mengubah kartu gelap) */
  html[data-tp-bg-tone="light"] footer.tp-footer,
  html[data-tp-bg-tone="light"] footer.tp-footer h6,
  html[data-tp-bg-tone="light"] footer.tp-footer p,
  html[data-tp-bg-tone="light"] footer.tp-footer a,
  html[data-tp-bg-tone="light"] footer.tp-footer span:not(.text-\[\#C9A227\]) {
    color: #1E293B !important;
  }

  html[data-tp-bg-tone="light"] footer.tp-footer .text-\[\#C9A227\] {
    color: #8A6508 !important;
  }

  html[data-tp-bg-tone="light"] main h1,
  html[data-tp-bg-tone="light"] main h2,
  html[data-tp-bg-tone="light"] main .text-\[\#9AA3B2\] {
    color: #1E293B;
  }

  html[data-tp-bg-tone="light"] main .card-luxury h1,
  html[data-tp-bg-tone="light"] main .card-luxury h2,
  html[data-tp-bg-tone="light"] main .card-luxury h3,
  html[data-tp-bg-tone="light"] main .card-luxury .text-\[\#9AA3B2\],
  html[data-tp-bg-tone="light"] main section.bg-\[\#0F1420\] h1,
  html[data-tp-bg-tone="light"] main section.bg-\[\#0F1420\] h2,
  html[data-tp-bg-tone="light"] main section.bg-\[\#0F1420\] .text-\[\#9AA3B2\] {
    color: revert-layer;
  }

  /* Ikon roda warna */
  .tp-colorwheel-icon {
    background: conic-gradient(
      from 0deg,
      #ff3b30,
      #ff9500,
      #ffcc00,
      #34c759,
      #00c7be,
      #007aff,
      #af52de,
      #ff2d55,
      #ff3b30
    );
  }
</style>

<script>
  (function () {
    const STORAGE_KEY = 'tp_theme_colors_v1';

    function getTone(hex) {
      if (!/^#[0-9a-fA-F]{6}$/.test(hex)) return 'dark';
      const r = parseInt(hex.slice(1, 3), 16) / 255;
      const g = parseInt(hex.slice(3, 5), 16) / 255;
      const b = parseInt(hex.slice(5, 7), 16) / 255;
      const lum = 0.299 * r + 0.587 * g + 0.114 * b;
      return lum > 0.58 ? 'light' : 'dark';
    }

    window.__tpApplyThemeColors = function (colors) {
      const root = document.documentElement;
      const bg = colors && /^#[0-9a-fA-F]{6}$/.test(colors.bg) ? colors.bg : null;
      const navbar = colors && /^#[0-9a-fA-F]{6}$/.test(colors.navbar) ? colors.navbar : null;

      if (bg) {
        root.style.setProperty('--tp-bg-color', bg);
        root.setAttribute('data-tp-custom-bg', '1');
        root.setAttribute('data-tp-bg-tone', getTone(bg));
      } else {
        root.style.removeProperty('--tp-bg-color');
        root.removeAttribute('data-tp-custom-bg');
        root.removeAttribute('data-tp-bg-tone');
      }

      if (navbar) {
        root.style.setProperty('--tp-navbar-color', navbar);
        root.setAttribute('data-tp-custom-navbar', '1');
        root.setAttribute('data-tp-navbar-tone', getTone(navbar));
      } else {
        root.style.removeProperty('--tp-navbar-color');
        root.removeAttribute('data-tp-custom-navbar');
        root.removeAttribute('data-tp-navbar-tone');
      }
    };

    try {
      const saved = JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}');
      window.__tpApplyThemeColors(saved);
    } catch (e) {
      // Abaikan jika storage tidak tersedia
    }
  })();
</script>
