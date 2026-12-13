import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { isFinePointer, isMobileViewport } from './config.js';
import { getLenis, LUXURY_EASE } from './scroll.js';

gsap.registerPlugin(ScrollTrigger);

/**
 * Pecah teks headline menjadi kata dengan mask wrapper agar tiap kata
 * terangkat halus dari balik garis tanpa mengubah teks asli.
 */
function prepareHeadlineMask(headline) {
    if (!headline || headline.dataset.tpMasked === '1') return [];
    const text = headline.textContent.trim();
    if (!text) return [];

    const words = text.split(/\s+/);
    headline.innerHTML = '';

    const wordNodes = [];
    words.forEach((word, index) => {
        const mask = document.createElement('span');
        mask.className = 'inline-block overflow-hidden align-bottom py-0.5';

        const inner = document.createElement('span');
        inner.className = 'tp-hero-word inline-block will-change-transform';
        inner.textContent = word;

        mask.appendChild(inner);
        headline.appendChild(mask);
        if (index < words.length - 1) {
            headline.appendChild(document.createTextNode(' '));
        }
        wordNodes.push(inner);
    });

    headline.dataset.tpMasked = '1';
    return wordNodes;
}

/**
 * Partikel uap aroma / kabut emas naik pelan di atas hero banner.
 * Maksimal 24 partikel desktop (10 mobile), berhenti otomatis saat hidden/offscreen.
 */
function initAromaParticles(heroSection, config) {
    if (!config.particles) return;
    const canvas = heroSection.querySelector('[data-tp-aroma-canvas]');
    if (!canvas) return;

    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    const maxParticles = isMobileViewport() ? 10 : 24;
    let width = 0;
    let height = 0;
    let rafId = null;
    let isHeroVisible = true;
    const particles = [];

    const createParticle = (startRandomY = true) => ({
        x: Math.random() * width,
        y: startRandomY ? Math.random() * height : height + Math.random() * 24,
        radius: 1.4 + Math.random() * 2.8,
        vy: -(0.18 + Math.random() * 0.34),
        vx: (Math.random() - 0.5) * 0.16,
        alpha: 0.08 + Math.random() * 0.16,
        phase: Math.random() * Math.PI * 2,
    });

    const resize = () => {
        const rect = heroSection.getBoundingClientRect();
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        width = Math.max(1, rect.width);
        height = Math.max(1, rect.height);
        canvas.width = Math.floor(width * dpr);
        canvas.height = Math.floor(height * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

        if (particles.length === 0) {
            for (let i = 0; i < maxParticles; i++) {
                particles.push(createParticle(true));
            }
        }
    };

    const draw = () => {
        if (document.hidden || !isHeroVisible) {
            rafId = null;
            return;
        }

        ctx.clearRect(0, 0, width, height);

        for (let i = 0; i < particles.length; i++) {
            const p = particles[i];
            p.phase += 0.012;
            p.x += p.vx + Math.sin(p.phase) * 0.12;
            p.y += p.vy;

            if (p.y < -12 || p.x < -12 || p.x > width + 12) {
                particles[i] = createParticle(false);
                continue;
            }

            const fadeZone = Math.min(1, p.y / (height * 0.25)) * Math.min(1, (height - p.y) / (height * 0.15));
            const alpha = p.alpha * Math.max(0.1, fadeZone);

            const grad = ctx.createRadialGradient(p.x, p.y, 0, p.x, p.y, p.radius * 3.2);
            grad.addColorStop(0, `rgba(223, 185, 66, ${alpha})`);
            grad.addColorStop(0.5, `rgba(201, 162, 39, ${alpha * 0.45})`);
            grad.addColorStop(1, 'rgba(201, 162, 39, 0)');

            ctx.fillStyle = grad;
            ctx.beginPath();
            ctx.arc(p.x, p.y, p.radius * 3.2, 0, Math.PI * 2);
            ctx.fill();
        }

        rafId = window.requestAnimationFrame(draw);
    };

    const start = () => {
        if (!rafId && !document.hidden && isHeroVisible) {
            rafId = window.requestAnimationFrame(draw);
        }
    };

    const stop = () => {
        if (rafId) {
            window.cancelAnimationFrame(rafId);
            rafId = null;
        }
    };

    resize();
    window.addEventListener('resize', resize, { passive: true });
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) stop();
        else start();
    });

    const visObserver = new IntersectionObserver((entries) => {
        isHeroVisible = entries.some((entry) => entry.isIntersecting);
        if (isHeroVisible) start();
        else stop();
    }, { threshold: 0.05 });

    visObserver.observe(heroSection);
    start();
}

