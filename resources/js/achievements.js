import { initializeUploadGuards } from './upload-guard.js';
import { initializeLeaderboardSettings } from './leaderboard-settings.js';

const initializedRoots = new WeakSet();

export function uploadFitsBudget(sizes, textBytes, limit) {
    return !limit || sizes.reduce((sum, size) => sum + size, 0) + textBytes + 128 * 1024 < limit;
}

export function initializeAchievements() {
    document.querySelectorAll('[data-achievements]').forEach(root => {
        if (initializedRoots.has(root)) return;
        initializedRoots.add(root);
        root.dataset.ready = 'true';
        initializeLeaderboardSettings(root);
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
        let animationFrames = [];
        let observer;
        const animate = (previous = new Map()) => {
            animationFrames.forEach(cancelAnimationFrame);
            animationFrames = [];
            observer?.disconnect();
            root.querySelectorAll('[data-ach-count]').forEach((node, index) => {
                const target = Number(node.dataset.achCount);
                if (reduced.matches || !Number.isFinite(target)) return;
                const from = previous.get(index) ?? 0;
                const started = performance.now();
                const tick = now => {
                    if (!node.isConnected) return;
                    const progress = Math.min(1, (now - started) / 650);
                    node.textContent = Math.round(from + (target - from) * (1 - (1 - progress) ** 3)).toLocaleString('id-ID');
                    if (progress < 1) animationFrames.push(requestAnimationFrame(tick));
                };
                animationFrames.push(requestAnimationFrame(tick));
            });
            root.querySelectorAll('.ach-stacked i').forEach(node => {
                if (!reduced.matches && node.animate) node.animate([{ width: '0%' }, { width: node.style.getPropertyValue('--bar') }], { duration: 600, easing: 'cubic-bezier(.2,.7,.3,1)' });
            });
            root.querySelectorAll('.ach-slice,.ach-ring').forEach(node => {
                if (!reduced.matches && node.animate) node.animate([{ opacity: 0, strokeDasharray: '0 100' }, { opacity: 1, strokeDasharray: node.getAttribute('stroke-dasharray') }], { duration: 700, easing: 'ease-out' });
            });
            if ('IntersectionObserver' in window && !reduced.matches) {
                observer = new IntersectionObserver(entries => entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.animate?.([{ transform: 'translateY(12px)', opacity: .5 }, { transform: 'translateY(0)', opacity: 1 }], { duration: 350, easing: 'ease-out' });
                        observer.unobserve(entry.target);
                    }
                }), { threshold: .08 });
                root.querySelectorAll('[data-ach-reveal]').forEach(node => observer.observe(node));
            }
        };
        animate();
        root.addEventListener('click', async event => {
            const remove = event.target.closest('[data-ach-delete-open]');
            if (remove?.dataset.achDeleteOpen) {
                const dialog = document.getElementById(remove.dataset.achDeleteOpen);
                if (dialog && !dialog.open) {
                    dialog.showModal();
                    dialog.querySelector('[name="reason"]')?.focus();
                }
                return;
            }
            const cancel = event.target.closest('[data-ach-delete-close]');
            if (cancel?.dataset.achDeleteClose !== undefined) {
                cancel.closest('dialog')?.close();
                return;
            }
            const button = event.target.closest('[data-ach-copy]');
            if (!button) return;
            const status = button.closest('details').querySelector('[role="status"]');
            try {
                await navigator.clipboard.writeText(button.dataset.achCopy);
                status.textContent = 'Data tersalin.';
            } catch {
                status.textContent = 'Salin teks di bawah ini:';
                const input = document.createElement('textarea');
                input.value = button.dataset.achCopy;
                input.readOnly = true;
                status.append(input);
                input.focus(); input.select();
            }
        });
        const filters = root.querySelector('[data-ach-filters]');
        let pending;
        const load = async url => {
            pending?.abort();
            pending = new AbortController();
            const controller = pending;
            const loading = root.querySelector('[data-ach-loading]');
            const results = root.querySelector('[data-ach-results]');
            loading.hidden = false;
            results.setAttribute('aria-busy', 'true');
            const previous = new Map([...root.querySelectorAll('[data-ach-count]')].map((node, i) => [i, Number(node.dataset.achCount)]));
            try {
                const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: controller.signal, credentials: 'same-origin' });
                if (!response.ok) throw new Error('fetch');
                const payload = await response.json();
                if (pending !== controller || !root.isConnected) return;
                if (typeof payload.html !== 'string') throw new Error('html');
                results.innerHTML = payload.html;
                history.replaceState({}, '', url);
                document.dispatchEvent(new CustomEvent('achievements:filters-applied'));
                animate(previous);
            } catch (error) {
                if (error.name !== 'AbortError' && root.isConnected) window.location.assign(url);
            } finally {
                if (pending === controller) { loading.hidden = true; results.removeAttribute('aria-busy'); }
            }
        };
        if (filters) {
            filters.addEventListener('submit', event => {
                event.preventDefault();
                const url = new URL(filters.action);
                url.search = new URLSearchParams(new FormData(filters)).toString();
                load(url.href);
            });
            filters.addEventListener('change', event => { if (event.target.tagName === 'SELECT') filters.requestSubmit(); });
            root.querySelector('[data-ach-results]').addEventListener('click', event => {
                const link = event.target.closest('a[href]');
                if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                const url = new URL(link.href);
                if (url.pathname === new URL(filters.action).pathname && url.searchParams.has('page')) { event.preventDefault(); load(url.href); }
            });
        }
        root.querySelectorAll('[data-ach-link-picker]').forEach(picker => {
            let searchRequest;
            picker.querySelector('[data-ach-link-search]').addEventListener('click', async () => {
                searchRequest?.abort();
                searchRequest = new AbortController();
                const request = searchRequest;
                const results = picker.querySelector('[data-ach-link-results]');
                const selected = picker.querySelector('[data-ach-link-selected]');
                const id = picker.querySelector('[data-ach-link-id]');
                id.value = '';
                selected.textContent = 'Belum ada akun dipilih.';
                const query = picker.querySelector('[data-ach-link-query]').value.trim();
                if (query.length < 2) { results.textContent = 'Masukkan minimal dua karakter.'; return; }
                results.textContent = 'Mencari akun…';
                try {
                    const url = new URL(picker.dataset.url); url.searchParams.set('q', query);
                    const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin', signal: request.signal });
                    if (!response.ok) throw new Error('search');
                    const payload = await response.json();
                    if (searchRequest !== request || !picker.isConnected) return;
                    results.replaceChildren();
                    if (!payload.students.length) results.textContent = 'Akun tidak ditemukan. Peserta tanpa akun tetap tercatat.';
                    payload.students.forEach(student => {
                        const button = document.createElement('button');
                        button.type = 'button'; button.className = 'ach-button';
                        button.textContent = `${student.name} · ${student.nim} · ${student.study_program ?? ''}`;
                        button.addEventListener('click', () => {
                            id.value = student.id;
                            selected.textContent = `Akun dipilih: ${student.name} · ${student.nim}`;
                            picker.querySelector('[name="confirmed"]').checked = false;
                        });
                        results.append(button);
                    });
                } catch (error) { if (error.name !== 'AbortError') results.textContent = 'Pencarian belum berhasil. Coba kembali.'; }
            });
        });
        const form = root.querySelector('[data-ach-form]');
        if (!form) return;
        const confirmation = form.querySelector('[data-ach-confirm-summary]');
        const summarize = () => {
            if (!confirmation) return;
            confirmation.replaceChildren();
            ['competition', 'organizer', 'year', 'level_id', 'rank_id', 'award_subtype', 'participation_id'].forEach(name => {
                const input = form.elements.namedItem(name);
                if (!input?.value) return;
                const row = document.createElement('div');
                const term = document.createElement('dt');
                const value = document.createElement('dd');
                term.textContent = { competition: 'Kompetisi', organizer: 'Penyelenggara', year: 'Tahun', level_id: 'Level', rank_id: 'Peringkat', award_subtype: 'Capaian asli', participation_id: 'Kepesertaan' }[name];
                value.textContent = input.tagName === 'SELECT' ? input.selectedOptions[0]?.textContent : input.value;
                row.append(term, value); confirmation.append(row);
            });
        };
        let serverErrors;
        try { serverErrors = JSON.parse(form.dataset.achErrors ?? '{}'); } catch { serverErrors = {}; }
        [...(form.elements ?? [])].forEach(input => {
            const key = input.name?.replace(/\[([^\]]+)\]/g, '.$1');
            if (!serverErrors[key]) return;
            const error = document.createElement('span');
            error.className = 'ach-field-error'; error.textContent = serverErrors[key].join(' ');
            error.id = `ach-error-${key.replaceAll('.', '-')}`;
            input.setAttribute('aria-invalid', 'true'); input.setAttribute('aria-describedby', error.id);
            input.insertAdjacentElement('afterend', error);
        });
        const stages = [...form.querySelectorAll('[data-ach-stage]')];
        const tabs = [...form.querySelectorAll('[data-ach-step]')];
        let step = 0;
        const show = target => {
            step = Math.max(0, Math.min(stages.length - 1, target));
            stages.forEach((node, i) => { node.hidden = i !== step; });
            tabs.forEach((node, i) => { node.setAttribute('aria-current', i === step ? 'step' : 'false'); node.classList.toggle('is-complete', i < step); });
            form.querySelector('[data-ach-back]').hidden = step === 0;
            form.querySelector('[data-ach-next]').hidden = step === 3;
            form.querySelector('[data-ach-save]').hidden = step !== 3;
            form.querySelector('[data-ach-step-label]').textContent = `${step + 1} dari 4`;
            form.querySelector('[data-ach-progress]').style.width = `${(step + 1) / 4 * 100}%`;
            if (step === 3) summarize();
        };
        show(0);
        tabs.forEach((node, i) => node.addEventListener('click', () => show(i)));
        form.querySelector('[data-ach-next]').addEventListener('click', () => {
            const invalid = [...stages[step].querySelectorAll('input,select,textarea')].find(node => !node.checkValidity());
            if (invalid) { invalid.reportValidity(); return; }
            show(step + 1);
        });
        form.querySelector('[data-ach-back]').addEventListener('click', () => show(step - 1));
        let invalidStageOpened = false;
        form.addEventListener('invalid', event => {
            if (invalidStageOpened) return;
            const stage = event.target.closest('[data-ach-stage]');
            if (stage) {
                invalidStageOpened = true;
                show(stages.indexOf(stage));
                queueMicrotask(() => { invalidStageOpened = false; });
            }
        }, true);
        form.addEventListener('submit', event => {
            const files = [...form.querySelectorAll('input[type="file"]')].flatMap(input => [...input.files]);
            const textBytes = new TextEncoder().encode([...new FormData(form).values()].filter(value => typeof value === 'string').join('')).length;
            if (!uploadFitsBudget(files.map(file => file.size), textBytes, Number(form.dataset.achPostMax))) {
                event.preventDefault();
                const warning = form.querySelector('[data-ach-upload-warning]');
                warning.textContent = 'Gabungan file melebihi batas permintaan server. Pilih file lebih kecil atau gunakan tautan sertifikat/bukti. Input Anda tetap tersimpan pada formulir ini.';
                warning.hidden = false;
                show(1);
                warning.scrollIntoView({ block: 'center', behavior: reduced.matches ? 'auto' : 'smooth' });
                return;
            }
            const button = form.querySelector('[data-ach-save]');
            button.disabled = true;
            button.textContent = 'Menyimpan…';
        });
        let memberIndex = Math.max(0, ...[...form.querySelectorAll('[data-ach-member] input')].map(node => Number(node.name.match(/\[(\d+)\]/)?.[1] ?? 0))) + 1;
        let adviserIndex = Math.max(0, ...[...form.querySelectorAll('[data-ach-adviser] input')].map(node => Number(node.name.match(/\[(\d+)\]/)?.[1] ?? 0))) + 1;
        const add = kind => {
            const members = kind === 'member';
            const container = form.querySelector(members ? '[data-ach-members]' : '[data-ach-advisers]');
            if (container.children.length >= (members ? 50 : 10)) return;
            const template = form.querySelector(`[data-ach-${kind}-template]`);
            const index = members ? memberIndex++ : adviserIndex++;
            const key = globalThis.crypto?.randomUUID?.() ?? '10000000-1000-4000-8000-100000000000'.replace(/[018]/g, digit => (Number(digit) ^ crypto.getRandomValues(new Uint8Array(1))[0] & 15 >> Number(digit) / 4).toString(16));
            container.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', index).replaceAll('__KEY__', key));
            initializeUploadGuards();
            container.lastElementChild.querySelector('input:not([type="hidden"])')?.focus();
        };
        form.querySelector('[data-ach-add-member]').addEventListener('click', () => add('member'));
        form.querySelector('[data-ach-add-adviser]').addEventListener('click', () => add('adviser'));
        form.addEventListener('click', event => {
            const button = event.target.closest('[data-ach-remove]');
            if (!button) return;
            const row = button.closest('fieldset');
            if (row.matches('[data-ach-member]') && row.parentElement.children.length === 1) return;
            row.remove();
        });
        const picker = form.querySelector('[data-ach-owner-picker]');
        if (picker) {
            picker.querySelector('[data-ach-student-search]').addEventListener('click', async () => {
                const query = picker.querySelector('[data-ach-student-query]').value.trim();
                const results = picker.querySelector('[data-ach-students]');
                if (query.length < 2) { results.textContent = 'Masukkan minimal dua karakter.'; return; }
                results.textContent = 'Mencari akun…';
                try {
                    const url = new URL(picker.dataset.url); url.searchParams.set('q', query);
                    const response = await fetch(url, { headers: { Accept: 'application/json' } });
                    if (!response.ok) throw new Error('search');
                    const payload = await response.json();
                    results.replaceChildren();
                    if (!payload.students.length) results.textContent = 'Akun tidak ditemukan. Identitas tetap dapat dicatat manual.';
                    payload.students.forEach(student => {
                        const button = document.createElement('button');
                        button.type = 'button'; button.className = 'ach-button';
                        button.textContent = `${student.name} · ${student.nim} · ${student.study_program ?? ''}`;
                        button.addEventListener('click', () => {
                            const owner = picker.querySelector('[data-ach-owner-id]');
                            if (owner.readOnly && owner.value !== String(student.id)) { results.textContent = 'Pemilik akun yang telah ditautkan harus dipertahankan.'; return; }
                            owner.value = student.id;
                            picker.querySelector('[data-ach-selected-owner]').textContent = `Pemilik akun: ${student.name}`;
                            const confirmation = picker.querySelector('[name="confirm_owner"]');
                            if (confirmation) confirmation.checked = false;
                            const member = form.querySelector('[data-ach-member]');
                            member.querySelector('[name$="[nim]"]').value = student.nim;
                            member.querySelector('[name$="[name]"]').value = student.name;
                            member.querySelector('[name$="[study_program]"]').value = student.study_program ?? '';
                            results.textContent = `Terpilih: ${student.name}. Pastikan identitas cocok, lalu centang konfirmasi penautan.`;
                        });
                        results.append(button);
                    });
                } catch { results.textContent = 'Pencarian belum berhasil. Coba kembali.'; }
            });
        }
    });
}
