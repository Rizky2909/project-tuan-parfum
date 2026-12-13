import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { isFinePointer, isMobileViewport } from './config.js';
import { LUXURY_EASE } from './scroll.js';

gsap.registerPlugin(ScrollTrigger);

const PILL_STORAGE_KEY = 'tp_catalog_pill_pos';
const CART_COUNT_STORAGE_KEY = 'tp_cart_badge_count';
const CART_UPDATED_KEY = 'tp_cart_updated';

/**
 * Katalog: Sliding gold pill antar kategori.
 */
export function initCatalogInteractions() {
    const track = document.querySelector('[data-tp-cat-track]');
    if (!track) return;

    const pill = track.querySelector('[data-tp-cat-pill]');
    const chips = Array.from(track.querySelectorAll('[data-tp-cat-chip]'));
    const activeChip = chips.find((chip) => chip.dataset.tpCatActive === '1');

    if (pill && activeChip) {
        const positionPill = (targetChip, animate = false) => {
            const left = targetChip.offsetLeft;
            const width = targetChip.offsetWidth;

            if (animate) {
                gsap.to(pill, {
                    x: left,
                    width,
                    duration: 0.48,
                    ease: LUXURY_EASE,
                });
            } else {
                gsap.set(pill, { x: left, width, opacity: 1 });
            }
        };

        let prevPos = null;
        try {
            const raw = sessionStorage.getItem(PILL_STORAGE_KEY);
            if (raw) {
                prevPos = JSON.parse(raw);
                sessionStorage.removeItem(PILL_STORAGE_KEY);
            }
        } catch {
            prevPos = null;
        }

        if (prevPos && typeof prevPos.x === 'number' && typeof prevPos.width === 'number') {
            gsap.set(pill, { x: prevPos.x, width: prevPos.width, opacity: 1 });
            window.requestAnimationFrame(() => positionPill(activeChip, true));
        } else {
            positionPill(activeChip, false);
        }

        chips.forEach((chip) => {
            chip.addEventListener('click', () => {
                try {
                    sessionStorage.setItem(PILL_STORAGE_KEY, JSON.stringify({
                        x: activeChip.offsetLeft,
                        width: activeChip.offsetWidth,
                    }));
                } catch {
                    // Abaikan
                }
                positionPill(chip, true);
            });
        });

        window.addEventListener('resize', () => positionPill(activeChip, false), { passive: true });
    }
}

/**
 * Detail Produk:
 * 1. Hover zoom mengikuti posisi kursor (desktop pointer: fine).
 * 2. Kemunculan bertahap metadata produk.
 * 3. Count-up singkat pada angka harga satuan.
 * 4. Piramida notes aroma 3 lapisan muncul berurutan dari atas ke bawah.
 */
export function initDetailInteractions() {
    const detailRoot = document.querySelector('[data-tp-detail-root]');
    if (!detailRoot) return;

    // 1. Hover zoom mengikuti kursor di desktop (mendukung multi-slide aktif)
    const mediaFrame = detailRoot.querySelector('[data-tp-detail-media]');
    if (mediaFrame && isFinePointer() && !isMobileViewport()) {
        const getActiveZoomTarget = () => {
            const sliderRoot = mediaFrame.closest('[data-tp-slider-root]');
            const activeIdx = Number(sliderRoot?.dataset?.tpActiveIndex || 0);
            const slides = Array.from(mediaFrame.querySelectorAll('[data-tp-slider-slide]'));
            if (slides[activeIdx]) {
                return slides[activeIdx].querySelector('[data-tp-detail-zoom]');
            }
            return mediaFrame.querySelector('[data-tp-detail-zoom]');
        };

        mediaFrame.addEventListener('mousemove', (e) => {
            const zoomTarget = getActiveZoomTarget();
            if (!zoomTarget) return;
            const rect = mediaFrame.getBoundingClientRect();
            const xPct = Math.min(100, Math.max(0, ((e.clientX - rect.left) / rect.width) * 100));
            const yPct = Math.min(100, Math.max(0, ((e.clientY - rect.top) / rect.height) * 100));
            zoomTarget.style.transformOrigin = `${xPct.toFixed(1)}% ${yPct.toFixed(1)}%`;
            zoomTarget.style.transform = 'scale(1.16)';
        });

        mediaFrame.addEventListener('mouseleave', () => {
            mediaFrame.querySelectorAll('[data-tp-detail-zoom]').forEach((zoomTarget) => {
                zoomTarget.style.transformOrigin = '50% 50%';
                zoomTarget.style.transform = 'scale(1)';
            });
        });
    }

    // 2. Stagger elemen info produk
    const infoItems = Array.from(detailRoot.querySelectorAll('[data-tp-detail-stagger]'));
    if (infoItems.length) {
        gsap.fromTo(
            infoItems,
            { opacity: 0, y: 14 },
            {
                opacity: 1,
                y: 0,
                duration: 0.58,
                stagger: 0.08,
                ease: LUXURY_EASE,
                clearProps: 'transform',
            }
        );
    }

    // 3. Price count-up singkat
    const priceEl = detailRoot.querySelector('[data-tp-price-countup]');
    if (priceEl) {
        const targetVal = Number(priceEl.dataset.price || 0);
        if (targetVal > 0) {
            const counter = { value: Math.round(targetVal * 0.35) };
            gsap.to(counter, {
                value: targetVal,
                duration: 0.72,
                ease: LUXURY_EASE,
                onUpdate: () => {
                    priceEl.textContent = 'Rp ' + Math.round(counter.value).toLocaleString('id-ID');
                },
                onComplete: () => {
                    priceEl.textContent = 'Rp ' + targetVal.toLocaleString('id-ID');
                },
            });
        }
    }

    // 4. Tiga lapisan notes aroma dari atas ke bawah
    const notesContainer = detailRoot.querySelector('[data-tp-notes-pyramid]');
    if (notesContainer) {
        const layers = Array.from(notesContainer.querySelectorAll('[data-tp-note-layer]'));
        if (layers.length) {
            gsap.set(layers, { opacity: 0, y: -12 });
            ScrollTrigger.create({
                trigger: notesContainer,
                start: 'top 88%',
                once: true,
                onEnter: () => {
                    gsap.to(layers, {
                        opacity: 1,
                        y: 0,
                        duration: 0.56,
                        stagger: 0.14,
                        ease: LUXURY_EASE,
                        clearProps: 'transform',
                    });
                },
            });
        }
    }
}

