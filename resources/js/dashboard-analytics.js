import { Chart, BarController, BarElement, DoughnutController, ArcElement, LineController, LineElement, PointElement, CategoryScale, LinearScale, Tooltip, Legend } from 'chart.js';
import { chartConfiguration, dashboardFilterUrl } from './dashboard-chart-options.js';

Chart.register(BarController, BarElement, DoughnutController, ArcElement, LineController, LineElement, PointElement, CategoryScale, LinearScale, Tooltip, Legend);
Chart.defaults.font.family = "'Instrument Sans', ui-sans-serif, system-ui, sans-serif";

let activeCleanup;

export function initializeDashboardAnalytics(doc = document, adapters = {}) {
    activeCleanup?.();
    const root = doc.querySelector('[data-analytics-dashboard]');
    if (!root) return;
    const win = doc.defaultView || window;
    const fetchData = adapters.fetch || win.fetch.bind(win);
    const ChartClass = adapters.Chart || Chart;
    const FormDataClass = adapters.FormData || win.FormData;
    const motion = win.matchMedia('(prefers-reduced-motion: reduce)');
    const form = root.querySelector('[data-analytics-filters]');
    const content = root.querySelector('[data-analytics-content]');
    const feedback = root.querySelector('[data-analytics-feedback]');
    const reset = root.querySelector('[data-analytics-reset]');
    const defaults = new Map([...form.elements].filter(el => el.name).map(el => [el.name, el.value]));
    defaults.set('period', '6');
    defaults.set('month', root.dataset.defaultMonth);
    defaults.set('year', root.dataset.defaultYear);
    ['division_id', 'service_type_id', 'status', 'academic_year_id', 'achievement_status'].forEach(key => defaults.set(key, ''));
    let charts = [];
    let pending;
    let generation = 0;
    let disposed = false;
    const destroyCharts = () => { charts.forEach(chart => chart.destroy()); charts = []; };
    const draw = () => {
        destroyCharts();
        const specs = JSON.parse(content.querySelector('[data-analytics-payload]').textContent);
        for (const spec of specs) {
            const canvas = content.querySelector(`[data-analytics-chart="${spec.id}"]`);
            if (!canvas || canvas.parentElement.hidden) continue;
            charts.push(new ChartClass(canvas, chartConfiguration(spec, motion.matches)));
        }
    };
    const customDates = () => {
        const custom = form.elements.period.value === 'custom';
        form.querySelectorAll('[data-analytics-custom]').forEach(label => {
            label.hidden = !custom;
            label.querySelector('input').disabled = !custom;
            label.querySelector('input').required = custom;
        });
        form.elements.month.disabled = custom;
        form.elements.year.disabled = custom;
    };
    const load = async (url, history = true) => {
        pending?.abort();
        pending = new AbortController();
        const current = ++generation;
        root.setAttribute('aria-busy', 'true');
        feedback.removeAttribute('data-error');
        feedback.textContent = 'Memperbarui dashboard…';
        try {
            const response = await fetchData(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin', signal: pending.signal });
            if (response.redirected || response.status === 401) throw new Error('Sesi berakhir. Muat ulang halaman untuk masuk kembali.');
            if (response.status === 403) throw new Error('Anda tidak memiliki akses ke data ini.');
            if (!response.ok && response.status !== 422) throw new Error('Data belum dapat diperbarui. Silakan coba lagi.');
            let payload;
            try { payload = await response.json(); } catch { throw new Error('Data belum dapat diperbarui. Silakan coba lagi.'); }
            if (current !== generation || disposed) return;
            if (!response.ok) throw new Error(Object.values(payload.errors || {}).flat().join(' ') || 'Periksa pilihan filter.');
            destroyCharts();
            // HTML is produced exclusively by the authenticated Blade endpoint; user fields are escaped there.
            content.innerHTML = payload.html;
            draw();
            if (history) win.history.pushState(null, '', url);
            feedback.textContent = 'Dashboard diperbarui.';
        } catch (error) {
            if (error.name === 'AbortError' || current !== generation || disposed) return;
            feedback.setAttribute('data-error', '');
            feedback.textContent = error.message || 'Data belum dapat diperbarui.';
        } finally {
            if (current === generation && !disposed) root.setAttribute('aria-busy', 'false');
        }
    };
    const submit = (event) => { event?.preventDefault(); if (form.reportValidity()) load(dashboardFilterUrl(root.dataset.endpoint, new FormDataClass(form))); };
    const change = (event) => { customDates(); if (event.target.matches('select, input') && form.reportValidity()) submit(); };
    const restore = () => {
        const query = new URL(win.location.href).searchParams;
        for (const el of form.elements) if (el.name) el.value = query.get(el.name) ?? defaults.get(el.name);
        customDates();
        load(new URL(win.location.href), false);
    };
    const clear = (event) => {
        event.preventDefault();
        for (const el of form.elements) if (el.name) el.value = defaults.get(el.name);
        customDates();
        load(new URL(root.dataset.endpoint));
    };
    customDates();
    draw();
    form.addEventListener('submit', submit);
    form.addEventListener('change', change);
    reset.addEventListener('click', clear);
    win.addEventListener('popstate', restore);
    const updateMotion = () => charts.forEach(chart => { chart.options.animation = motion.matches ? false : { duration: 200 }; chart.update('none'); });
    motion.addEventListener('change', updateMotion);
    activeCleanup = () => {
        disposed = true;
        pending?.abort();
        destroyCharts();
        form.removeEventListener('submit', submit);
        form.removeEventListener('change', change);
        reset.removeEventListener('click', clear);
        win.removeEventListener('popstate', restore);
        motion.removeEventListener('change', updateMotion);
        doc.removeEventListener('livewire:navigating', cleanup);
        activeCleanup = undefined;
    };
    const cleanup = () => activeCleanup?.();
    doc.addEventListener('livewire:navigating', cleanup, { once: true });
}
