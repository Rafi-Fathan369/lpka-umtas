export function validateFileSize(input) {
    const maximum = Number(input.dataset.maxFileBytes);
    const oversized = Array.from(input.files || []).some(file => file.size > maximum);
    const message = oversized ? `Berkas melebihi batas ${maximum / 1024 / 1024} MB. Pilih berkas yang lebih kecil sebelum mengirim.` : '';
    input.setCustomValidity(message);
    const output = document.getElementById(input.getAttribute('aria-describedby'));
    if (output) output.textContent = message;
    return !oversized;
}

export function initializeUploadGuards() {
    document.querySelectorAll('input[type="file"][data-max-file-bytes]').forEach(input => {
        if (input.dataset.uploadGuardReady) return;
        input.dataset.uploadGuardReady = '1';
        input.addEventListener('change', () => validateFileSize(input));
        input.form?.addEventListener('submit', event => {
            if (!validateFileSize(input)) {
                event.preventDefault();
                input.reportValidity();
                input.focus();
            }
        });
    });
}