/**
 * Keranjang:
 * 1. Stagger baris item keranjang.
 * 2. Animasi halus saat hapus item & roll/fade pada total saat ada pembaruan.
 * 3. Pop pada badge jumlah keranjang di header saat jumlah berubah.
 */
export function initCartInteractions() {
    // Badge keranjang header pop saat angka berubah antar halaman
    const badges = Array.from(document.querySelectorAll('[data-tp-cart-badge]'));
    if (badges.length) {
        const currentCount = Number(badges[0].dataset.count || 0);
        try {
            const prevRaw = sessionStorage.getItem(CART_COUNT_STORAGE_KEY);
            sessionStorage.setItem(CART_COUNT_STORAGE_KEY, String(currentCount));
            if (prevRaw !== null && Number(prevRaw) !== currentCount) {
                gsap.fromTo(
                    badges,
                    { scale: 0.72, opacity: 0.6 },
                    { scale: 1, opacity: 1, duration: 0.45, ease: 'back.out(1.7)', clearProps: 'transform' }
                );
            }
        } catch {
            // Abaikan
        }
    }

    const cartRoot = document.querySelector('[data-tp-cart-root]');
    if (!cartRoot) return;

    const rows = Array.from(cartRoot.querySelectorAll('[data-tp-cart-row]'));
    if (rows.length) {
        gsap.fromTo(
            rows,
            { opacity: 0, y: 12 },
            {
                opacity: 1,
                y: 0,
                duration: 0.5,
                stagger: 0.06,
                ease: LUXURY_EASE,
                clearProps: 'transform',
            }
        );
    }

    // Roll/fade pada angka total bila baru saja melakukan update/hapus qty
    let cartJustUpdated = false;
    try {
        cartJustUpdated = sessionStorage.getItem(CART_UPDATED_KEY) === '1';
        if (cartJustUpdated) sessionStorage.removeItem(CART_UPDATED_KEY);
    } catch {
        cartJustUpdated = false;
    }

    if (cartJustUpdated) {
        const totals = cartRoot.querySelectorAll('[data-tp-cart-total]');
        if (totals.length) {
            gsap.fromTo(
                totals,
                { opacity: 0, y: 8 },
                { opacity: 1, y: 0, duration: 0.48, ease: LUXURY_EASE, clearProps: 'transform' }
            );
        }
    }

    // Tandai saat stepper qty dikirim agar halaman berikutnya meroll subtotal
    cartRoot.querySelectorAll('[data-tp-qty-form]').forEach((form) => {
        form.addEventListener('submit', () => {
            try {
                sessionStorage.setItem(CART_UPDATED_KEY, '1');
            } catch {
                // Abaikan
            }
        });
    });

    // Transisi halus menutup baris saat item dihapus
    cartRoot.querySelectorAll('[data-tp-delete-form]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (form.dataset.tpSubmitting === '1') return;

            const message = form.dataset.tpConfirm;
            if (message && !window.confirm(message)) {
                e.preventDefault();
                return;
            }

            e.preventDefault();
            form.dataset.tpSubmitting = '1';
            try {
                sessionStorage.setItem(CART_UPDATED_KEY, '1');
            } catch {
                // Abaikan
            }

            const row = form.closest('[data-tp-cart-row]');
            if (row) {
                gsap.to(row, {
                    opacity: 0,
                    y: -6,
                    duration: 0.24,
                    ease: LUXURY_EASE,
                    onComplete: () => HTMLFormElement.prototype.submit.call(form),
                });
            } else {
                HTMLFormElement.prototype.submit.call(form);
            }
        });
    });
}

