// Enhancement of the existing Flux sidebar; Flux remains the state/viewport owner.
const dashboardControllers = new WeakMap();

export function initializeDashboard(doc = document) {
    const previous = dashboardControllers.get(doc);
    const root = doc.querySelector('.dashboard-app');
    if (!root || previous?.root === root) {
        if (!root) previous?.cleanup();
        return;
    }
    previous?.cleanup();
    const controller = new AbortController();
    const signal = controller.signal;
    const sidebar = root.querySelector('[data-flux-sidebar]');
    const toggle = root.querySelector('[data-flux-sidebar-toggle]');
    const closeButton = sidebar?.querySelector('[data-flux-sidebar-collapse] button');
    const main = root.querySelector('#dashboard-content');
    const header = root.querySelector('.dashboard-topbar');
    const dialog = root.querySelector('[data-dashboard-confirmation]');
    const win = doc.defaultView;
    let pending = null;
    let wasOpen = false;
    const approved = new WeakSet();
    const fallbackConfirmations = new Map();
    root.querySelectorAll('form[data-confirm-message]').forEach(form => {
        fallbackConfirmations.set(form, form.getAttribute('onsubmit'));
        form.removeAttribute('onsubmit');
    });
    if (closeButton) closeButton.setAttribute('aria-label', 'Tutup navigasi');
    if (sidebar && toggle) {
        sidebar.id ||= 'dashboard-sidebar';
        toggle.setAttribute('aria-controls', sidebar.id);
    }

    const mobile = () => sidebar?.hasAttribute('data-flux-sidebar-on-mobile');
    const open = () => mobile() && !sidebar.hasAttribute('data-flux-sidebar-collapsed-mobile');
    function syncNavigation() {
        if (!sidebar) return;
        const opened = open();
        root.toggleAttribute('data-dashboard-drawer-open', !!opened);
        sidebar.setAttribute('role', opened ? 'dialog' : 'complementary');
        if (opened) sidebar.setAttribute('aria-modal', 'true');
        else sidebar.removeAttribute('aria-modal');
        sidebar.inert = !!mobile() && !opened;
        if (main) main.inert = !!opened;
        if (header) header.inert = !!opened;
        toggle?.setAttribute('aria-expanded', String(!!opened));
        if (opened && !wasOpen) closeButton?.focus();
        if (!opened && wasOpen && sidebar.contains(doc.activeElement)) toggle?.focus();
        wasOpen = !!opened;
    }
    function dismissNavigation() {
        if (!open()) return;
        doc.dispatchEvent(new win.CustomEvent('flux-sidebar-toggle'));
        syncNavigation();
    }
    const observer = sidebar && win?.MutationObserver ? new win.MutationObserver(syncNavigation) : null;
    observer?.observe(sidebar, { attributes: true, attributeFilter: ['data-flux-sidebar-on-mobile', 'data-flux-sidebar-collapsed-mobile'] });
    syncNavigation();

    doc.addEventListener('click', event => {
        if (sidebar?.contains(event.target) && event.target.closest?.('a[href]')) dismissNavigation();
    }, { signal });
    doc.addEventListener('keydown', event => {
        if (!open() || event.defaultPrevented || dialog?.open) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            dismissNavigation();
            toggle?.focus();
        } else if (event.key === 'Tab') {
            const controls = [...sidebar.querySelectorAll('a[href], button, input, select, textarea, [tabindex="0"]')]
                .filter(element => !element.disabled && !element.closest('[inert]') && element.getClientRects().length);
            if (!controls.length) return;
            const first = controls[0], last = controls.at(-1);
            if (event.shiftKey && (doc.activeElement === first || !sidebar.contains(doc.activeElement))) {
                event.preventDefault(); last.focus();
            } else if (!event.shiftKey && (doc.activeElement === last || !sidebar.contains(doc.activeElement))) {
                event.preventDefault(); first.focus();
            }
        }
    }, { signal });

    function restoreFocus() {
        const target = pending?.submitter;
        pending = null;
        if (target?.isConnected) target.focus();
    }
    const cancel = dialog?.querySelector('[data-confirm-cancel]');
    const proceed = dialog?.querySelector('[data-confirm-proceed]');
    cancel?.addEventListener('click', () => { dialog.close(); restoreFocus(); }, { signal });
    dialog?.addEventListener('cancel', () => { restoreFocus(); }, { signal });
    proceed?.addEventListener('click', () => {
        if (!pending) return;
        const { form, submitter } = pending;
        pending = null;
        dialog.close();
        approved.add(form);
        // requestSubmit retains validation and the original button name/value.
        form.requestSubmit(submitter ?? undefined);
        approved.delete(form);
    }, { signal });
    doc.addEventListener('submit', event => {
        const form = event.target;
        if (!root.contains(form) || !form.matches?.('form[data-confirm-message]')) return;
        if (approved.delete(form)) return;
        event.preventDefault();
        if (pending) return;
        let message = form.dataset.confirmMessage;
        const decision = form.querySelector('[name="decision"]');
        if (decision?.selectedOptions?.[0]) message += ' Keputusan: ' + decision.selectedOptions[0].textContent.trim() + '.';
        else if (event.submitter?.name === 'decision') message += ' Keputusan: ' + event.submitter.textContent.trim() + '.';
        if (!dialog?.showModal) {
            if (form.closest?.('[data-v5-workspace]')) {
                let notice = form.querySelector('[data-confirm-unavailable]');
                if (!notice) { notice = doc.createElement('p'); notice.dataset.confirmUnavailable = 'true'; notice.setAttribute('role','alert'); form.append(notice); }
                notice.textContent = 'Modal konfirmasi tidak tersedia. Muat ulang atau gunakan browser yang mendukung dialog.';
                return;
            }
            if (win.confirm(message)) {
                approved.add(form); form.requestSubmit(event.submitter ?? undefined); approved.delete(form);
            }
            return;
        }
        pending = { form, submitter: event.submitter };
        const title = dialog.querySelector('[data-confirm-title]');
        const action = event.submitter?.value;
        const proposalDecision = form.closest?.('[data-v5-workspace]') && event.submitter?.name === 'decision';
        if (title) title.textContent = proposalDecision ? ({approved:'Teruskan ke Kepala LPKA?',revision_requested:'Kirim Permintaan Revisi?',rejected:'Tolak Proposal?'})[action] : (form.dataset.confirmTitle || 'Konfirmasi tindakan');
        proceed.textContent = proposalDecision ? ({approved:'Ya, Teruskan',revision_requested:'Kirim Revisi',rejected:'Ya, Tolak'})[action] : (form.dataset.confirmLabel || 'Lanjutkan');
        dialog.querySelector('[data-confirm-description]').textContent = message;
        proceed.toggleAttribute('data-danger', form.hasAttribute('data-confirm-danger') || event.submitter?.value === 'rejected');
        dialog.showModal();
        cancel?.focus();
    }, { capture: true, signal });
    dashboardControllers.set(doc, { root, cleanup() {
        controller.abort();
        observer?.disconnect();
        if (main) main.inert = false;
        if (header) header.inert = false;
        if (sidebar) sidebar.inert = false;
        root.removeAttribute('data-dashboard-drawer-open');
        fallbackConfirmations.forEach((handler, form) => { if (handler) form.setAttribute('onsubmit', handler); });
        if (dialog?.open) dialog.close();
        pending = null;
        dashboardControllers.delete(doc);
    } });
}
