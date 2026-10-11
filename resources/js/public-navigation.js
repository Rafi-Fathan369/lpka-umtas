// Native details retain keyboard/touch behavior without JavaScript.
// This only adds dismissal and sibling-menu coordination to the public header.
const navigationControllers = new WeakMap();

export function initializePublicNavigation(doc = document) {
    const header = doc.querySelector('[data-public-navigation]');
    const previous = navigationControllers.get(doc);
    if (!header || previous?.header === header) return;
    previous?.controller.abort();
    const controller = new AbortController();
    navigationControllers.set(doc, { header, controller });
    const signal = controller.signal;
    header.dataset.navigationReady = 'true';

    const dropdowns = [...header.querySelectorAll('.public-dropdown')];
    const mobile = header.querySelector('.public-mobile-nav');
    header.addEventListener('toggle', (event) => {
        const current = event.target;
        if (!dropdowns.includes(current) || !current.open) return;
        dropdowns.forEach((other) => { if (other !== current) other.open = false; });
    }, { capture: true, signal });

    doc.addEventListener('click', (event) => {
        if (header.contains(event.target) && !event.target.closest?.('a[href]')) return;
        dropdowns.forEach((menu) => { menu.open = false; });
        if (mobile) mobile.open = false;
    }, { signal });

    doc.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        const active = doc.activeElement;
        const current = dropdowns.find((menu) => menu.open && menu.contains(active));
        if (current) {
            current.open = false;
            current.querySelector('summary').focus();
        } else if (mobile?.open && mobile.contains(active)) {
            mobile.open = false;
            mobile.querySelector('summary').focus();
        } else {
            dropdowns.forEach((menu) => { menu.open = false; });
        }
    }, { signal });
}
