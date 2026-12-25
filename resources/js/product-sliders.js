/**
 * Inisialisasi slider/galeri multi-foto produk yang dapat digulir (scroll-snap),
 * diklik panah kiri/kanan, dot indikator, maupun thumbnail.
 */
export function initProductSliders() {
    const roots = document.querySelectorAll('[data-tp-slider-root]');

    roots.forEach((root) => {
        if (root.dataset.tpSliderBound === '1') return;
        root.dataset.tpSliderBound = '1';

        const track = root.querySelector('[data-tp-slider-track]');
        if (!track) return;

        const slides = Array.from(track.querySelectorAll('[data-tp-slider-slide]'));
        const total = slides.length;
        if (total === 0) return;

        const prevBtn = root.querySelector('[data-tp-slider-prev]');
        const nextBtn = root.querySelector('[data-tp-slider-next]');
        const counterEl = root.querySelector('[data-tp-slider-counter]');
        const dots = Array.from(root.querySelectorAll('[data-tp-slider-dot]'));
        const thumbs = Array.from(root.querySelectorAll('[data-tp-slider-thumb]'));

        let currentIndex = 0;

        const updateUi = (index) => {
            currentIndex = Math.max(0, Math.min(total - 1, index));

            if (counterEl) {
                counterEl.textContent = `${currentIndex + 1} / ${total}`;
            }

            dots.forEach((dot, idx) => {
                const active = idx === currentIndex;
                dot.classList.toggle('bg-[#C9A227]', active);
                dot.classList.toggle('w-4', active);
                dot.classList.toggle('bg-white/40', !active);
                dot.classList.toggle('w-1.5', !active);
                dot.setAttribute('aria-current', active ? 'true' : 'false');
            });

            thumbs.forEach((thumb, idx) => {
                const active = idx === currentIndex;
                thumb.classList.toggle('border-[#C9A227]', active);
                thumb.classList.toggle('ring-1', active);
                thumb.classList.toggle('ring-[#C9A227]/60', active);
                thumb.classList.toggle('opacity-100', active);
                thumb.classList.toggle('border-white/15', !active);
                thumb.classList.toggle('opacity-65', !active);
                if (active && thumb.scrollIntoView) {
                    thumb.scrollIntoView({ behavior: 'smooth', inline: 'nearest', block: 'nearest' });
                }
            });

            root.dataset.tpActiveIndex = String(currentIndex);
        };

        const goTo = (index) => {
            const targetIndex = (index + total) % total;
            const width = track.clientWidth;
            if (width > 0) {
                track.scrollTo({
                    left: targetIndex * width,
                    behavior: 'smooth',
                });
            }
            updateUi(targetIndex);
        };

        if (prevBtn) {
            prevBtn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                goTo(currentIndex - 1);
            });
        }

        if (nextBtn) {
            nextBtn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                goTo(currentIndex + 1);
            });
        }

        dots.forEach((dot, idx) => {
            dot.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                goTo(idx);
            });
        });

        thumbs.forEach((thumb, idx) => {
            thumb.addEventListener('click', (e) => {
                e.preventDefault();
                goTo(idx);
            });
        });

        let scrollTick = null;
        track.addEventListener('scroll', () => {
            if (scrollTick) window.cancelAnimationFrame(scrollTick);
            scrollTick = window.requestAnimationFrame(() => {
                const width = track.clientWidth;
                if (width > 0) {
                    const idx = Math.round(track.scrollLeft / width);
                    if (idx !== currentIndex) {
                        updateUi(idx);
                    }
                }
            });
        }, { passive: true });

        // Dukungan drag mouse horizontal tanpa mengganggu klik link normal
        let isPointerDown = false;
        let startX = 0;
        let startScrollLeft = 0;
        let moved = false;

        track.addEventListener('mousedown', (e) => {
            if (e.button !== 0 || total <= 1) return;
            isPointerDown = true;
            moved = false;
            startX = e.pageX;
            startScrollLeft = track.scrollLeft;
        });

        window.addEventListener('mousemove', (e) => {
            if (!isPointerDown) return;
            const dx = e.pageX - startX;
            if (Math.abs(dx) > 6) {
                moved = true;
                track.scrollLeft = startScrollLeft - dx;
            }
        });

        window.addEventListener('mouseup', () => {
            if (!isPointerDown) return;
            isPointerDown = false;
            if (moved) {
                const width = track.clientWidth;
                if (width > 0) {
                    goTo(Math.round(track.scrollLeft / width));
                }
            }
        });

        track.addEventListener('click', (e) => {
            if (moved) {
                e.preventDefault();
                e.stopPropagation();
                moved = false;
            }
        }, true);

        updateUi(0);
    });
}
