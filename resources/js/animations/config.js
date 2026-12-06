/**
 * Tuan Parfum — Konfigurasi Terpusat Sistem Animasi (Quiet Luxury)
 * Ubah nilai boolean di bawah ini (atau via window.TP_MOTION_OVERRIDES)
 * untuk mengaktifkan / menonaktifkan efek tertentu dengan mudah.
 */
const DEFAULT_CONFIG = {
    loader: true,           // Intro layar obsidian + monogram TP (1x per sesi)
    smoothScroll: true,     // Lenis smooth scroll di desktop
    scrollProgress: true,   // Garis progres emas 2px di bawah header
    dynamicHeader: true,    // Header menyusut & muncul kembali saat scroll naik
    sectionLines: true,     // Garis emas memanjang pada judul h2
    scrollReveal: true,     // GSAP ScrollTrigger reveal + stagger dinamis
    heroEffects: true,      // Mask-reveal, parallax & ambient glow hero
    particles: true,        // Partikel uap aroma emas pada hero
    cardTilt: true,         // 3D tilt halus kartu produk (desktop pointer: fine)
    cardSheen: true,        // Kilau diagonal emas & micro-interaction kartu
    magneticButtons: true,  // Efek magnetik tipis pada CTA utama hero (desktop)
    grain: true,            // Tekstur grain film super tipis (opacity 3-4%)
    viewTransitions: true,  // Dukungan transisi halaman halus
};

export function getMotionConfig() {
    const overrides = (typeof window !== 'undefined' && window.TP_MOTION_OVERRIDES) || {};
    return { ...DEFAULT_CONFIG, ...overrides };
}

export function prefersReducedMotion() {
    return typeof window !== 'undefined'
        && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

export function isFinePointer() {
    return typeof window !== 'undefined'
        && window.matchMedia('(hover: hover) and (pointer: fine)').matches;
}

export function isMobileViewport() {
    return typeof window !== 'undefined' && window.innerWidth < 768;
}

export function isLuxuryExperience() {
    return typeof document !== 'undefined'
        && document.body?.dataset?.tpExperience === 'luxury';
}
