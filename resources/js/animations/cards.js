import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { isFinePointer, isMobileViewport } from './config.js';
import { LUXURY_EASE } from './scroll.js';

gsap.registerPlugin(ScrollTrigger);

/**
 * 3D Tilt halus (maksimal 4.5 derajat) mengikuti kursor pada kartu produk
 * khusus perangkat desktop dengan pointer fine.
 */
function initProductCardTilt(cards, config) {
    if (!config.cardTilt || !isFinePointer() || isMobileViewport()) return;

    const maxTilt = 4.2;

    cards.forEach((card) => {
        card.addEventListener('mousemove', (e) => {
            const rect = card.getBoundingClientRect();
            const px = (e.clientX - rect.left) / rect.width;
            const py = (e.clientY - rect.top) / rect.height;

            const rotateY = (px - 0.5) * (maxTilt * 2);
            const rotateX = (0.5 - py) * (maxTilt * 2);

            card.style.setProperty('--tp-rx', `${rotateX.toFixed(2)}deg`);
            card.style.setProperty('--tp-ry', `${rotateY.toFixed(2)}deg`);
        });

        card.addEventListener('mouseleave', () => {
            card.style.setProperty('--tp-rx', '0deg');
            card.style.setProperty('--tp-ry', '0deg');
        });
    });
}

/**
 * Feedback singkat centang emas saat tombol "Pesan" diklik tanpa menghalangi submit form.
 */
function initOrderButtonFeedback() {
    document.querySelectorAll('[data-tp-order-btn]').forEach((btn) => {
        const triggerFeedback = () => {
            if (btn.dataset.tpFeedback === '1') return;
            btn.dataset.tpFeedback = '1';

            const originalHtml = btn.innerHTML;
            btn.classList.add('is-confirmed');
            btn.innerHTML = '<i class="bi bi-check-lg"></i> <span>Memproses</span>';

            window.setTimeout(() => {
                if (document.body.contains(btn)) {
                    btn.innerHTML = originalHtml;
                    btn.classList.remove('is-confirmed');
                    delete btn.dataset.tpFeedback;
                }
            }, 1400);
        };

        const form = btn.closest('form');
        if (form) {
            form.addEventListener('submit', triggerFeedback);
        } else {
            btn.addEventListener('click', triggerFeedback);
        }
    });
}

/**
 * Placeholder botol SVG: garis botol tergambar saat masuk viewport,
 * lalu melayang pelan selama 6 detik.
 */
function initBottleSvgAnimations() {
    const svgs = document.querySelectorAll('[data-tp-bottle-svg]');
    if (!svgs.length) return;

    svgs.forEach((svg) => {
        const solidShapes = Array.from(svg.querySelectorAll('rect:not([stroke-dasharray]), path:not([stroke-dasharray])'));
        const dashedLabel = svg.querySelector('rect[stroke-dasharray]');

        solidShapes.forEach((shape) => {
            const len = shape.getTotalLength ? shape.getTotalLength() : 90;
            gsap.set(shape, {
                strokeDasharray: len,
                strokeDashoffset: len,
            });
        });

        if (dashedLabel) {
            gsap.set(dashedLabel, { opacity: 0 });
        }

        ScrollTrigger.create({
            trigger: svg,
            start: 'top 92%',
            once: true,
            onEnter: () => {
                if (solidShapes.length) {
                    gsap.to(solidShapes, {
                        strokeDashoffset: 0,
                        duration: 0.9,
                        stagger: 0.08,
                        ease: LUXURY_EASE,
                        onComplete: () => {
                            svg.classList.add('tp-bottle-float');
                        },
                    });
                } else {
                    svg.classList.add('tp-bottle-float');
                }

                if (dashedLabel) {
                    gsap.to(dashedLabel, {
                        opacity: 0.6,
                        duration: 0.5,
                        delay: 0.35,
                        ease: LUXURY_EASE,
                    });
                }
            },
        });
    });
}

export function initCards(config) {
    const cards = Array.from(document.querySelectorAll('[data-tp-product-card]'));
    if (cards.length) {
        initProductCardTilt(cards, config);
    }
    initOrderButtonFeedback();
    initBottleSvgAnimations();
}
