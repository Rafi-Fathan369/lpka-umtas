// No credentials or conversation content are written to browser storage.
export function appendAiText(doc, container, text) {
    const inline = (node, value) => {
        const parts = value.split(/(\*\*[^*\n]+\*\*|`[^`\n]+`)/g);
        if (parts.length === 1) { node.textContent = value; return; }
        parts.forEach(part => {
            if (!part) return;
            const bold = part.startsWith('**') && part.endsWith('**');
            const code = part.startsWith('`') && part.endsWith('`');
            const item = doc.createElement(bold ? 'strong' : code ? 'code' : 'span');
            item.textContent = bold ? part.slice(2, -2) : code ? part.slice(1, -1) : part;
            node.append(item);
        });
    };
    let list;
    text.split(/\n\s*\n/).forEach(block => {
        list = undefined;
        block.split('\n').forEach(line => {
            const bullet = line.match(/^\s*(?:[-*•]|\d+[.)])\s+(.+)$/);
            const heading = line.match(/^#{1,3}\s+(.+)$/);
            if (bullet) {
                if (!list) { list = doc.createElement(/^\s*\d/.test(line) ? 'ol' : 'ul'); container.append(list); }
                const item = doc.createElement('li'); inline(item, bullet[1]); list.append(item);
            } else {
                list = undefined;
                if (!line.trim()) return;
                const item = doc.createElement(heading ? 'h4' : 'p'); inline(item, heading ? heading[1] : line); container.append(item);
            }
        });
    });
}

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
    answer.append(element('h3', result.kind === 'general' ? 'Pengetahuan umum' : result.status === 'SUCCESS' ? 'Asisten LPKA' : 'Informasi LPKA'));
    appendAiText(doc, answer, result.text);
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
        if (list.childElementCount) {
            const details = element('details', '', 'ai-sources');
            details.append(element('summary', `Sumber informasi (${list.childElementCount})`), list);
            answer.append(details);
        }
    }
    if (typeof result.notice === 'string' && result.notice.trim()) answer.append(element('p', result.notice, 'ai-notice'));
    transcript.append(asked, answer);
    while (transcript.childElementCount > 20) transcript.firstElementChild.remove();
    return asked;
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
    const feature = form.querySelector('[name="feature"]');
    const submit = form.querySelector('[data-ai-submit]');
    const feedback = workspace.querySelector('[data-ai-feedback]');
    const transcript = workspace.querySelector('[data-ai-transcript]');
    const reset = workspace.querySelector('[data-ai-reset]');
    const listeners = [];
    let pending;
    let disposed = false;
    let history = [];
    const listen = (node, name, handler) => {
        node.addEventListener(name, handler);
        listeners.push(() => node.removeEventListener(name, handler));
    };
    const busy = value => {
        submit.disabled = value;
        question.readOnly = value;
        reset.disabled = value;
        if (feature) feature.disabled = value;
        form.setAttribute('aria-busy', String(value));
        if (value) workspace.setAttribute('data-answer-pending', ''); else workspace.removeAttribute('data-answer-pending');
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
    const clear = () => { transcript.replaceChildren(); history = []; workspace.removeAttribute('data-has-messages'); feedback.textContent = ''; question.value = ''; question.focus(); };
    listen(reset, 'click', clear);
    if (feature) listen(feature, 'change', clear);
    listen(question, 'keydown', event => {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing && form.requestSubmit) { event.preventDefault(); if (!pending) form.requestSubmit(); }
    });
    listen(form, 'submit', async event => {
        event.preventDefault();
        if (pending || !form.reportValidity()) return;
        const text = question.value.trim();
        if (!text) { feedback.textContent = 'Tuliskan pertanyaan Anda terlebih dahulu.'; question.focus(); return; }
        pending = new win.AbortController();
        const requestData = new win.FormData(form);
        if (feature?.value === 'chat') history.forEach((message, index) => {
            requestData.append(`history[${index}][role]`, message.role);
            requestData.append(`history[${index}][content]`, message.content);
        });
        busy(true);
        feedback.textContent = 'Asisten sedang menyiapkan jawaban…';
        try {
            const response = await win.fetch(form.action, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json' }, body: requestData, signal: pending.signal });
            if (disposed) return;
            if (response.status === 429) throw new Error('Batas permintaan tercapai. Silakan coba kembali nanti.');
            if (response.status === 419 || response.redirected) throw new Error('Sesi halaman berakhir. Muat ulang halaman sebelum bertanya kembali.');
            const data = await response.json();
            if (!response.ok) throw new Error(response.status === 422 ? 'Periksa pertanyaan dan jenis bantuan, lalu coba kembali.' : 'Bantuan belum tersedia. Silakan coba kembali.');
            if (typeof data.text !== 'string' || data.text.length > 30000) throw new Error('Jawaban belum dapat ditampilkan. Silakan coba kembali.');
            const asked = appendAiAnswer(doc, transcript, text, data, win.location.href);
            workspace.setAttribute('data-has-messages', '');
            transcript.scrollTop = asked.offsetTop ?? 0;
            if (feature?.value === 'chat' && data.status === 'SUCCESS') {
                // FormData serializes line breaks as CRLF; count that representation.
                const bounded = value => Array.from(value.replace(/\r\n?|\n/g, '\r\n')).slice(0, 1000).join('').replace(/\r$/, '');
                history = [...history, { role: 'user', content: bounded(text) }, { role: 'assistant', content: bounded(data.text) }].slice(-6);
            }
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
