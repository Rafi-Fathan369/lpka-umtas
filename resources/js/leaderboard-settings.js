const initialized = new WeakSet();

export function needsLeaderboardConfirmation(initial, current, approved) {
    if (!approved) return true;
    if (initial.effective_on !== current.effective_on || initial.group_method !== current.group_method) return true;
    if (initial.starts_on && initial.ends_on && (initial.starts_on !== current.starts_on || initial.ends_on !== current.ends_on)) return true;
    return Object.entries(initial.rules).some(([rank, levels]) => Object.entries(levels).some(([level, points]) => Number(current.rules?.[rank]?.[level]) !== Number(points)));
}

export function initializeLeaderboardSettings(root = document) {
    root.querySelectorAll('[data-leaderboard-settings]').forEach(form => {
        if (initialized.has(form)) return;
        initialized.add(form);
        const initial = JSON.parse(form.dataset.initialValues);
        const dialog = form.querySelector('[data-leaderboard-confirm]');
        const approved = form.querySelector('[data-leaderboard-approved]');
        const year = form.querySelector('[data-leaderboard-year]');
        const toggle = form.querySelector('[data-leaderboard-points-toggle]');
        const table = form.querySelector('#leaderboard-point-table');
        const identity = form.querySelector('[data-public-identity-toggle]');
        const consent = form.querySelector('[data-public-identity-consent]');
        if (identity && consent) {
            const updateConsent = () => {
                const needed = identity.checked && identity.dataset.initialNames !== '1';
                consent.hidden = !needed;
                consent.querySelector('input').required = needed;
            };
            identity.addEventListener('change', updateConsent);
            updateConsent();
        }
        form.querySelector('[type="submit"]').disabled = false;
        form.querySelector('[data-leaderboard-saving]').hidden = true;
        const current = () => {
            const data = new FormData(form);
            const rules = {};
            for (const [name, value] of data) {
                const match = /^rules\[([^\]]+)\]\[([^\]]+)\]$/.exec(name);
                if (match) (rules[match[1]] ??= {})[match[2]] = Number(value);
            }
            return { effective_on: data.get('effective_on'), group_method: data.get('group_method'), starts_on: data.get('starts_on'), ends_on: data.get('ends_on'), rules };
        };
        year.addEventListener('change', () => {
            const url = new URL(year.dataset.url, window.location.origin);
            url.searchParams.set(year.value ? 'academic_year_id' : 'new_year', year.value || '1');
            window.location.assign(url);
        });
        toggle.addEventListener('click', () => {
            table.hidden = !table.hidden;
            toggle.setAttribute('aria-expanded', String(!table.hidden));
            if (!table.hidden) table.querySelector('input')?.focus();
        });
        form.addEventListener('input', () => { approved.value = '0'; });
        form.addEventListener('change', () => { approved.value = '0'; });
        form.addEventListener('invalid', event => {
            if (table.contains(event.target)) {
                table.hidden = false;
                toggle.setAttribute('aria-expanded', 'true');
            }
        }, true);
        form.addEventListener('submit', event => {
            if (approved.value !== '1' && needsLeaderboardConfirmation(initial, current(), form.dataset.initialApproved === '1')) {
                event.preventDefault();
                if (!dialog.open) dialog.showModal();
                return;
            }
            form.querySelector('[data-leaderboard-saving]').hidden = false;
            form.querySelector('[type="submit"]').disabled = true;
        });
        form.querySelector('[data-leaderboard-cancel]').addEventListener('click', () => { approved.value = '0'; dialog.close(); });
        form.querySelector('[data-leaderboard-apply]').addEventListener('click', () => {
            approved.value = '1';
            dialog.close();
            form.requestSubmit();
        });
        if (dialog.dataset.confirmError === '1') dialog.showModal();
    });
}
