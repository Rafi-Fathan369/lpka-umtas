import { initializeAiAssistant, disposeAiAssistant } from './ai-assistant.js';

let cleanup = () => {};
export function initializeAiWidget(doc = document, win = window) {
    cleanup();
    cleanup = () => {};
    const widget = doc.querySelector('[data-ai-widget]');
    if (!widget || !win.fetch || !win.DOMParser || !win.AbortController) return;
    const toggle = widget.querySelector('[data-ai-toggle]');
    const panel = widget.querySelector('[data-ai-panel]');
    const close = widget.querySelector('[data-ai-close]');
    const expand = widget.querySelector('[data-ai-expand]');
    const content = widget.querySelector('[data-ai-panel-content]');
    const retry = widget.querySelector('[data-ai-panel-retry]');
    const listeners = [];
    let loading;
    let loaded = false;
    let disposed = false;
    const followsFilters = widget.hasAttribute('data-follow-filters');
    let contextSearch = new URL(win.location.href).search;
    const initialStatus = content.querySelector('[data-ai-panel-status]');
    const listen = (node, type, handler) => {
        node.addEventListener(type, handler);
        listeners.push(() => node.removeEventListener(type, handler));
    };
    const focus = () => { if (!panel.hidden) (content.querySelector('[name="question"]') ?? close).focus(); };
    const load = async () => {
        if (loaded || loading) return;
        const controller = new win.AbortController();
        loading = controller;
        retry.hidden = true;
        panel.setAttribute('aria-busy', 'true');
        try {
            const url = new URL(widget.dataset.panelUrl, win.location.href);
            if (followsFilters) url.search = contextSearch;
            const response = await win.fetch(url.href, { credentials: 'same-origin', headers: { Accept: 'text/html' }, signal: controller.signal });
            if (!response.ok || response.redirected) throw new Error('Panel unavailable');
            const html = new win.DOMParser().parseFromString(await response.text(), 'text/html');
            const workspace = html.querySelector('[data-ai-workspace]');
            if (disposed || loading !== controller) return;
            if (!workspace) throw new Error('Panel unavailable');
            content.replaceChildren(workspace);
            loaded = true;
            initializeAiAssistant(doc, win);
            focus();
        } catch (error) {
            if (!disposed && loading === controller && error.name !== 'AbortError') {
                content.querySelector('[data-ai-panel-status]').textContent = 'Asisten belum dapat dimuat. Periksa koneksi Anda dan coba kembali.';
                retry.hidden = false;
            }
        } finally {
            if (loading === controller) {
                loading = undefined;
                if (!disposed) panel.setAttribute('aria-busy', 'false');
            }
        }
    };
    const hide = (restore = true) => {
        panel.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');
        widget.removeAttribute('data-open');
        if (restore) toggle.focus();
    };
    const show = () => {
        updateContext();
        panel.hidden = false;
        toggle.setAttribute('aria-expanded', 'true');
        widget.setAttribute('data-open', '');
        close.focus();
        if (loaded) focus(); else load();
    };
    const updateContext = () => {
        if (!followsFilters) return;
        const search = new URL(win.location.href).search;
        if (search === contextSearch) return;
        contextSearch = search;
        loading?.abort();
        loading = undefined;
        disposeAiAssistant();
        loaded = false;
        initialStatus.textContent = 'Menyiapkan analisis sesuai filter terbaru…';
        content.replaceChildren(initialStatus);
        const fallbackUrl = new URL(toggle.href, win.location.href);
        fallbackUrl.search = search;
        toggle.href = fallbackUrl.href;
        const fallback = widget.querySelector('[data-ai-panel-retry] a');
        if (fallback) fallback.href = fallbackUrl.href;
    };
    listen(doc, 'achievements:filters-applied', () => {
        updateContext();
        if (!panel.hidden) load();
    });
    toggle.setAttribute('role', 'button');
    listen(toggle, 'click', event => { event.preventDefault(); panel.hidden ? show() : hide(); });
    listen(toggle, 'keydown', event => { if (event.key === ' ') { event.preventDefault(); panel.hidden ? show() : hide(); } });
    listen(close, 'click', () => hide());
    if (expand) listen(expand, 'click', () => {
        const expanded = !widget.hasAttribute('data-expanded');
        if (expanded) widget.setAttribute('data-expanded', ''); else widget.removeAttribute('data-expanded');
        expand.setAttribute('aria-pressed', String(expanded));
        expand.setAttribute('aria-label', expanded ? 'Kecilkan percakapan' : 'Perbesar percakapan');
    });
    listen(widget.querySelector('[data-ai-retry]'), 'click', load);
    listen(doc, 'keydown', event => { if (event.key === 'Escape' && !panel.hidden) { event.preventDefault(); hide(); } });
    listen(doc, 'click', event => {
        const link = event.target.closest?.('a');
        if (link && !widget.contains(link) && link.href === toggle.href && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey && (!event.button || event.button === 0)) {
            event.preventDefault();
            if (panel.hidden) show(); else focus();
            return;
        }
        if (!panel.hidden && !widget.contains(event.target)) hide(false);
    });
    if (widget.hasAttribute('data-auto-open')) show();
    cleanup = () => {
        if (disposed) return;
        disposed = true;
        loading?.abort();
        listeners.forEach(remove => remove());
        disposeAiAssistant();
        hide(false);
    };
    listen(doc, 'livewire:navigating', cleanup);
}
