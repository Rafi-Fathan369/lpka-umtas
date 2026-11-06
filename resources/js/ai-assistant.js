// No credentials or conversation content are written to browser storage.
export function appendAiAnswer(doc, transcript, question, result, origin) {
    const element = (tag, text, className) => {
        const node = doc.createElement(tag);
        if (text) node.textContent = text;
        if (className) node.className = className;
        return node;
    };
    const asked = element('article', '', 'ai-message ai-message-question');
    asked.append(element('h3', 'Pertanyaan Anda'));
    asked.append(element('p', question));
    const answer = element('article', '', 'ai-message ai-message-answer');
    answer.append(element('h3', result.status === 'SUCCESS' ? 'Asisten LPKA' : 'Informasi LPKA'), element('p', result.text));
    if (Array.isArray(result.suggestions) && result.suggestions.length) {
        const list = element('ul');
        result.suggestions.slice(0, 10).forEach(text => { if (typeof text === 'string') list.append(element('li', text)); });
        answer.append(list);
    }
    if (Array.isArray(result.sources) && result.sources.length) {
        const list = element('ul');
        result.sources.slice(0, 8).forEach(source => {
            try {
                const url = new URL(source.url, origin);
                if (url.origin !== new URL(origin).origin || !['http:', 'https:'].includes(url.protocol) || url.username || url.password || typeof source.title !== 'string') return;
                const link = element('a', source.title);
                link.href = url.href;
                const item = element('li');
                item.append(link);
                list.append(item);
            } catch { /* Invalid links never become executable markup. */ }
        });
        if (list.childElementCount) answer.append(element('h3', 'Sumber informasi'), list);
    }
    if (typeof result.notice === 'string') answer.append(element('p', result.notice, 'ai-notice'));
    transcript.append(asked, answer);
    while (transcript.childElementCount > 20) transcript.firstElementChild.remove();
}

let cleanup = () => {};
export function disposeAiAssistant() {
    cleanup();
    cleanup = () => {};
}
export function initializeAiAssistant(doc = document, win = window) {
    disposeAiAssistant();
    const workspace = doc.querySelector('[data-ai-workspace]');
    if (!workspace || !win.fetch || !win.FormData || !win.AbortController) return;
    const form = workspace.querySelector('[data-ai-form]');
    const question = form.querySelector('[name="question"]');
    const submit = form.querySelector('[data-ai-submit]');
    const feedback = workspace.querySelector('[data-ai-feedback]');
    const transcript = workspace.querySelector('[data-ai-transcript]');
    const reset = workspace.querySelector('[data-ai-reset]');
    const listeners = [];
    let pending;
    let disposed = false;
    const listen = (node, name, handler) => {
        node.addEventListener(name, handler);
        listeners.push(() => node.removeEventListener(name, handler));
    };
    const busy = value => {
        submit.disabled = value;
        question.readOnly = value;
        reset.disabled = value;
        form.setAttribute('aria-busy', String(value));
    };
    workspace.querySelectorAll('[data-ai-example]').forEach(button => {
        button.hidden = false;
        listen(button, 'click', () => {
            if (pending) return;
            question.value = button.textContent.trim();
            question.focus();
        });
    });
    reset.hidden = false;
    listen(reset, 'click', () => { transcript.replaceChildren(); feedback.textContent = ''; question.value = ''; question.focus(); });
    listen(form, 'submit', async event => {
        event.preventDefault();
        if (pending || !form.reportValidity()) return;
        const text = question.value.trim();
        if (!text) { feedback.textContent = 'Tuliskan pertanyaan Anda terlebih dahulu.'; question.focus(); return; }
        pending = new win.AbortController();
        busy(true);
        feedback.textContent = 'Sedang mencari jawaban dari sumber LPKA…';
        try {
            const response = await win.fetch(form.action, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json' }, body: new win.FormData(form), signal: pending.signal });
            if (disposed) return;
            if (response.status === 429) throw new Error('Batas permintaan tercapai. Silakan coba kembali nanti.');
            if (response.status === 419 || response.redirected) throw new Error('Sesi halaman berakhir. Muat ulang halaman sebelum bertanya kembali.');
            const data = await response.json();
            if (!response.ok) throw new Error(response.status === 422 ? 'Periksa pertanyaan dan jenis bantuan, lalu coba kembali.' : 'Bantuan belum tersedia. Silakan coba kembali.');
            if (typeof data.text !== 'string' || data.text.length > 30000) throw new Error('Jawaban belum dapat ditampilkan. Silakan coba kembali.');
            appendAiAnswer(doc, transcript, text, data, win.location.href);
            transcript.scrollTop = transcript.scrollHeight;
            question.value = '';
            feedback.textContent = '';
        } catch (error) {
            if (!disposed && error.name !== 'AbortError') feedback.textContent = error.message.startsWith('Batas ') || error.message.startsWith('Sesi ') || error.message.startsWith('Periksa ') ? error.message : 'Koneksi terputus atau jawaban belum tersedia. Pertanyaan tetap tersimpan di formulir; coba kembali.';
        } finally {
            pending = undefined;
            if (!disposed) { busy(false); if (!workspace.closest?.('[hidden]')) question.focus(); }
        }
    });
    cleanup = () => { disposed = true; pending?.abort(); listeners.forEach(remove => remove()); busy(false); };
    listen(doc, 'livewire:navigating', cleanup);
}
