const initialized = new WeakSet();

// The GET form remains functional without JavaScript. Replace only the public
// projection, never the PMB page, navigation or other section state.
export function initializePublicAchievements(doc = document, win = window) {
    const section = doc.querySelector('#division-achievements');
    const form = section?.querySelector('[data-public-achievement-filter]');
    if (!form || initialized.has(section)) return;
    initialized.add(section);
    if (!win.fetch || !win.DOMParser) return;
    let sequence = 0;
    const navigate = async (url, filter) => {
        const request = ++sequence;
        section.setAttribute('aria-busy', 'true');
        const button = form.querySelector('button');
        button.disabled = true;
        button.textContent = 'Memuat…';
        try {
            const response = await win.fetch(url.href, { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'text/html' } });
            if (request !== sequence) return;
            if (!response.ok) throw new Error('Public ranking unavailable');
            const html = await response.text();
            if (request !== sequence) return;
            const next = new win.DOMParser().parseFromString(html, 'text/html').querySelector('#division-achievements');
            if (!next) throw new Error('Public ranking missing');
            section.replaceWith(next);
            win.history.replaceState(null, '', url.href);
            initializePublicAchievements(doc, win);
            next.querySelector(filter ? `[name="${filter}"]` : '.public-achievement-table')?.focus({ preventScroll: Boolean(filter) });
            if (!win.matchMedia?.('(prefers-reduced-motion: reduce)').matches && next.animate) {
                next.animate([{ opacity: .65 }, { opacity: 1 }], { duration: 180, easing: 'ease-out' });
            }
        } catch {
            if (request === sequence) win.location.assign(url.href);
        }
    };
    form.addEventListener('submit', event => {
        event.preventDefault();
        const url = new URL(form.action, win.location.origin);
        const year = new FormData(form).get('academic_year_id');
        url.search = new URLSearchParams(year ? { academic_year_id: year } : {}).toString();
        navigate(url, form.dataset.focusName || 'academic_year_id');
    });
    form.querySelectorAll('select').forEach(select => select.addEventListener('change', () => {
        form.dataset.focusName = select.name;
        form.requestSubmit();
    }));
    section.addEventListener('click', event => {
        const link = event.target.closest('.public-pagination a[href]');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button) return;
        const url = new URL(link.href, win.location.origin);
        if (url.origin !== win.location.origin) return;
        event.preventDefault();
        navigate(url, false);
    });
}