/**
 * Menu Mobile: buka/tutup dengan animasi tinggi & stagger item.
 */
export function initMobileMenu() {
    const btn = document.getElementById('mobile-menu-btn');
    const menu = document.getElementById('mobile-menu');
    const iconOpen = document.getElementById('menu-icon-open');
    const iconClose = document.getElementById('menu-icon-close');

    if (!btn || !menu || btn.dataset.tpBound === '1') return;
    btn.dataset.tpBound = '1';

    const items = Array.from(menu.querySelectorAll('[data-tp-mobile-item]'));
    let isAnimating = false;

    const openMenu = () => {
        if (isAnimating) return;
        isAnimating = true;
        menu.dataset.open = 'true';
        btn.setAttribute('aria-expanded', 'true');
        iconOpen?.classList.add('hidden');
        iconClose?.classList.remove('hidden');

        menu.classList.remove('hidden');
        gsap.set(menu, { height: 'auto', opacity: 1, overflow: 'hidden' });
        const targetHeight = menu.offsetHeight;

        gsap.fromTo(
            menu,
            { height: 0, opacity: 0 },
            {
                height: targetHeight,
                opacity: 1,
                duration: 0.42,
                ease: LUXURY_EASE,
                onComplete: () => {
                    gsap.set(menu, { height: 'auto', overflow: 'visible' });
                    isAnimating = false;
                },
            }
        );

        if (items.length) {
            gsap.fromTo(
                items,
                { opacity: 0, y: 10 },
                {
                    opacity: 1,
                    y: 0,
                    duration: 0.38,
                    stagger: 0.045,
                    delay: 0.08,
                    ease: LUXURY_EASE,
                    clearProps: 'transform',
                }
            );
        }
    };

    const closeMenu = () => {
        if (isAnimating) return;
        isAnimating = true;
        menu.dataset.open = 'false';
        btn.setAttribute('aria-expanded', 'false');
        iconOpen?.classList.remove('hidden');
        iconClose?.classList.add('hidden');

        gsap.set(menu, { overflow: 'hidden' });
        gsap.to(menu, {
            height: 0,
            opacity: 0,
            duration: 0.34,
            ease: LUXURY_EASE,
            onComplete: () => {
                menu.classList.add('hidden');
                gsap.set(menu, { clearProps: 'height,opacity,overflow' });
                isAnimating = false;
            },
        });
    };

    btn.addEventListener('click', () => {
        if (menu.dataset.open === 'true') closeMenu();
        else openMenu();
    });
}

/**
 * Flash Messages: masuk dengan slide halus dan auto-dismiss setelah 4.8 detik
 * (jeda otomatis saat cursor hover di atas pesan).
 */
export function initFlashMessages() {
    const flashes = Array.from(document.querySelectorAll('[data-tp-flash]'));
    if (!flashes.length) return;

    flashes.forEach((flash, index) => {
        gsap.fromTo(
            flash,
            { opacity: 0, y: -10 },
            {
                opacity: 1,
                y: 0,
                duration: 0.45,
                delay: index * 0.08,
                ease: LUXURY_EASE,
                clearProps: 'transform',
            }
        );

        let timer = null;
        const dismiss = () => {
            if (flash.dataset.tpDismissed === '1') return;
            flash.dataset.tpDismissed = '1';
            gsap.to(flash, {
                opacity: 0,
                y: -8,
                height: 0,
                marginBottom: 0,
                paddingTop: 0,
                paddingBottom: 0,
                duration: 0.38,
                ease: LUXURY_EASE,
                onComplete: () => flash.remove(),
            });
        };

        const schedule = () => {
            window.clearTimeout(timer);
            timer = window.setTimeout(dismiss, 4800);
        };

        flash.addEventListener('mouseenter', () => window.clearTimeout(timer));
        flash.addEventListener('mouseleave', schedule);

        const closeBtn = flash.querySelector('[data-tp-flash-close]');
        if (closeBtn) {
            closeBtn.addEventListener('click', (e) => {
                e.preventDefault();
                window.clearTimeout(timer);
                dismiss();
            });
        }

        schedule();
    });
}
