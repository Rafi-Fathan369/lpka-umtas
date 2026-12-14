const controllers = new WeakMap();

export function initializePremiumAdmin(doc = document) {
    controllers.get(doc)?.cleanup();
    const root = doc.querySelector('.premium-admin-app');
    if (!root) return;
    const win = doc.defaultView;
    const controller = new AbortController();
    const { signal } = controller;
    const preference = win.matchMedia('(prefers-reduced-motion: reduce)');
    const animations = new Set();
    function animate(element, frames, delay = 0) {
        if (!element?.animate || preference.matches) return;
        const animation = element.animate(frames, { duration: 360, delay, easing: 'cubic-bezier(.2,.8,.2,1)', fill: 'backwards' });
        animations.add(animation);
        animation.onfinish = () => animations.delete(animation);
    }
    const stop = () => { for (const animation of animations) animation.cancel(); animations.clear(); };
    preference.addEventListener('change', stop, { signal });
    root.querySelectorAll('[data-premium-entrance] > *, .v4-workflow-progress').forEach((element, index) => {
        animate(element, [{ opacity: 0, transform: 'translateY(16px)' }, { opacity: 1, transform: 'none' }], Math.min(index, 8) * 45);
    });
    root.querySelectorAll('[role="status"], [role="alert"]').forEach(element => animate(element, [{ opacity: 0, transform: 'translateY(-10px)' }, { opacity: 1, transform: 'none' }]));
    const collapse = root.querySelector('[data-premium-collapse]');
    let collapsed = false;
    try { collapsed = win.sessionStorage?.getItem('lpka-admin-sidebar') === 'compact'; } catch { /* Storage may be unavailable. */ }
    const setCollapsed = value => {
        root.toggleAttribute('data-sidebar-compact', value);
        collapse?.setAttribute('aria-expanded', String(!value));
        collapse?.setAttribute('aria-label', value ? 'Perluas sidebar' : 'Ciutkan sidebar');
    };
    setCollapsed(collapsed);
    collapse?.addEventListener('click', () => {
        const next = !root.hasAttribute('data-sidebar-compact');
        setCollapsed(next);
        try { win.sessionStorage?.setItem('lpka-admin-sidebar', next ? 'compact' : 'full'); } catch { /* Private browsing may deny persistence. */ }
    }, { signal });
    root.querySelectorAll('.admin-nav-link').forEach(link => {
        const label = link.textContent.trim();
        link.setAttribute('title', label);
        link.setAttribute('aria-label', label);
    });
    root.querySelectorAll('[data-premium-tabs]').forEach(workspace => {
        const tabs = [...workspace.querySelectorAll('[data-premium-tab]')];
        const panels = [...workspace.querySelectorAll('[data-premium-panel]')];
        if (!tabs.length || !panels.length) return;
        const choose = key => {
            if (tabs.find(tab => tab.dataset.premiumTab === key)?.hidden) key = tabs.find(tab => !tab.hidden)?.dataset.premiumTab;
            for (const tab of tabs) {
                const active = tab.dataset.premiumTab === key;
                tab.setAttribute('aria-current', active ? 'page' : 'false');
                tab.setAttribute('aria-selected', String(active));
                tab.setAttribute('tabindex', active ? '0' : '-1');
            }
            for (const panel of panels) {
                panel.hidden = panel.dataset.premiumPanel !== key;
                if (!panel.hidden) animate(panel, [{ opacity: .2, transform: 'translateX(10px)' }, { opacity: 1, transform: 'none' }]);
            }
        };
        tabs[0].parentElement.setAttribute('role', 'tablist');
        for (const [index, tab] of tabs.entries()) {
            tab.setAttribute('role', 'tab');
            tab.id ||= `premium-tab-${index}-${tab.dataset.premiumTab}`;
            tab.setAttribute('aria-controls', panels.filter(panel => panel.dataset.premiumPanel === tab.dataset.premiumTab && panel.id).map(panel => panel.id).join(' '));
            tab.addEventListener('click', event => { event.preventDefault(); choose(tab.dataset.premiumTab); win.history.replaceState(null, '', tab.hash); }, { signal });
            tab.addEventListener('keydown', event => {
                const available = tabs.filter(candidate => !candidate.hidden);
                const current = available.indexOf(tab);
                let next;
                if (event.key === 'ArrowRight') next = (current + 1) % available.length;
                if (event.key === 'ArrowLeft') next = (current + available.length - 1) % available.length;
                if (event.key === 'Home') next = 0;
                if (event.key === 'End') next = available.length - 1;
                if (next === undefined) return;
                event.preventDefault(); choose(available[next].dataset.premiumTab); available[next].focus();
            }, { signal });
        }
        const hash = win.location.hash.slice(1);
        const initial = panels.find(panel => panel.querySelector('[aria-invalid="true"]'))
            ?? (hash ? panels.find(panel => panel.id && panel.id === hash) : null);
        choose(initial?.dataset.premiumPanel ?? tabs[0].dataset.premiumTab);
        workspace.addEventListener('service-method-changed', () => choose('information'), { signal });
        let invalidTarget = null;
        workspace.addEventListener('invalid', event => {
            if (invalidTarget) return;
            invalidTarget = event.target;
            const panel = event.target.closest('[data-premium-panel]');
            if (panel) choose(panel.dataset.premiumPanel);
            win.queueMicrotask(() => { invalidTarget = null; });
        }, { capture: true, signal });
    });
    const dialog = root.querySelector('[data-dashboard-confirmation]');
    if (dialog && win.MutationObserver) {
        const observer = new win.MutationObserver(() => { if (dialog.open) animate(dialog, [{ opacity: 0, transform: 'translateY(16px) scale(.98)' }, { opacity: 1, transform: 'none' }]); });
        observer.observe(dialog, { attributes: true, attributeFilter: ['open'] });
        controller.signal.addEventListener('abort', () => observer.disconnect(), { once: true });
    }
    controllers.set(doc, { cleanup() {
        controller.abort(); stop();
        root.querySelectorAll('[data-premium-panel]').forEach(panel => { panel.hidden = false; });
        controllers.delete(doc);
    } });
}
