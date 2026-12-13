import './bootstrap';
import { initProductSliders } from './product-sliders.js';

/**
 * Tuan Parfum — Entry Point Frontend
 * - Halaman Pelanggan (data-tp-experience="luxury"): memuat GSAP + Lenis secara dinamis.
 * - Halaman Admin & Kurir: tetap ringan dengan IntersectionObserver bawaan tanpa library animasi.
 */
function initFallbackReveals() {
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReducedMotion) {
        document.querySelectorAll('.reveal-on-scroll, .stagger-parent').forEach((el) => {
            el.classList.add('is-visible');
        });
        return;
    }

    const revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, {
        root: null,
        rootMargin: '0px 0px -40px 0px',
        threshold: 0.05,
    });

    document.querySelectorAll('.reveal-on-scroll, .stagger-parent').forEach((el) => {
        revealObserver.observe(el);
    });
}

document.addEventListener('DOMContentLoaded', () => {
    document.documentElement.classList.replace('no-js', 'js-ready');
    initProductSliders();

    if (document.body?.dataset?.tpExperience === 'luxury') {
        import('./animations/bootstrap.js')
            .then(({ bootLuxuryExperience }) => bootLuxuryExperience())
            .catch(() => initFallbackReveals());
    } else {
        initFallbackReveals();
    }
});
