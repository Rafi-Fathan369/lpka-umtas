export function initializeProposalIntake(doc = document) {
    doc.querySelectorAll('[data-proposal-category]').forEach(root => {
        if (root.dataset.initialized) return;
        root.dataset.initialized = 'true';
        const update = () => {
            const category = root.querySelector('[name=proposer_category]:checked')?.value;
            const group = root.querySelector('[data-proposal-organization]');
            group.hidden = category === 'INDIVIDUAL';
            group.querySelectorAll('input,select').forEach(input => { input.disabled = group.hidden; });
            root.querySelectorAll('[data-category]').forEach(option => {
                option.hidden = (category === 'UKM' && option.dataset.category !== 'UKM') || (['HIMPUNAN','BEM'].includes(category) && option.dataset.category !== 'LEMBAGA_MAHASISWA');
            });
            const select = group.querySelector('select');
            if (select?.selectedOptions[0]?.hidden) select.value = '';
        };
        root.addEventListener('change', update); update();
    });
    doc.querySelectorAll('[data-proposal-intake]').forEach(root => {
        if (root.dataset.initialized) return;
        root.dataset.initialized = 'true';
        const fields = [...root.querySelectorAll('[data-proposal-required]')];
        const update = () => {
            const category = root.querySelector('[name=proposer_category]:checked')?.value;
            const needsOrganization = Boolean(category && category !== 'INDIVIDUAL');
            const hasOrganization = Boolean(root.querySelector('[name=ormawa_id]')?.value || root.querySelector('[name=proposer_name]')?.value?.trim());
            const ready = Number(root.dataset.profileReady === 'true') + fields.filter(field => field.type === 'file' ? field.files.length : field.value.trim()).length + Number(needsOrganization && hasOrganization);
            const percent = Math.round(ready / (fields.length + 1 + Number(needsOrganization)) * 100);
            root.querySelector('[data-proposal-progress]').value = percent;
            root.querySelector('[data-proposal-progress-label]').textContent = `Kelengkapan formulir ${percent}%`;
        };
        root.addEventListener('input', update); root.addEventListener('change', update); update();
    });
}
