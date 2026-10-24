export function normalizePhone(value) {
    if (!value || !/^[+0-9\s().-]+$/.test(value)) return null;
    let phone = value.replace(/\D/g, ''); if (phone.startsWith('0')) phone = `62${phone.slice(1)}`;
    return /^[1-9][0-9]{7,14}$/.test(phone) ? phone : null;
}
export function whatsappUrl(phone, message) { return phone ? `https://wa.me/${phone}?text=${encodeURIComponent(message)}` : null; }


export function initializeWhatsAppContact(doc = document, win = window) {
    const form = doc.querySelector('[data-wa-contact]');
    if (!form || form.dataset.initialized) return;
    form.dataset.initialized = 'true';
    form.querySelector('[data-wa-test]').addEventListener('click', () => {
        const message = form.querySelector('[data-wa-message]');
        const phone = normalizePhone(form.elements.phone.value);
        const text = form.elements.default_message.value.trim();
        if (!phone || !text) { message.textContent = 'Isi nomor WhatsApp yang valid dan template pesan terlebih dahulu.'; return; }
        win.open(whatsappUrl(phone, text), '_blank', 'noopener,noreferrer');
        message.textContent = 'WhatsApp dibuka untuk uji. Pesan belum dikirim; perubahan tetap perlu disimpan.';
    });
}
