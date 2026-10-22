const managementControllers = new WeakMap();

// Progressive enhancement: no hidden content, no generated counts, no workflow mutation.
export function initializeManagement(doc = document) {
    managementControllers.get(doc)?.cleanup();
    const root = doc.querySelector('.dashboard-app');
    if (!root) return;
    const win = doc.defaultView;
    const controller = new AbortController();
    const { signal } = controller;
    const preference = win?.matchMedia?.('(prefers-reduced-motion: reduce)');
    const animations = new Set();
    const pendingForms = new Set();
    const timers = new Set();
    const navigationLoading = root.querySelector?.('[data-management-navigation-loading]');
    const resetNavigation = () => { navigationLoading?.setAttribute('hidden', ''); root.removeAttribute?.('aria-busy'); };
    resetNavigation();
    const stopMotion = () => { for (const animation of animations) animation.cancel(); animations.clear(); };
    const animate = (element, frames, duration = 240) => {
        if (preference?.matches || !element.animate) return;
        const animation = element.animate(frames, { duration, easing: 'ease-out' });
        animations.add(animation);
        animation.onfinish = () => animations.delete(animation);
    };
    const targets = root.querySelectorAll('.av3-metric, .v4-profile-card, .v4-status-overview, .v4-empty, [role="status"]');
    const observer = win?.IntersectionObserver ? new win.IntersectionObserver(entries => {
        for (const entry of entries) {
            if (!entry.isIntersecting) continue;
            animate(entry.target, [{ opacity: .65, transform: 'translateY(8px)' }, { opacity: 1, transform: 'none' }]);
            observer.unobserve(entry.target);
        }
    }, { threshold: .12 }) : null;
    targets.forEach(target => observer?.observe(target));
    root.querySelectorAll('.v4-bar > div > span').forEach(bar => animate(bar, [{ transform: 'scaleX(0)' }, { transform: 'scaleX(1)' }], 400));
    root.querySelectorAll('.av3-workflow-stage, .v4-danger-disclosure').forEach(details => {
        details.addEventListener('toggle', () => {
            if (details.open) animate(details.querySelector(':scope > div') ?? details, [{ opacity: .6 }, { opacity: 1 }], 180);
        }, { signal });
    });
    root.querySelectorAll('.av3-stepper a[href^="#"]').forEach(link => {
        link.addEventListener('click', () => {
            root.querySelectorAll('.av3-stepper a').forEach(item => item.removeAttribute('aria-current'));
            link.setAttribute('aria-current', 'step');
            const stage = doc.getElementById(link.hash.slice(1));
            if (stage) animate(stage, [{ backgroundColor: '#edf3ff' }, { backgroundColor: '#ffffff' }]);
        }, { signal });
    });
    const resetPending = () => {
        for (const form of pendingForms) {
            form.removeAttribute('aria-busy');
            form.querySelectorAll('[data-management-loading]').forEach(button => button.removeAttribute('data-management-loading'));
        }
        pendingForms.clear();
    };
    doc.addEventListener('submit', event => {
        const form = event.target;
        if (event.defaultPrevented || !root.contains(form) || form.method?.toLowerCase() !== 'post') return;
        if (pendingForms.has(form)) { event.preventDefault(); return; }
        pendingForms.add(form);
        form.setAttribute('aria-busy', 'true');
        event.submitter?.setAttribute('data-management-loading', '');
        // Preserve button name/value and native validation; a cancelled request can be retried.
        const timer = win.setTimeout(() => {
            timers.delete(timer);
            pendingForms.delete(form);
            form.removeAttribute('aria-busy');
            event.submitter?.removeAttribute('data-management-loading');
        }, 10000);
        timers.add(timer);
    }, { signal });
    win?.addEventListener('pageshow', () => { resetPending(); resetNavigation(); }, { signal });
    doc.addEventListener('livewire:navigating', () => {
        navigationLoading?.removeAttribute('hidden');
        root.setAttribute?.('aria-busy', 'true');
        const timer = win.setTimeout(() => { timers.delete(timer); resetNavigation(); }, 10000);
        timers.add(timer);
    }, { signal });
    preference?.addEventListener?.('change', stopMotion, { signal });
    managementControllers.set(doc, { cleanup() {
        controller.abort(); observer?.disconnect(); stopMotion(); resetPending(); resetNavigation();
        timers.forEach(timer => win.clearTimeout(timer));
        managementControllers.delete(doc);
    } });
}
