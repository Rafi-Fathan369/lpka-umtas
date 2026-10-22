let stopReveals = () => {};
let stopEditor = () => {};

// Content stays visible without JavaScript, when motion is reduced or if observation fails.
export function revealServiceRecords(root = document, win = window) {
    stopReveals();
    stopReveals = () => {};
    if (!root.querySelectorAll || !win.IntersectionObserver || !win.matchMedia) return;
    const motion = win.matchMedia('(prefers-reduced-motion: reduce)');
    if (motion.matches) return;
    const animations = new Set();
    const observer = new win.IntersectionObserver(entries => {
        for (const { target, isIntersecting } of entries) {
            if (!isIntersecting) continue;
            observer.unobserve(target);
            if (motion.matches || typeof target.animate !== 'function') continue;
            const animation = target.animate([{ opacity: 0.55, transform: 'translateY(12px)' }, { opacity: 1, transform: 'none' }], { duration: 240, easing: 'ease-out' });
            animations.add(animation);
            animation.onfinish = animation.oncancel = () => animations.delete(animation);
        }
    }, { threshold: 0.08 });
    root.querySelectorAll('[data-service-reveal]').forEach(element => observer.observe(element));
    const stop = () => { observer.disconnect(); animations.forEach(animation => animation.cancel()); animations.clear(); };
    const change = () => { if (motion.matches) stop(); };
    motion.addEventListener('change', change);
    stopReveals = () => { stop(); motion.removeEventListener('change', change); };
}

export function initializeServiceMedia(doc = document, win = window) {
    stopEditor();
    stopEditor = () => {};
    revealServiceRecords(doc, win);
    const form = doc.querySelector('[data-service-photo-form]');
    if (!form) return;
    const disposers = [];
    const listen = (target, event, callback) => { target?.addEventListener(event, callback); disposers.push(() => target?.removeEventListener(event, callback)); };
    const image = form.querySelector('[data-record-photo]');
    const fallback = form.querySelector('[data-record-fallback]');
    const shade = form.querySelector('[data-record-shade]');
    const message = form.querySelector('[data-record-photo-message]');
    const upload = form.querySelector('[name="photo"]');
    const remove = form.querySelector('[name="remove_photo"]');
    const button = form.querySelector('[data-photo-submit]');
    const controls = ['x', 'y', 'shade'].map(key => form.querySelector(`[name="photo_${key}"]`));
    const saved = image.getAttribute('src');
    const frame = form.querySelector('[data-service-photo-preview]');
    const ratioButtons = form.querySelectorAll('[data-photo-ratio]');
    let objectUrl;
    const update = () => {
        const [x, y, intensity] = controls.map(input => Number(input.value));
        image.style.objectPosition = `${x}% ${y}%`;
        shade.style.background = `linear-gradient(180deg,rgba(12,39,68,0),rgba(12,39,68,${intensity / 100}))`;
        controls.forEach(input => { input.nextElementSibling.textContent = `${input.value}%`; });
    };
    const choose = () => {
        if (objectUrl) win.URL.revokeObjectURL(objectUrl);
        objectUrl = undefined;
        let src = saved;
        const file = upload.files?.[0];
        upload.disabled = Boolean(remove?.checked);
        upload.setCustomValidity('');
        if (file && !remove?.checked) {
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 5 * 1024 * 1024) {
                message.textContent = 'Pilih JPG, PNG, atau WebP maksimal 5 MB.';
                upload.setCustomValidity(message.textContent);
                image.hidden = true; shade.hidden = true; fallback.hidden = false;
                return;
            }
            objectUrl = win.URL.createObjectURL(file);
            src = objectUrl;
        }
        const hidden = Boolean(remove?.checked || !src);
        image.hidden = hidden; shade.hidden = hidden; fallback.hidden = !hidden;
        if (src) image.src = src;
        message.textContent = remove?.checked ? 'Ilustrasi akan digunakan setelah foto disimpan.' : 'Preview kartu dan hero. Simpan untuk menerapkan perubahan.';
        update();
    };
    controls.forEach(input => listen(input, 'input', update));
    ratioButtons.forEach(button => listen(button, 'click', () => {
        frame.classList.toggle('is-hero', button.dataset.photoRatio === 'hero');
        ratioButtons.forEach(option => option.setAttribute('aria-pressed', String(option === button)));
    }));
    listen(upload, 'change', choose);
    listen(remove, 'change', choose);
    listen(form, 'submit', event => {
        if (!form.checkValidity()) { event.preventDefault(); form.reportValidity(); return; }
        button.disabled = true;
        button.textContent = 'Menyimpan foto…';
    });
    choose();
    stopEditor = () => { disposers.forEach(dispose => dispose()); if (objectUrl) win.URL.revokeObjectURL(objectUrl); };
}
