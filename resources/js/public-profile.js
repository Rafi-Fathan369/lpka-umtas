let disposeProfile = () => {};

export function profileFocalPosition(x, y) {
    const bounded = value => Math.max(0, Math.min(100, Number.isFinite(Number(value)) ? Number(value) : 50));
    return `${bounded(x)}% ${bounded(y)}%`;
}

export function initializePublicProfile(doc = document, win = window) {
    disposeProfile();
    const disposers = [];
    const listen = (node, type, callback) => {
        node?.addEventListener(type, callback);
        disposers.push(() => node?.removeEventListener(type, callback));
    };
    const page = doc.querySelector('[data-profile-page]');
    const motion = win.matchMedia?.('(prefers-reduced-motion: reduce)');
    if (page && motion && !motion.matches && win.IntersectionObserver) {
        const animations = new Set();
        const observer = new win.IntersectionObserver(entries => {
            entries.forEach(({ target, isIntersecting }) => {
                if (!isIntersecting) return;
                observer.unobserve(target);
                if (motion.matches || !target.animate) return;
                const animation = target.animate(
                    [{ opacity: 0.65, transform: 'translateY(10px)' }, { opacity: 1, transform: 'none' }],
                    { duration: 220, delay: Math.max(0, Math.min(2, Number(target.dataset?.profileOrder) || 0)) * 45, easing: 'ease-out' },
                );
                animations.add(animation);
                animation.onfinish = animation.oncancel = () => animations.delete(animation);
            });
        }, { threshold: 0.08 });
        page.querySelectorAll('[data-profile-reveal]').forEach(element => observer.observe(element));
        const stop = () => { observer.disconnect(); animations.forEach(animation => animation.cancel()); animations.clear(); };
        listen(motion, 'change', () => { if (motion.matches) stop(); });
        disposers.push(stop);
    }
    page?.querySelectorAll('[data-profile-member]').forEach(member => {
        const details = member.querySelector('details');
        if (!details) return;
        let hoverOpened = false;
        listen(member, 'pointerenter', event => {
            if (event.pointerType !== 'mouse' || !win.matchMedia?.('(hover: hover) and (pointer: fine)').matches || details.open) return;
            hoverOpened = true;
            details.open = true;
        });
        listen(member, 'pointerleave', () => {
            if (hoverOpened && !member.contains(doc.activeElement)) details.open = false;
            hoverOpened = false;
        });
        // Explicit activation keeps the section open beyond hover, including keyboard use.
        listen(details.querySelector('summary'), 'click', () => { hoverOpened = false; });
    });

    const editor = doc.querySelector('[data-profile-photo-editor]');
    if (editor) {
        const form = editor.closest('form');
        const field = editor.dataset.photoField;
        const prefix = editor.dataset.photoPrefix;
        const photo = editor.querySelector('[data-profile-photo]');
        const fallback = editor.querySelector('[data-profile-photo-fallback]');
        const message = editor.querySelector('[data-profile-photo-message]');
        const upload = form.querySelector(`[name="${field}"]`);
        const remove = form.querySelector(`[name="remove_${field}"]`);
        const controls = ['x', 'y'].map(axis => form.querySelector(`[name="${prefix}_${axis}"]`));
        const saved = photo.getAttribute('src');
        let objectUrl;
        const position = () => {
            photo.style.objectPosition = profileFocalPosition(controls[0]?.value ?? 50, controls[1]?.value ?? 50);
            controls.forEach(control => { if (control?.nextElementSibling?.tagName === 'OUTPUT') control.nextElementSibling.textContent = `${control.value}%`; });
        };
        const update = () => {
            if (objectUrl) win.URL.revokeObjectURL(objectUrl);
            objectUrl = undefined;
            let src = saved;
            const file = upload.files?.[0];
            upload.setCustomValidity('');
            if (file && !remove?.checked) {
                if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 4 * 1024 * 1024) {
                    message.textContent = 'Pilih JPG, PNG, atau WebP maksimal 4 MB.';
                    upload.setCustomValidity(message.textContent);
                    photo.hidden = true;
                    fallback.hidden = false;
                    return;
                }
                objectUrl = win.URL.createObjectURL(file);
                src = objectUrl;
            }
            photo.hidden = Boolean(remove?.checked || !src);
            fallback.hidden = !photo.hidden;
            if (src) photo.src = src;
            message.textContent = remove?.checked ? 'Foto akan dilepas dari publikasi setelah Simpan. Berkas lama tetap disimpan.' : 'Preview komposisi. Simpan untuk menerapkan perubahan.';
            position();
        };
        controls.forEach(control => listen(control, 'input', position));
        listen(upload, 'change', update);
        listen(remove, 'change', update);
        update();
        disposers.push(() => { if (objectUrl) win.URL.revokeObjectURL(objectUrl); });
    }
    disposeProfile = () => disposers.forEach(dispose => dispose());
}
