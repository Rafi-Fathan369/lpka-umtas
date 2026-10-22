// GET filters keep a fully functional no-JavaScript fallback and shareable URLs.
import { revealServiceRecords } from './service-media.js';
export function catalogueUrl(form, submitter, win = window) {
    const url = new URL(form.action, win.location.href);
    const query = form.querySelector('[name="q"]').value.trim();
    if (query) url.searchParams.set('q', query);
    if (submitter?.value) url.searchParams.set('bagian', submitter.value);
    return url;
}

let cleanup = () => {};
export function initializeServicePortal(doc = document, win = window) {
    cleanup();
    const disposers = [];
    const listen = (target, event, handler) => {
        target.addEventListener(event, handler);
        disposers.push(() => target.removeEventListener(event, handler));
    };
    const portal = doc.querySelector('[data-service-portal]');
    if (portal && win.fetch && win.DOMParser && win.AbortController) {
        const form = portal.querySelector('[data-service-filters]');
        const loading = portal.querySelector('[data-service-loading]');
        let request;
        const load = async (url, push = true) => {
            request?.abort();
            const current = new win.AbortController();
            request = current;
            const results = portal.querySelector('[data-service-results]');
            results.setAttribute('aria-busy', 'true');
            loading.hidden = false;
            try {
                const response = await win.fetch(url, { signal: current.signal, headers: { Accept: 'text/html' } });
                if (!response.ok || response.redirected) throw new Error('Catalogue unavailable');
                const html = new win.DOMParser().parseFromString(await response.text(), 'text/html');
                const replacement = html.querySelector('[data-service-results]');
                if (!replacement || current.signal.aborted) return;
                results.replaceWith(replacement);
                revealServiceRecords(portal, win);
                const selected = url.searchParams.get('bagian') ?? '';
                form.querySelectorAll('.service-filter-pills button').forEach(button => {
                    button.classList.toggle('is-active', button.value === selected);
                    button.setAttribute('aria-pressed', String(button.value === selected));
                });
                form.querySelector('.service-search button').value = selected;
                form.querySelector('[name="q"]').value = url.searchParams.get('q') ?? '';
                if (push) win.history.pushState({}, '', url);
            } catch (error) {
                if (error.name !== 'AbortError') win.location.assign(url.href);
            } finally {
                if (request === current) {
                    loading.hidden = true;
                    portal.querySelector('[data-service-results]')?.removeAttribute('aria-busy');
                }
            }
        };
        listen(form, 'submit', event => {
            event.preventDefault();
            const submitter = event.submitter ?? form.querySelector('.service-search button');
            load(catalogueUrl(form, submitter, win));
        });
        listen(form, 'keydown', event => {
            // The first filter button must not reset the active division when
            // the user presses Enter in the search input.
            if (event.key === 'Enter' && event.target === form.querySelector('[name="q"]') && form.requestSubmit) {
                event.preventDefault();
                form.requestSubmit(form.querySelector('.service-search button'));
            }
        });
        listen(portal, 'click', event => {
            const link = event.target.closest('[data-service-results] a');
            if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) return;
            const url = new URL(link.href, win.location.href);
            if (url.origin === win.location.origin && url.pathname === new URL(form.action).pathname) {
                event.preventDefault();
                load(url);
            }
        });
        listen(win, 'popstate', () => load(new URL(win.location.href), false));
        disposers.push(() => request?.abort());
    }
    const preview = doc.querySelector('[data-service-hero-preview]');
    if (preview) {
        const form = preview.closest('form');
        const image = preview.querySelector('[data-preview-photo]');
        const fallback = preview.querySelector('[data-preview-fallback]');
        const shade = preview.querySelector('[data-preview-shade]');
        const message = preview.querySelector('[data-preview-message]');
        const upload = form.querySelector('[name="services_hero_image"]');
        const remove = form.querySelector('[name="remove_services_hero_image"]');
        const reuse = form.querySelector('[name="reuse_services_hero_image"]');
        const saved = image.getAttribute('src');
        let objectUrl;
        const controls = ['x', 'y', 'shade'].map(key => form.querySelector(`[name="services_hero_${key}"]`));
        const update = () => {
            const [x, y, intensity] = controls.map(input => Number(input.value));
            image.style.objectPosition = `${x}% ${y}%`;
            shade.style.background = `linear-gradient(150deg,rgba(13,43,80,0) 5%,rgba(13,43,80,${intensity / 100}) 100%)`;
            controls.forEach(input => { input.nextElementSibling.textContent = `${input.value}%`; });
        };
        const choosePhoto = () => {
            if (objectUrl) win.URL.revokeObjectURL(objectUrl);
            objectUrl = undefined;
            const file = upload.files?.[0];
            let src = saved;
            if (file) {
                if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 4194304) {
                    message.textContent = 'Pilih JPG, PNG atau WebP maksimal 4 MB. Validasi server tetap berlaku.';
                    return;
                }
                objectUrl = win.URL.createObjectURL(file);
                src = objectUrl;
            } else if (reuse?.value) {
                const option = [...reuse.options].find(option => option.value === reuse.value);
                const figure = reuse.closest('details')?.querySelectorAll('figure')[[...reuse.options].indexOf(option) - 1];
                src = figure?.querySelector('img')?.src ?? saved;
            }
            const hidden = Boolean(remove?.checked || !src);
            image.hidden = hidden;
            fallback.toggleAttribute('hidden', !hidden);
            shade.hidden = hidden;
            if (src) image.src = src;
            message.textContent = remove?.checked ? 'Ilustrasi akan digunakan setelah Simpan.' : 'Preview belum disimpan. Periksa posisi foto lalu tekan Simpan.';
            update();
        };
        controls.forEach(input => listen(input, 'input', update));
        listen(upload, 'change', choosePhoto);
        if (remove) listen(remove, 'change', choosePhoto);
        if (reuse) listen(reuse, 'change', choosePhoto);
        disposers.push(() => { if (objectUrl) win.URL.revokeObjectURL(objectUrl); });
        choosePhoto();
    }
    cleanup = () => disposers.forEach(dispose => dispose());
}
