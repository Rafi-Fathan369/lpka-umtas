import { initializeReviewDecision } from './review-decision.js';
import { normalizedPoint, rectangle } from './review-geometry.js';

const NS = 'http://www.w3.org/2000/svg';
let dispose = () => {};
if (typeof document !== 'undefined') document.addEventListener('livewire:navigating', () => dispose());

export async function initializePdfReview(root = document.querySelector('[data-pdf-review]'), runtimeLoader = () => import('./pdf-runtime.js')) {
    dispose();
    if (!root) return;
    let dead = false, pdf, rendering, page = 1, zoom = 1, tool = 'pan', drawing;
    const listeners = [];
    const on = (el, name, fn) => { el?.addEventListener(name, fn); listeners.push(() => el?.removeEventListener(name, fn)); };
    const $ = selector => root.querySelector(selector);
    const status = $('[data-pdf-status]'), canvas = $('[data-pdf-canvas]'), overlay = $('[data-pdf-overlay]');
    const form = $('[data-pdf-review-form]'), payload = $('[data-pdf-payload]'), save = $('[data-pdf-save]');
    const existing = JSON.parse($('[data-pdf-annotations]').textContent);
    let draft = [];
    try { draft = JSON.parse(payload?.value || '[]'); } catch { /* Invalid old payload is rejected on the server. */ }
    if (!Array.isArray(draft)) draft = [];
    const editable = root.dataset.editable === 'true';
    const comments = $('[data-pdf-comments]');
    const sync = () => { if (payload) payload.value = JSON.stringify(draft); };
    const svg = (tag, attributes) => {
        const element = document.createElementNS(NS, tag);
        for (const [name, value] of Object.entries(attributes)) element.setAttribute(name, value);
        return element;
    };
    const paint = () => {
        overlay.replaceChildren(); comments.replaceChildren();
        const marks = [...existing.filter(a => a.page === page).map(a => ({...a.geometry, tool: a.tool, comment: a.comment, author: a.author, saved: true})), ...draft.filter(a => a.page === page)];
        if (drawing) marks.push(drawing);
        marks.forEach(mark => {
            let shape;
            if (mark.tool === 'pen') {
                shape = svg('polyline', { points: (mark.points || []).map(p => `${p.x * 1000},${p.y * 1000}`).join(' '), fill: 'none', stroke: '#c53333', 'stroke-width': '3', 'stroke-linecap': 'round', 'stroke-linejoin': 'round' });
            } else if (mark.tool === 'comment') {
                shape = svg('g', { role: 'button', tabindex: '0', 'aria-label': mark.comment || 'Komentar' });
                shape.append(svg('circle', {cx: mark.x * 1000, cy: mark.y * 1000, r: '13', fill: '#173d65', stroke: '#fff', 'stroke-width': '2'}));
                const text = svg('text', {x: mark.x * 1000, y: mark.y * 1000 + 5, 'text-anchor': 'middle', fill: '#fff', 'font-size': '17'}); text.textContent = '!'; shape.append(text);
            } else {
                shape = svg('rect', {x: mark.x * 1000, y: mark.y * 1000, width: mark.w * 1000, height: mark.h * 1000, fill: mark.tool === 'highlight' ? '#ffdb42' : '#e2404026', 'fill-opacity': mark.tool === 'highlight' ? '.42' : '1', stroke: mark.tool === 'highlight' ? 'none' : '#c53333', 'stroke-width': '2'});
            }
            shape.dataset.draft = mark.saved ? '' : String(draft.indexOf(mark));
            shape.style.pointerEvents = 'visiblePainted';
            if (mark.comment) {
                const title = svg('title', {}); title.textContent = mark.comment; shape.append(title);
                const note = document.createElement('p'); note.tabIndex = -1; note.textContent = `${mark.author || 'Review baru'}: ${mark.comment}`; comments.append(note);
                shape.addEventListener('click', () => { if (tool !== 'erase') { note.focus(); note.scrollIntoView({block: 'nearest', behavior: 'auto'}); } });
                shape.addEventListener('keydown', event => { if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); note.focus(); } });
            }
            overlay.append(shape);
        });
        if (!comments.children.length) comments.textContent = 'Belum ada komentar posisi pada halaman ini.';
        sync();
    };
    let renderSequence = 0;
    const render = async () => {
        if (!pdf || dead) return;
        const sequence = ++renderSequence;
        if (rendering) { rendering.cancel(); try { await rendering.promise; } catch {} }
        const pdfPage = await pdf.getPage(page);
        if (dead || sequence !== renderSequence) return;
        const base = pdfPage.getViewport({ scale: 1 });
        const available = Math.max(240, $('.v5-pdf-scroll').clientWidth - 32);
        const scale = available / base.width * zoom;
        const viewport = pdfPage.getViewport({ scale });
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        if (viewport.width * dpr > 10000 || viewport.height * dpr > 10000 || viewport.width * viewport.height * dpr * dpr > 32000000) throw new Error('Page dimensions exceed safe rendering limits');
        canvas.width = Math.ceil(viewport.width * dpr); canvas.height = Math.ceil(viewport.height * dpr);
        canvas.style.width = `${viewport.width}px`; canvas.style.height = `${viewport.height}px`;
        $('.v5-pdf-sheet').style.width = `${viewport.width}px`;
        overlay.style.width = `${viewport.width}px`; overlay.style.height = `${viewport.height}px`;
        rendering = pdfPage.render({ canvas, viewport, transform: dpr === 1 ? null : [dpr, 0, 0, dpr, 0, 0] });
        try { await rendering.promise; } catch (error) { if (error.name !== 'RenderingCancelledException') throw error; }
        if (dead || sequence !== renderSequence) return;
        $('[data-pdf-page]').value = String(page); $('[data-pdf-total]').textContent = `/ ${pdf.numPages}`;
        $('[data-pdf-zoom]').textContent = `${Math.round(zoom * 100)}%`; status.textContent = `Halaman ${page} dari ${pdf.numPages} · ${editable ? 'Siap diperiksa' : 'Baca saja'}`;
        paint(); if (save) save.disabled = false;
    };
    const safeRender = () => render().catch(() => { status.textContent = 'Halaman tidak dapat dirender. Coba halaman lain atau unduh PDF asli.'; if (save) save.disabled = true; });
    on($('[data-pdf-prev]'), 'click', () => { page = Math.max(1, page - 1); drawing = null; safeRender(); });
    on($('[data-pdf-next]'), 'click', () => { page = Math.min(pdf?.numPages || 1, page + 1); drawing = null; safeRender(); });
    on($('[data-pdf-page]'), 'change', event => { page = Math.max(1, Math.min(pdf?.numPages || 1, Number(event.target.value) || 1)); safeRender(); });
    on($('[data-pdf-zoom-in]'), 'click', () => { zoom = Math.min(2.5, zoom + .25); safeRender(); });
    on($('[data-pdf-zoom-out]'), 'click', () => { zoom = Math.max(.5, zoom - .25); safeRender(); });
    root.querySelectorAll('[data-pdf-tool]').forEach(button => on(button, 'click', () => {
        tool = button.dataset.pdfTool; overlay.classList.toggle('is-drawing', tool !== 'pan');
        root.querySelectorAll('[data-pdf-tool]').forEach(el => el.setAttribute('aria-pressed', String(el === button)));
    }));
    on(overlay, 'pointerdown', event => {
        if (!editable || tool === 'pan' || !pdf) return;
        if (tool === 'erase') {
            const mark = event.target.closest('[data-draft]');
            if (mark && mark.dataset.draft !== '') { draft.splice(Number(mark.dataset.draft), 1); paint(); }
            return;
        }
        event.preventDefault();
        const p = normalizedPoint(event.clientX, event.clientY, overlay.getBoundingClientRect());
        if (tool === 'comment') {
            const comment = $('[data-pdf-comment]').value.trim();
            if (!comment) { status.textContent = 'Isi komentar di panel samping sebelum memilih posisi.'; $('[data-pdf-comment]').focus(); return; }
            draft.push({page, tool, ...p, w: 0, h: 0, comment}); paint(); return;
        }
        overlay.setPointerCapture(event.pointerId);
        drawing = {page, tool, ...p, w: 0, h: 0, points: tool === 'pen' ? [p] : [], start: p};
    });
    on(overlay, 'pointermove', event => {
        if (!drawing) return;
        const p = normalizedPoint(event.clientX, event.clientY, overlay.getBoundingClientRect());
        if (drawing.tool === 'pen') { if (drawing.points.length < 500) drawing.points.push(p); }
        else Object.assign(drawing, rectangle(drawing.start, p));
        paint();
    });
    const finish = () => {
        if (!drawing) return;
        const {start, ...mark} = drawing;
        drawing = null;
        if ((mark.tool === 'pen' && mark.points.length >= 2) || (mark.w > .002 && mark.h > .002)) draft.push(mark);
        paint();
    };
    on(overlay, 'pointerup', finish); on(overlay, 'pointercancel', () => { drawing = null; paint(); });
    on($('[data-pdf-undo]'), 'click', () => { draft.pop(); paint(); });
    initializeReviewDecision(root, { sync, valid: () => Boolean(pdf) && !draft.some(mark => mark.page > pdf.numPages) && draft.length <= 300, on });
    let task;
    dispose = () => { dead = true; rendering?.cancel(); task?.destroy(); listeners.forEach(fn => fn()); };
    try {
        const { getDocument } = await runtimeLoader();
        if (dead) return;
        task = getDocument({ url: root.dataset.source, withCredentials: true, isEvalSupported: false, enableXfa: false, useSystemFonts: true });
        pdf = await task.promise;
        if (pdf.numPages > 1000) throw new Error('Maximum PDF review pages exceeded');
        if (!dead) { $('[data-pdf-page]').max = String(pdf.numPages); await safeRender(); }
    }
    catch { if (!dead) status.textContent = 'PDF tidak dapat dibuka. Pastikan sesi masih aktif; coba muat ulang atau unduh PDF asli.'; }
}
