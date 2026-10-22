export function deadlineLabel(deadline, currentTime = Date.now()) {
    // Stored timestamps have second precision; include the entire final second.
    const remaining = Date.parse(deadline) + 999 - currentTime;
    if (!Number.isFinite(remaining)) return null;
    if (remaining < 0) return 'Terlambat — LPJ tetap dapat diunggah.';
    const days = Math.floor(remaining / 86400000);
    const hours = Math.floor((remaining % 86400000) / 3600000);
    const minutes = Math.floor((remaining % 3600000) / 60000);
    if (days > 0) return `Sisa ${days} hari ${hours} jam untuk mengirim LPJ.`;
    if (hours > 0) return `Sisa ${hours} jam ${minutes} menit untuk mengirim LPJ.`;
    return 'Tenggat hari ini — segera kirim LPJ.';
}

const activeCountdowns = new WeakMap();
export function initializeProposalLpj(doc = document) {
    activeCountdowns.get(doc)?.();
    const nodes = [...doc.querySelectorAll('[data-lpj-countdown]')];
    if (!nodes.length) return;
    const win = doc.defaultView;
    const refresh = () => nodes.forEach(node => {
        const label = deadlineLabel(node.dataset.lpjCountdown);
        if (label) node.textContent = label;
    });
    refresh();
    const interval = win.setInterval(refresh, 60000);
    const cleanup = () => {
        win.clearInterval(interval);
        doc.removeEventListener('livewire:navigating', cleanup);
        win.removeEventListener('pagehide', cleanup);
        activeCountdowns.delete(doc);
    };
    doc.addEventListener('livewire:navigating', cleanup, { once: true });
    win.addEventListener('pagehide', cleanup, { once: true });
    activeCountdowns.set(doc, cleanup);
}
