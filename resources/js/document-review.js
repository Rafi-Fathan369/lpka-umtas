import { normalizedPoint, rectangle } from './review-geometry.js';

const NS = 'http://www.w3.org/2000/svg';
let dispose = () => {};
if (typeof document !== 'undefined') document.addEventListener('livewire:navigating', () => dispose());

export async function initializeDocumentReview(root = document.querySelector('[data-pdf-review]'), runtimeLoader = () => import('./pdf-runtime.js')) {
    dispose();
    if (!root) return;
    let dead = false, pdf, rendering, pageReady = false, page = 1, zoom = 1, tool = 'pan', drawing, pendingComment;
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
    const images = new Map();
    const endorseForm = $('[data-pdf-endorse-form]');
    const endorseSave = $('[data-endorsement-save]');
    if (endorseSave) endorseSave.disabled = true;
    const editor = $('[data-pdf-comment-editor]'), commentInput = $('[data-pdf-comment]');
    const selectTool = next => {
        tool = next; overlay.classList.toggle('is-drawing', tool !== 'pan');
        root.querySelectorAll('[data-pdf-tool]').forEach(el => el.setAttribute('aria-pressed', String(el.dataset.pdfTool === tool)));
    };
    const closeComment = () => { pendingComment = null; if (editor) editor.hidden = true; };
    const editComment = (position, index = null) => {
        pendingComment = { ...position, index };
        editor.hidden = false;
        $('[data-pdf-comment-heading]').textContent = `Komentar · Halaman ${position.page}`;
        commentInput.value = index === null ? '' : draft[index].comment;
        commentInput.focus();
        editor.scrollIntoView({block:'nearest', behavior:'auto'});
    };
    on($('[data-pdf-comment-save]'), 'click', () => {
        if (!pendingComment) return;
        const comment = commentInput.value.trim();
        if (!comment) { commentInput.focus(); status.textContent = 'Tulis komentar singkat terlebih dahulu.'; return; }
        const {index, ...position} = pendingComment;
        const mark = {...position, tool:'comment', w:0, h:0, comment};
        if (index === null) draft.push(mark); else draft[index] = mark;
        closeComment(); paint(); status.textContent = 'Komentar ditambahkan. Kirim bersama keputusan pemeriksaan.';
    });
    on($('[data-pdf-comment-cancel]'), 'click', closeComment);
    const useStamp = $('[data-pdf-use-stamp]');
    const stampEnabled = () => !useStamp || useStamp.checked;
    on(useStamp, 'change', () => {
        draft = draft.filter(mark => mark.tool !== 'stamp');
        const asset = $('[data-endorsement-asset="stamp"]');
        if (asset) asset.disabled = !stampEnabled();
        if (tool === 'stamp' && !stampEnabled()) selectTool('pan');
        paint();
    });
    let imagesReady = !endorseForm;
    const loadSavedImages = async () => {
        await Promise.all([...root.querySelectorAll('[data-saved-endorsement-image]')].map(async element => {
            const kind = element.dataset.savedEndorsementImage;
            const response = await fetch(element.dataset.source, {credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest'}});
            if (!response.ok || response.redirected) throw new Error('Gambar tidak tersedia');
            const blob = await response.blob();
            if (!['image/png','image/jpeg'].includes(blob.type) || blob.size > 4*1024*1024) throw new Error('Gambar tidak sesuai');
            if (dead) return;
            const url = URL.createObjectURL(blob); images.set(kind,url);
            const preview = $(`[data-endorsement-preview="${kind}"]`);
            if (preview) { preview.src = url; preview.hidden = false; }
        }));
        if (dead) return;
        imagesReady = images.has('signature');
        if (endorseSave) endorseSave.disabled = !imagesReady || !pageReady;
    };
    const sync = () => { if (payload) payload.value = JSON.stringify(draft); };
    const svg = (tag, attributes) => {
        const element = document.createElementNS(NS, tag);
        for (const [name, value] of Object.entries(attributes)) element.setAttribute(name, value);
        return element;
    };
    const paint = () => {
        overlay.replaceChildren(); comments.replaceChildren();
        const notes = [];
        const firstNumber = Number(root.dataset.commentNext) || Math.max(0,...existing.map(a => Number(a.comment_number) || 0)) + 1;
        const draftNumbers = new Map(draft.filter(a => a.comment?.trim()).map((a, index) => [a, String(firstNumber + index)]));
        const marks = [...existing.filter(a => a.page === page).map(a => ({...a.geometry, tool: a.tool, comment: a.comment, comment_number:a.comment_number, author: a.author, saved: true})), ...draft.filter(a => a.page === page)];
        if (drawing) marks.push(drawing);
        marks.forEach(mark => {
            let shape;
            if (['signature', 'stamp'].includes(mark.tool)) {
                if (!images.has(mark.tool)) return;
                shape = svg('image', {href: images.get(mark.tool), x: mark.x * 1000, y: mark.y * 1000, width: mark.w * 1000, height: mark.h * 1000, preserveAspectRatio: 'xMidYMid meet'});
            } else if (mark.tool === 'pen') {
                shape = svg('polyline', { points: (mark.points || []).map(p => `${p.x * 1000},${p.y * 1000}`).join(' '), fill: 'none', stroke: '#c53333', 'stroke-width': '3', 'stroke-linecap': 'round', 'stroke-linejoin': 'round' });
            } else if (mark.tool === 'comment') {
                shape = svg('g', {});
            } else {
                shape = svg('rect', {x: mark.x * 1000, y: mark.y * 1000, width: mark.w * 1000, height: mark.h * 1000, fill: mark.tool === 'highlight' ? '#ffdb42' : '#e2404026', 'fill-opacity': mark.tool === 'highlight' ? '.42' : '1', stroke: mark.tool === 'highlight' ? 'none' : '#c53333', 'stroke-width': '2'});
            }
            if (mark.comment) {
                const number = mark.comment_number || draftNumbers.get(mark);
                const group = svg('g', {role:'button',tabindex:'0','aria-label':`Komentar ${number}: ${mark.comment}`}); group.append(shape); shape = group;
                shape.dataset.commentNumber = String(number);
                shape.append(svg('circle', {cx:mark.x*1000,cy:mark.y*1000,r:'15',fill:'#173d65',stroke:'#fff','stroke-width':'2'}));
                const badge = svg('text', {x:mark.x*1000,y:mark.y*1000+5,'text-anchor':'middle',fill:'#fff','font-size':String(number).length > 2 ? '11' : '16'}); badge.textContent=String(number); shape.append(badge);
                const title = svg('title', {}); title.textContent = mark.comment; shape.append(title);
                const note = document.createElement('p'); note.tabIndex = -1; note.dataset.commentNumber = String(number); note.textContent = `${number}. ${mark.comment} — ${mark.author || 'Review baru'}`; notes.push(note);
                if (!mark.saved && mark.tool === 'comment') {
                    const edit = document.createElement('button'); edit.type = 'button'; edit.textContent = 'Ubah komentar';
                    edit.addEventListener('click', () => editComment(mark, draft.indexOf(mark))); note.append(edit);
                }
                shape.addEventListener('click', () => { if (tool !== 'erase') { note.focus(); note.scrollIntoView({block: 'nearest', behavior: 'auto'}); } });
                shape.addEventListener('keydown', event => { if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); note.focus(); } });
            }
            shape.dataset.draft = mark.saved ? '' : String(draft.indexOf(mark));
            shape.style.pointerEvents = 'visiblePainted';
            overlay.append(shape);
        });
        notes.sort((a,b) => {
            const rank = note => note.dataset.commentNumber.startsWith('I') ? 1000000 + Number(note.dataset.commentNumber.slice(1)) : Number(note.dataset.commentNumber);
            return rank(a)-rank(b);
        }).forEach(note => comments.append(note));
        if (!comments.children.length) comments.textContent = 'Belum ada komentar posisi pada halaman ini.';
        sync();
    };
    let renderSequence = 0;
    const render = async () => {
        if (!pdf || dead) return;
        pageReady = false;
        if (endorseSave) endorseSave.disabled = true;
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
        paint(); pageReady = true; if (save) save.disabled = false;
        if (endorseSave) endorseSave.disabled = !imagesReady;
    };
    const safeRender = () => render().catch(() => { status.textContent = 'Halaman tidak dapat dirender. Coba halaman lain atau unduh PDF asli.'; if (save) save.disabled = true; });
    on($('[data-pdf-prev]'), 'click', () => { page = Math.max(1, page - 1); drawing = null; safeRender(); });
    on($('[data-pdf-next]'), 'click', () => { page = Math.min(pdf?.numPages || 1, page + 1); drawing = null; safeRender(); });
    on($('[data-pdf-page]'), 'change', event => { page = Math.max(1, Math.min(pdf?.numPages || 1, Number(event.target.value) || 1)); safeRender(); });
    on($('[data-pdf-zoom-in]'), 'click', () => { zoom = Math.min(2.5, zoom + .25); safeRender(); });
    on($('[data-pdf-zoom-out]'), 'click', () => { zoom = Math.max(.5, zoom - .25); safeRender(); });
    root.querySelectorAll('[data-pdf-tool]').forEach(button => on(button, 'click', () => {
        selectTool(button.dataset.pdfTool);
        if (tool === 'comment') status.textContent = 'Klik bagian PDF yang ingin diberi komentar.';
    }));
    on(overlay, 'pointerdown', event => {
        if (!editable || tool === 'pan' || !pdf) return;
        if (pendingComment) { status.textContent = 'Simpan atau batalkan komentar yang sedang ditulis.'; commentInput.focus(); return; }
        if (tool === 'erase') {
            const mark = event.target.closest('[data-draft]');
            if (mark && mark.dataset.draft !== '') { draft.splice(Number(mark.dataset.draft), 1); paint(); }
            return;
        }
        if (['signature', 'stamp'].includes(tool) && (!images.has(tool) || (tool === 'stamp' && !stampEnabled()))) {status.textContent = 'Gambar belum tersedia atau stempel tidak dipilih.'; return;}
        event.preventDefault();
        const p = normalizedPoint(event.clientX, event.clientY, overlay.getBoundingClientRect());
        if (tool === 'comment') {
            const target = event.target?.closest?.('[data-draft]');
            const index = target?.dataset.draft !== '' ? Number(target?.dataset.draft) : NaN;
            if (Number.isInteger(index) && draft[index]?.tool === 'comment') editComment(draft[index], index);
            else editComment({page, ...p});
            return;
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
        if (['signature', 'stamp'].includes(mark.tool)) draft = draft.filter(a => a.tool !== mark.tool);
        if ((mark.tool === 'pen' && mark.points.length >= 2) || (mark.w > .002 && mark.h > .002)) draft.push(mark);
        paint();
    };
    on(overlay, 'pointerup', finish); on(overlay, 'pointercancel', () => { drawing = null; paint(); });
    on($('[data-pdf-undo]'), 'click', () => { closeComment(); draft.pop(); paint(); });
    const submitting = new Set();
    const send = async target => {
        if (submitting.has(target)) return;
        submitting.add(target); target.setAttribute('aria-busy', 'true');
        const button = target.querySelector('button[type="submit"]');
        const feedback = target.querySelector('[data-pdf-submit-status]');
        if (button) button.disabled = true;
        feedback.hidden = false; feedback.textContent = 'Menyimpan…'; feedback.removeAttribute('data-success');
        try {
            const response = await fetch(target.action, {method:'POST', body:new FormData(target), credentials:'same-origin', headers:{Accept:'application/json', 'X-Requested-With':'XMLHttpRequest'}});
            if (response.redirected || !response.headers.get('content-type')?.includes('application/json')) throw new Error('Sesi berubah. Buka ulang halaman pengajuan sebelum mencoba lagi.');
            const result = await response.json();
            if (!response.ok) {
                const errors = Object.values(result.errors || {}).flat();
                const fallback = {403:'Anda tidak berwenang melakukan tindakan ini.', 409:'Giliran atau versi PDF berubah. Muat ulang pengajuan.', 419:'Sesi kedaluwarsa. Masuk kembali terlebih dahulu.', 429:'Terlalu banyak percobaan. Tunggu sebentar.'};
                throw new Error(errors.length ? [...new Set(errors)].slice(0,3).join(' ') : fallback[response.status] || 'Belum berhasil menyimpan. Coba lagi.');
            }
            const destination = new URL(result.redirect, window.location.href);
            if (destination.origin !== window.location.origin) throw new Error('Alamat tujuan tidak sesuai. Buka ulang pengajuan.');
            root.dataset.submitted = 'true'; feedback.textContent = result.message; feedback.setAttribute('data-success', '');
            window.location.assign(destination.href);
        } catch (error) {
            feedback.textContent = error instanceof TypeError ? 'Koneksi terputus. Coba simpan lagi; keputusan tidak akan digandakan.' : error.message;
            feedback.focus();
        } finally {
            submitting.delete(target); target.removeAttribute('aria-busy'); if (button) button.disabled = false;
        }
    };
    on(form, 'submit', event => {
        event.preventDefault(); sync();
        if (pendingComment) {status.textContent = 'Simpan atau batalkan komentar yang sedang ditulis.'; commentInput.focus(); return;}
        if (!pdf || draft.some(mark => mark.page > pdf.numPages) || draft.length > 300) {status.textContent='Periksa PDF sebelum mengirim.';return;}
        send(form);
    });
    on(endorseForm, 'submit', event => {
        event.preventDefault();
        if (!pdf || !pageReady || !imagesReady || !draft.some(a => a.tool === 'signature') || (stampEnabled() && images.has('stamp') && !draft.some(a => a.tool === 'stamp'))) {status.textContent = 'Letakkan tanda tangan dan stempel yang dipilih pada halaman terlebih dahulu.';return;}
        for (const kind of ['signature','stamp']) {
            const mark = kind === 'stamp' && !stampEnabled() ? null : draft.find(a => a.tool === kind);
            for (const coordinate of ['page','x','y','w','h']) {const field = root.querySelector('[data-endorsement-position="'+kind+'-'+coordinate+'"]');if (field) field.value = mark ? String(mark[coordinate]) : '';}
        }
        send(endorseForm);
    });
    on(document, 'livewire:navigate', event => {if ((draft.length || pendingComment || submitting.size) && !root.dataset.submitted && !window.confirm('Perubahan pada PDF belum disimpan. Tinggalkan halaman?')) event.preventDefault();});
    on(window, 'beforeunload', event => {if ((draft.length || pendingComment || submitting.size) && !root.dataset.submitted) {event.preventDefault();event.returnValue = '';}});
    let task;
    dispose = () => { dead = true; rendering?.cancel(); task?.destroy(); listeners.forEach(fn => fn()); images.forEach(url => URL.revokeObjectURL(url)); };
    try {
        const { getDocument } = await runtimeLoader();
        if (dead) return;
        task = getDocument({ url: root.dataset.source, httpHeaders:{'X-Requested-With':'XMLHttpRequest'}, withCredentials: true, isEvalSupported: false, enableXfa: false, useSystemFonts: true });
        pdf = await task.promise;
        if (pdf.numPages > 300) throw new Error('Maximum PDF review pages exceeded');
        if (!dead) { $('[data-pdf-page]').max = String(pdf.numPages); await safeRender(); }
        if (!dead && endorseForm) {
            try { await loadSavedImages(); }
            catch { status.textContent = 'Tanda tangan atau stempel tidak dapat dimuat. Periksa Pengaturan Akun atau masuk kembali.'; }
        }
    }
    catch { if (!dead) status.textContent = 'PDF tidak dapat dibuka. Pastikan sesi masih aktif; coba muat ulang atau unduh PDF asli.'; }
}