/**
 * Efek magnetik tipis pada CTA utama hero (hanya desktop pointer: fine).
 */
function initHeroMagnetic(heroSection, config) {
    if (!config.magneticButtons || !isFinePointer() || isMobileViewport()) return;

    heroSection.querySelectorAll('[data-tp-magnetic]').forEach((btn) => {
        const xTo = gsap.quickTo(btn, 'x', { duration: 0.38, ease: LUXURY_EASE });
        const yTo = gsap.quickTo(btn, 'y', { duration: 0.38, ease: LUXURY_EASE });

        btn.addEventListener('mousemove', (e) => {
            const rect = btn.getBoundingClientRect();
            const relX = (e.clientX - rect.left) / rect.width - 0.5;
            const relY = (e.clientY - rect.top) / rect.height - 0.5;
            xTo(relX * 10);
            yTo(relY * 8);
        });

        btn.addEventListener('mouseleave', () => {
            xTo(0);
            yTo(0);
        });
    });
}

/**
 * Slider 4 Banner Hero + Ken Burns + Shimmer + Mouse Spotlight/Parallax + Swipe.
 */
function initHeroBannerSlider(heroSection) {
    const slides = Array.from(heroSection.querySelectorAll('[data-tp-hero-slide]'));
    if (slides.length <= 1) return;

    const dots = Array.from(heroSection.querySelectorAll('[data-tp-hero-dot]'));
    const prevBtn = heroSection.querySelector('[data-tp-hero-prev]');
    const nextBtn = heroSection.querySelector('[data-tp-hero-next]');
    const shimmerEl = heroSection.querySelector('[data-tp-hero-shimmer]');
    const spotlight = heroSection.querySelector('[data-tp-hero-spotlight]');
    const stage = heroSection.querySelector('[data-tp-hero-stage]');

    const AUTOPLAY_DURATION = 5.2;
    const total = slides.length;
    let currentIndex = 0;
    let isAnimating = false;
    let isPaused = false;
    let kenBurnsTween = null;
    let progressTween = null;

    const triggerShimmer = () => {
        if (!shimmerEl) return;
        shimmerEl.classList.remove('is-sweeping');
        void shimmerEl.offsetWidth;
        shimmerEl.classList.add('is-sweeping');
    };

    const startKenBurns = (slide) => {
        if (kenBurnsTween) kenBurnsTween.kill();
        const img = slide.querySelector('[data-tp-hero-slide-img]');
        if (!img) return;
        kenBurnsTween = gsap.fromTo(
            img,
            { scale: 1.09, xPercent: 0 },
            { scale: 1.01, xPercent: -1.4, duration: AUTOPLAY_DURATION + 1.2, ease: 'power1.out' }
        );
    };

    const updateIndicators = (activeIdx) => {
        dots.forEach((dot, idx) => {
            const isActive = idx === activeIdx;
            dot.dataset.tpActive = isActive ? '1' : '0';
            dot.setAttribute('aria-selected', isActive ? 'true' : 'false');
            const bar = dot.querySelector('[data-tp-dot-progress]');
            if (bar && !isActive) {
                gsap.killTweensOf(bar);
                gsap.set(bar, { scaleX: 0 });
            }
        });
    };

    const restartAutoplay = () => {
        if (progressTween) progressTween.kill();
        const activeBar = dots[currentIndex]?.querySelector('[data-tp-dot-progress]');
        if (activeBar) {
            gsap.set(activeBar, { scaleX: 0, transformOrigin: 'left center' });
            progressTween = gsap.to(activeBar, {
                scaleX: 1,
                duration: AUTOPLAY_DURATION,
                ease: 'none',
                paused: isPaused,
                onComplete: () => goToSlide((currentIndex + 1) % total, 1),
            });
        } else {
            progressTween = gsap.delayedCall(AUTOPLAY_DURATION, () => {
                if (!isPaused) goToSlide((currentIndex + 1) % total, 1);
            });
        }
    };

    const goToSlide = (targetIndex, direction = 1) => {
        const nextIdx = (targetIndex + total) % total;
        if (nextIdx === currentIndex || isAnimating) return;

        const prevSlide = slides[currentIndex];
        const nextSlide = slides[nextIdx];

        currentIndex = nextIdx;
        isAnimating = true;
        updateIndicators(currentIndex);
        triggerShimmer();

        gsap.killTweensOf([prevSlide, nextSlide]);
        prevSlide.style.zIndex = '1';
        nextSlide.style.zIndex = '2';

        const tl = gsap.timeline({
            onComplete: () => {
                prevSlide.classList.remove('opacity-100');
                prevSlide.classList.add('opacity-0');
                prevSlide.style.zIndex = '0';
                nextSlide.classList.remove('opacity-0');
                nextSlide.classList.add('opacity-100');
                gsap.set(prevSlide, { clearProps: 'transform,opacity' });
                gsap.set(nextSlide, { clearProps: 'transform,opacity' });
                isAnimating = false;
            },
        });

        tl.fromTo(
            nextSlide,
            { opacity: 0, xPercent: direction * 5 },
            { opacity: 1, xPercent: 0, duration: 0.85, ease: LUXURY_EASE },
            0
        ).to(
            prevSlide,
            { opacity: 0, xPercent: direction * -4, duration: 0.78, ease: LUXURY_EASE },
            0
        );

        startKenBurns(nextSlide);
        restartAutoplay();
    };

    updateIndicators(0);
    startKenBurns(slides[0]);
    restartAutoplay();

    prevBtn?.addEventListener('click', () => goToSlide(currentIndex - 1, -1));
    nextBtn?.addEventListener('click', () => goToSlide(currentIndex + 1, 1));
    dots.forEach((dot, idx) => {
        dot.addEventListener('click', () => {
            if (idx !== currentIndex) goToSlide(idx, idx > currentIndex ? 1 : -1);
        });
    });

    const pause = () => {
        isPaused = true;
        progressTween?.pause();
    };
    const resume = () => {
        isPaused = false;
        progressTween?.resume();
    };

    heroSection.addEventListener('mouseenter', pause);
    heroSection.addEventListener('mouseleave', resume);
    heroSection.addEventListener('focusin', pause);
    heroSection.addEventListener('focusout', resume);

    heroSection.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowLeft') {
            e.preventDefault();
            goToSlide(currentIndex - 1, -1);
        } else if (e.key === 'ArrowRight') {
            e.preventDefault();
            goToSlide(currentIndex + 1, 1);
        }
    });

    let startX = null;
    let startY = null;
    heroSection.addEventListener('pointerdown', (e) => {
        if (e.target.closest('button, a')) return;
        startX = e.clientX;
        startY = e.clientY;
    });
    heroSection.addEventListener('pointerup', (e) => {
        if (startX === null || startY === null) return;
        const dx = e.clientX - startX;
        const dy = e.clientY - startY;
        startX = null;
        startY = null;
        if (Math.abs(dx) > 42 && Math.abs(dx) > Math.abs(dy) * 1.2) {
            if (dx < 0) goToSlide(currentIndex + 1, 1);
            else goToSlide(currentIndex - 1, -1);
        }
    });

    if (isFinePointer() && !isMobileViewport()) {
        const stageX = stage ? gsap.quickTo(stage, 'x', { duration: 0.75, ease: 'power3.out' }) : null;
        const stageY = stage ? gsap.quickTo(stage, 'y', { duration: 0.75, ease: 'power3.out' }) : null;

        heroSection.addEventListener('mousemove', (e) => {
            const rect = heroSection.getBoundingClientRect();
            const relX = (e.clientX - rect.left) / rect.width;
            const relY = (e.clientY - rect.top) / rect.height;

            if (spotlight) {
                spotlight.style.setProperty('--tp-mx', `${(relX * 100).toFixed(1)}%`);
                spotlight.style.setProperty('--tp-my', `${(relY * 100).toFixed(1)}%`);
                spotlight.style.opacity = '1';
            }
            if (stageX && stageY) {
                stageX((0.5 - relX) * 14);
                stageY((0.5 - relY) * 8);
            }
        });

        heroSection.addEventListener('mouseleave', () => {
            if (spotlight) spotlight.style.opacity = '0.4';
            if (stageX && stageY) {
                stageX(0);
                stageY(0);
            }
        });
    }
}

