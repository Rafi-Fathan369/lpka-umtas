const controllers = new WeakMap();

// Native details/summary retains keyboard support and works before JS loads.
export function initializeAdminNavigation(doc = document) {
    const previous = controllers.get(doc);
    const nav = doc.querySelector('[data-admin-navigation], [data-workspace-navigation]');
    if (previous?.nav === nav) return;
    previous?.controller.abort();
    controllers.delete(doc);
    if (!nav) return;
    const controller = new AbortController();
    const groups = [...nav.querySelectorAll('[data-admin-nav-group], [data-workspace-nav-group]')];
    for (const group of groups) {
        group.addEventListener('toggle', () => {
            if (!group.open) return;
            for (const other of groups) {
                if (other !== group) other.open = false;
            }
        }, { signal: controller.signal });
    }
    controllers.set(doc, { nav, controller });
}
