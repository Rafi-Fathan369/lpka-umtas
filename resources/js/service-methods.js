const controllers = new WeakMap();

export function initializeServiceMethods(doc = document) {
    controllers.get(doc)?.abort();
    const controller = new AbortController();
    controllers.set(doc, controller);
    for (const root of doc.querySelectorAll('[data-service-methods]')) {
        const radios = [...root.querySelectorAll('[data-service-method]')];
        const apply = () => {
            const external = radios.some(radio => radio.checked && radio.value === 'EXTERNAL_LINK');
            for (const panel of root.querySelectorAll('[data-service-external-fields]')) {
                panel.hidden = !external;
                for (const input of panel.querySelectorAll('input, select, textarea')) input.disabled = !external;
            }
            for (const panel of root.querySelectorAll('[data-service-internal-only]')) {
                panel.hidden = external;
                panel.style.display = external ? 'none' : '';
                for (const input of panel.querySelectorAll('input, select, textarea')) input.disabled = external;
            }
        };
        apply();
        for (const radio of radios) radio.addEventListener('change', () => {
            apply();
            root.dispatchEvent(new Event('service-method-changed'));
        }, { signal: controller.signal });
    }
}
