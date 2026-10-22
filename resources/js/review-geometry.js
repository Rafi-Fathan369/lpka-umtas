export function normalizedPoint(clientX, clientY, bounds) {
    return { x: Math.max(0, Math.min(1, (clientX - bounds.left) / bounds.width)), y: Math.max(0, Math.min(1, (clientY - bounds.top) / bounds.height)) };
}
export function rectangle(start, end) {
    return {x: Math.min(start.x, end.x), y: Math.min(start.y, end.y), w: Math.abs(end.x - start.x), h: Math.abs(end.y - start.y)};
}
export function normalizePhone(value) {
    if (!value || !/^[+0-9\s().-]+$/.test(value)) return null;
    let phone = value.replace(/\D/g, ''); if (phone.startsWith('0')) phone = `62${phone.slice(1)}`;
    return /^[1-9][0-9]{7,14}$/.test(phone) ? phone : null;
}
export function whatsappUrl(phone, message) { return phone ? `https://wa.me/${phone}?text=${encodeURIComponent(message)}` : null; }

export function initializeReviewTabs(doc = document, win = window) {
    const root = doc.querySelector('[data-v5-workspace]');
    if (!root || root.dataset.initialized) return;
    root.dataset.initialized = 'true';
    const links = [...root.querySelectorAll('[data-v5-tab]')], panels = [...root.querySelectorAll('[data-v5-panel]')];
    const activate = key => {
        if (!panels.some(p => p.dataset.v5Panel === key)) key = 'summary';
        panels.forEach(p => { p.hidden = p.dataset.v5Panel !== key; });
        links.forEach(link => { if (link.dataset.v5Tab === key) link.setAttribute('aria-current','page'); else link.removeAttribute('aria-current'); });
    };
    root.querySelectorAll('[data-v5-tab],[data-v5-jump]').forEach(link => link.addEventListener('click', () => activate(link.dataset.v5Tab || link.dataset.v5Jump)));
    activate(win.location.hash.replace('#v5-', ''));
}
