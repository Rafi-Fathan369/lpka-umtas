let dispose = () => {};
let disposeNavigation = () => {};

// Retain the division's existing section-anchor navigation, including deep links.
export function initializeDivisionNavigation(doc = document, win = window) {
    disposeNavigation();
    disposeNavigation = () => {};
    const page = doc.querySelector('[data-division-page]');
    if (!page) return;
    const links = [...page.querySelectorAll('.division-section-nav a[href^="#"]')];
    if (!links.length) return;
    const activate = () => {
        const hash = win.location.hash || '#division-profile';
        for (const link of links) {
            if (link.getAttribute('href') === hash) {
                link.setAttribute('aria-current', 'location');
                const container = link.parentElement;
                if (container?.getBoundingClientRect && link.getBoundingClientRect) {
                    const bounds = container.getBoundingClientRect();
                    const item = link.getBoundingClientRect();
                    // Scroll only the tab strip; keep the native section deep-link position.
                    if (item.left < bounds.left) container.scrollLeft += item.left - bounds.left - 12;
                    else if (item.right > bounds.right) container.scrollLeft += item.right - bounds.right + 12;
                }
            } else link.removeAttribute('aria-current');
        }
    };
    activate();
    win.addEventListener('hashchange', activate);
    disposeNavigation = () => win.removeEventListener('hashchange', activate);
}

// Animate only after intersection. Content has no hidden CSS state and works without JS.
export function initializeDivisionReveals(doc = document, win = window) {
    dispose();
    dispose = () => {};
    const page = doc.querySelector('[data-division-page]');
    if (!page || !win.IntersectionObserver || !win.matchMedia) return;
    const motion = win.matchMedia('(prefers-reduced-motion: reduce)');
    if (motion.matches) return;

    const animations = new Set();
    const observer = new win.IntersectionObserver(entries => {
        for (const { target, isIntersecting } of entries) {
            if (!isIntersecting) continue;
            observer.unobserve(target);
            if (motion.matches || typeof target.animate !== 'function') continue;
            const animation = target.animate(
                [{ opacity: 0.65, transform: 'translateY(10px)' }, { opacity: 1, transform: 'none' }],
                { duration: 240, easing: 'ease-out' },
            );
            animations.add(animation);
            animation.onfinish = animation.oncancel = () => animations.delete(animation);
        }
    }, { threshold: 0.08 });

    const stop = () => {
        observer.disconnect();
        for (const animation of animations) animation.cancel();
        animations.clear();
    };
    const onMotionChange = () => { if (motion.matches) stop(); };
    motion.addEventListener('change', onMotionChange);
    page.querySelectorAll('[data-division-reveal]').forEach(section => observer.observe(section));
    dispose = () => {
        stop();
        motion.removeEventListener('change', onMotionChange);
    };
}
