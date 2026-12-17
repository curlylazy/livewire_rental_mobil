import './bootstrap';
import Lenis from 'lenis';

document.addEventListener('DOMContentLoaded', () => {
    if (document.body?.dataset.lenis !== 'true') {
        return;
    }

    const lenis = new Lenis({
        autoRaf: true,
    });

    window.lenis = lenis;

    document.querySelectorAll('a[href^="#"], a[href^="/#"]').forEach((anchor) => {
        anchor.addEventListener('click', (event) => {
            const href = anchor.getAttribute('href');
            if (!href) return;

            const isRootHash = href.startsWith('/#');
            if (isRootHash && window.location.pathname !== '/') {
                return;
            }

            const targetSelector = isRootHash ? href.slice(1) : href;
            if (targetSelector === '#') return;

            const target = document.querySelector(targetSelector);
            if (!target) return;

            event.preventDefault();
            lenis.scrollTo(target, { offset: -64 });
        });
    });
});
