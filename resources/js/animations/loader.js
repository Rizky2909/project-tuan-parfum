import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { LUXURY_EASE } from './scroll.js';

const STORAGE_KEY = 'tp_intro_seen';

/**
 * Page Loader / Intro (sekali per sesi, durasi total <= 1.5s, non-blocking).
 * Menggambar garis emas & monogram "TP" lalu membuka layar seperti tirai.
 */
export function initPageLoader(config, onComplete) {
    const loader = document.getElementById('tp-page-loader');
    if (!loader) {
        onComplete?.();
        return;
    }

    let alreadySeen = false;
    try {
        alreadySeen = sessionStorage.getItem(STORAGE_KEY) === '1';
    } catch {
        alreadySeen = false;
    }

    if (!config.loader || alreadySeen) {
        loader.remove();
        onComplete?.();
        return;
    }

    try {
        sessionStorage.setItem(STORAGE_KEY, '1');
    } catch {
        // Abaikan jika sessionStorage dibatasi
    }

    const frameRect = loader.querySelector('.tp-loader-frame');
    const lineLeft = loader.querySelector('.tp-loader-line-left');
    const lineRight = loader.querySelector('.tp-loader-line-right');
    const monogram = loader.querySelector('.tp-loader-monogram');
    const subtitle = loader.querySelector('.tp-loader-subtitle');

    let finished = false;
    let tl = null;

    const finish = () => {
        if (finished) return;
        finished = true;
        loader.style.pointerEvents = 'none';
        loader.remove();
        onComplete?.();
        ScrollTrigger.refresh();
    };

    const dismissEarly = () => {
        if (finished) return;
        tl?.kill();
        gsap.to(loader, {
            clipPath: 'inset(0 0 100% 0)',
            opacity: 0,
            duration: 0.35,
            ease: LUXURY_EASE,
            onComplete: finish,
        });
    };

    loader.addEventListener('click', dismissEarly, { once: true });
    window.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') dismissEarly();
    }, { once: true });

    // Siapkan stroke length untuk efek stroke-draw emas
    if (frameRect) {
        const perimeter = frameRect.getTotalLength ? frameRect.getTotalLength() : 280;
        gsap.set(frameRect, {
            strokeDasharray: perimeter,
            strokeDashoffset: perimeter,
        });
    }

    if (lineLeft) gsap.set(lineLeft, { scaleX: 0, transformOrigin: 'right center' });
    if (lineRight) gsap.set(lineRight, { scaleX: 0, transformOrigin: 'left center' });
    if (monogram) gsap.set(monogram, { opacity: 0, scale: 0.92, y: 6 });
    if (subtitle) gsap.set(subtitle, { opacity: 0, y: 6 });

    // Total durasi <= 1.45 detik agar cepat & sinematik
    tl = gsap.timeline({ onComplete: finish });

    if (frameRect) {
        tl.to(frameRect, {
            strokeDashoffset: 0,
            duration: 0.52,
            ease: 'power2.inOut',
        }, 0);
    }

    if (monogram) {
        tl.to(monogram, {
            opacity: 1,
            scale: 1,
            y: 0,
            duration: 0.42,
            ease: LUXURY_EASE,
        }, 0.14);
    }

    if (lineLeft || lineRight) {
        tl.to([lineLeft, lineRight].filter(Boolean), {
            scaleX: 1,
            duration: 0.42,
            ease: LUXURY_EASE,
        }, 0.24);
    }

    if (subtitle) {
        tl.to(subtitle, {
            opacity: 1,
            y: 0,
            duration: 0.35,
            ease: LUXURY_EASE,
        }, 0.36);
    }

    // Tirai terbuka ke atas
    tl.to(loader, {
        clipPath: 'inset(0 0 100% 0)',
        duration: 0.56,
        ease: 'power3.inOut',
        onStart: () => {
            // Mulai hero reveal tepat saat tirai mulai tersingkap
            onComplete?.();
        },
    }, 0.82);
}