/**
 * Inisialisasi seluruh animasi Hero Beranda.
 */
export function initHero(config) {
    const heroSection = document.querySelector('[data-tp-hero]');
    if (!heroSection || !config.heroEffects) return;

    const headline = heroSection.querySelector('[data-tp-hero-headline]');
    const staggerEls = Array.from(heroSection.querySelectorAll('[data-tp-hero-stagger]'));
    const bannerImg = heroSection.querySelector('[data-tp-hero-banner]');
    const scrollHint = heroSection.querySelector('[data-tp-scroll-indicator]');

    const words = prepareHeadlineMask(headline);

    if (words.length) {
        gsap.set(words, { yPercent: 112, opacity: 0 });
    }
    if (staggerEls.length) {
        gsap.set(staggerEls, { y: 14, opacity: 0 });
    }
    if (bannerImg) {
        gsap.set(bannerImg, { scale: 1.08 });
    }

    const tl = gsap.timeline({ defaults: { ease: LUXURY_EASE } });

    if (bannerImg) {
        tl.to(bannerImg, {
            scale: 1.02,
            duration: 1.35,
            ease: 'power2.out',
        }, 0);

        // Parallax lembut saat scroll (desktop)
        if (!isMobileViewport()) {
            gsap.to(bannerImg, {
                yPercent: 7,
                ease: 'none',
                scrollTrigger: {
                    trigger: heroSection,
                    start: 'top top',
                    end: 'bottom top',
                    scrub: 0.6,
                },
            });
        }
    }

    if (words.length) {
        tl.to(words, {
            yPercent: 0,
            opacity: 1,
            duration: 0.72,
            stagger: 0.055,
            clearProps: 'transform,willChange',
        }, 0.06);
    }

    if (staggerEls.length) {
        tl.to(staggerEls, {
            y: 0,
            opacity: 1,
            duration: 0.62,
            stagger: 0.09,
            clearProps: 'transform',
        }, words.length ? 0.34 : 0.12);
    }

    if (scrollHint) {
        scrollHint.addEventListener('click', (e) => {
            const targetSelector = scrollHint.getAttribute('href');
            const target = targetSelector ? document.querySelector(targetSelector) : null;
            if (!target) return;
            e.preventDefault();
            const lenis = getLenis();
            if (lenis) {
                lenis.scrollTo(target, { offset: -88 });
            } else {
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    }

    initHeroBannerSlider(heroSection);
    initAromaParticles(heroSection, config);
    initHeroMagnetic(heroSection, config);
}
