let disposeGreeting = () => {};

export function initializeHomeGreeting(doc = document, win = window) {
    disposeGreeting();
    disposeGreeting = () => {};

    const section = doc.querySelector('.home-focused .home-greeting');
    const motion = win.matchMedia?.('(prefers-reduced-motion: reduce)');
    if (!section || !win.IntersectionObserver || motion?.matches) return;

    const targets = section.querySelectorAll('[data-greeting-reveal]');
    const timing = { eyebrow: 0, line: 80, heading: 80, identity: 160, statement: 240, action: 320, portrait: 100 };
    const animations = new Set();
    const observer = new win.IntersectionObserver(entries => {
        if (!entries.some(entry => entry.isIntersecting)) return;
        observer.disconnect();

        targets.forEach(target => {
            if (!target.animate) return;
            const kind = target.dataset.greetingReveal;
            const frames = kind === 'line'
                ? [{ transform: 'scaleX(0)' }, { transform: 'scaleX(1)' }]
                : kind === 'portrait'
                    ? [{ opacity: 0.4, transform: 'translateY(18px) scale(.97)', clipPath: 'inset(0 0 12% 0 round 8px)' }, { opacity: 1, transform: 'none', clipPath: 'inset(0 0 0% 0 round 8px)' }]
                    : [{ opacity: 0.25, transform: 'translateY(14px)' }, { opacity: 1, transform: 'none' }];
            const animation = target.animate(
                frames,
                { duration: kind === 'portrait' ? 650 : 520, delay: timing[kind] ?? 0, easing: 'cubic-bezier(.2,.75,.25,1)', fill: 'backwards' },
            );
            animations.add(animation);
            animation.onfinish = animation.oncancel = () => animations.delete(animation);
        });
    }, { threshold: 0.15 });
    observer.observe(section);

    const stopMotion = () => {
        if (!motion?.matches) return;
        observer.disconnect();
        animations.forEach(animation => animation.cancel());
        animations.clear();
    };
    motion?.addEventListener?.('change', stopMotion);
    disposeGreeting = () => {
        observer.disconnect();
        motion?.removeEventListener?.('change', stopMotion);
        animations.forEach(animation => animation.cancel());
        animations.clear();
    };
}
