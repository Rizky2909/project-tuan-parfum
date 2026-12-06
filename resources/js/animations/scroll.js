import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import Lenis from 'lenis';
import { isFinePointer, isMobileViewport } from './config.js';

gsap.registerPlugin(ScrollTrigger);

export const LUXURY_EASE = 'power3.out';
export const CSS_LUXURY_EASE = 'cubic-bezier(0.16, 1, 0.3, 1)';

let lenisInstance = null;

export function getLenis() {
    return lenisInstance;
}

/**
 * Inisialisasi Lenis smooth scroll (hanya desktop / perangkat non-touch agar
 * scroll bawaan mobile dan interaksi form tetap alami).
 */
export function initSmoothScroll(config) {
    if (!config.smoothScroll || isMobileViewport() || !isFinePointer()) {
        return null;
    }

    lenisInstance = new Lenis({
        duration: 1.05,
        easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
        smoothWheel: true,
        touchMultiplier: 1.5,
        prevent: (node) => Boolean(node?.closest?.('form, select, textarea, [data-lenis-prevent]')),
    });

    lenisInstance.on('scroll', ScrollTrigger.update);

    const tick = (time) => {
        lenisInstance?.raf(time * 1000);
    };

    gsap.ticker.add(tick);
    gsap.ticker.lagSmoothing(0);

    document.addEventListener('visibilitychange', () => {
        if (!lenisInstance) return;
        if (document.hidden) {
            lenisInstance.stop();
        } else {
            lenisInstance.start();
        }
    });

    return lenisInstance;
}

/**
 * Progress bar emas 2px di bawah header (menggunakan transform scaleX tanpa CLS).
 */
export function initScrollProgress(config) {
    if (!config.scrollProgress) return;
    const bar = document.getElementById('tp-scroll-progress');
    if (!bar) return;

    const updateBar = () => {
        const docHeight = document.documentElement.scrollHeight - window.innerHeight;
        const progress = docHeight > 0 ? Math.min(1, Math.max(0, window.scrollY / docHeight)) : 0;
        bar.style.transform = `scaleX(${progress})`;
    };

    updateBar();
    window.addEventListener('scroll', updateBar, { passive: true });
    window.addEventListener('resize', updateBar, { passive: true });
}

/**
 * Header sticky dinamis: menyusut halus & lebih solid saat scroll turun,
 * tersembunyi tipis saat scroll turun jauh, dan muncul kembali saat scroll naik.
 */
export function initDynamicHeader(config) {
    if (!config.dynamicHeader) return;
    const header = document.getElementById('tp-main-header');
    if (!header) return;

    let lastY = window.scrollY;
    let ticking = false;

    const updateHeader = () => {
        const currentY = Math.max(0, window.scrollY);
        const mobileMenu = document.getElementById('mobile-menu');
        const isMenuOpen = mobileMenu && mobileMenu.dataset.open === 'true';
        const hasFocusInside = header.contains(document.activeElement);

        if (currentY > 28) {
            header.classList.add('is-scrolled');
        } else {
            header.classList.remove('is-scrolled');
        }

        if (isMenuOpen || hasFocusInside || currentY <= 140) {
            header.classList.remove('is-hidden');
        } else if (currentY > lastY + 8) {
            header.classList.add('is-hidden');
        } else if (currentY < lastY - 6) {
            header.classList.remove('is-hidden');
        }

        lastY = currentY;
        ticking = false;
    };

    window.addEventListener('scroll', () => {
        if (!ticking) {
            window.requestAnimationFrame(updateHeader);
            ticking = true;
        }
    }, { passive: true });

    updateHeader();
}

/**
 * Garis emas di bawah judul seksi (h2) yang memanjang dari kiri saat masuk viewport.
 */
export function initSectionLines(config) {
    if (!config.sectionLines) return;
    const headings = document.querySelectorAll('main h2:not([data-no-gold-line])');

    headings.forEach((h2) => {
        h2.classList.add('tp-heading-underline');
        ScrollTrigger.create({
            trigger: h2,
            start: 'top 88%',
            once: true,
            onEnter: () => h2.classList.add('is-drawn'),
        });
    });
}

/**
 * Reveal berbasis GSAP ScrollTrigger (fade + translate + subtle blur-to-sharp)
 * dan stagger dinamis untuk grid/daftar dengan jumlah item berapapun.
 */
export function initScrollReveals(config) {
    if (!config.scrollReveal) {
        document.querySelectorAll('.reveal-on-scroll, .stagger-parent').forEach((el) => {
            el.classList.add('is-visible');
        });
        return;
    }

    document.documentElement.dataset.tpGsap = '1';

    // 1. Reveal per seksi (.reveal-on-scroll)
    document.querySelectorAll('.reveal-on-scroll').forEach((el) => {
        // Lewati jika merupakan hero yang dianimasikan langsung oleh modul hero
        if (el.hasAttribute('data-tp-hero')) {
            el.classList.add('is-visible');
            return;
        }

        gsap.set(el, {
            opacity: 0,
            y: 18,
            filter: 'blur(4px)',
        });

        ScrollTrigger.create({
            trigger: el,
            start: 'top 90%',
            once: true,
            onEnter: () => {
                el.classList.add('is-visible');
                gsap.to(el, {
                    opacity: 1,
                    y: 0,
                    filter: 'blur(0px)',
                    duration: 0.72,
                    ease: LUXURY_EASE,
                    clearProps: 'transform,filter,willChange',
                });
            },
        });
    });

    // 2. Stagger dinamis (.stagger-parent > .stagger-item) tanpa batas nth-child 12 item
    document.querySelectorAll('.stagger-parent').forEach((parent) => {
        const items = Array.from(parent.querySelectorAll(':scope > .stagger-item, .stagger-item'));
        if (!items.length) return;

        // Jika sudah ditandai is-visible secara eksplisit (mis. piramida notes detail yang punya animasi khusus)
        if (parent.hasAttribute('data-tp-custom-stagger')) return;

        gsap.set(items, {
            opacity: 0,
            y: 20,
            filter: 'blur(3px)',
        });

        ScrollTrigger.create({
            trigger: parent,
            start: 'top 88%',
            once: true,
            onEnter: () => {
                parent.classList.add('is-visible');
                gsap.to(items, {
                    opacity: 1,
                    y: 0,
                    filter: 'blur(0px)',
                    duration: 0.65,
                    stagger: 0.075,
                    ease: LUXURY_EASE,
                    clearProps: 'transform,filter,willChange',
                });
            },
        });
    });
}
