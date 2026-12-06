import { initCards } from './cards.js';
import { getMotionConfig, isLuxuryExperience, prefersReducedMotion } from './config.js';
import { initHero } from './hero.js';
import { initPageLoader } from './loader.js';
import {
    initCartInteractions,
    initCatalogInteractions,
    initDetailInteractions,
    initFlashMessages,
    initMobileMenu,
} from './pages.js';
import {
    initDynamicHeader,
    initScrollProgress,
    initScrollReveals,
    initSectionLines,
    initSmoothScroll,
} from './scroll.js';

function initMobileMenuFallback() {
    const btn = document.getElementById('mobile-menu-btn');
    const menu = document.getElementById('mobile-menu');
    const iconOpen = document.getElementById('menu-icon-open');
    const iconClose = document.getElementById('menu-icon-close');
    if (!btn || !menu || btn.dataset.tpBound === '1') return;
    btn.dataset.tpBound = '1';
    btn.addEventListener('click', () => {
        const isHidden = menu.classList.contains('hidden');
        menu.classList.toggle('hidden', !isHidden);
        menu.dataset.open = isHidden ? 'true' : 'false';
        iconOpen?.classList.toggle('hidden', isHidden);
        iconClose?.classList.toggle('hidden', !isHidden);
    });
}

export function bootLuxuryExperience() {
    if (!isLuxuryExperience()) return;

    const config = getMotionConfig();

    if (prefersReducedMotion()) {
        document.querySelectorAll('.reveal-on-scroll, .stagger-parent').forEach((el) => {
            el.classList.add('is-visible');
        });
        document.getElementById('tp-page-loader')?.remove();
        document.getElementById('tp-grain-overlay')?.remove();
        initMobileMenuFallback();
        return;
    }

    if (!config.grain) {
        document.getElementById('tp-grain-overlay')?.remove();
    }
    if (!config.viewTransitions) {
        document.documentElement.classList.add('tp-no-view-transitions');
    }

    initSmoothScroll(config);
    initScrollProgress(config);
    initDynamicHeader(config);
    initMobileMenu();
    initFlashMessages();

    let heroStarted = false;
    const startAfterLoader = () => {
        if (heroStarted) return;
        heroStarted = true;
        initHero(config);
        initSectionLines(config);
        initScrollReveals(config);
        initCards(config);
        initCatalogInteractions();
        initDetailInteractions();
        initCartInteractions();
    };

    initPageLoader(config, startAfterLoader);
}
