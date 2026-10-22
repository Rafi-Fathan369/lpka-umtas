export const decisionMessages = {
    approved: ['Setujui Proposal?', 'Keputusan akan dicatat dan tugas tindak lanjut dikirim ke Super Admin. ACC bukan tanda tangan digital.', 'Batal', 'Ya, Setujui'],
    revision_requested: ['Kirim Permintaan Revisi?', 'Catatan dan anotasi akan disimpan serta dapat dilihat pihak yang berwenang. Mahasiswa diminta memperbaiki dokumen dan Admin menerima tindak lanjut.', 'Periksa Kembali', 'Kirim Revisi'],
    return_admin: ['Kembalikan ke Admin?', 'Alasan internal dicatat dan pengajuan masuk ke antrean Admin. Setelah koordinasi selesai, pemeriksaan kembali ke Kepala LPKA.', 'Batal', 'Kembalikan ke Admin'],
    meeting: ['Kirim Permintaan Pertemuan?', 'Mahasiswa melihat permintaan pertemuan. Admin menerima tugas koordinasi; belum ada keputusan ACC.', 'Periksa Kembali', 'Kirim Permintaan'],
    hardcopy: ['Minta Dokumen Hardcopy?', 'Instruksi penyerahan disimpan dan Admin menerima tugas koordinasi. Permintaan ini bukan persetujuan.', 'Periksa Kembali', 'Minta Hardcopy'],
    rejected: ['Tolak Proposal?', 'Penolakan dan alasannya menjadi riwayat pemeriksaan. Mahasiswa diberi tahu dan Admin menerima tindak lanjut.', 'Periksa Kembali', 'Ya, Tolak'],
    note: ['Kirim Catatan Review?', 'Catatan dan tanda pada PDF menjadi riwayat sesuai visibilitas yang dipilih. Admin menerima tugas tindak lanjut.', 'Periksa Kembali', 'Kirim Catatan'],
};

export function initializeReviewDecision(root, { sync, valid, on }, win = window) {
    const $ = selector => root.querySelector(selector);
    const form = $('[data-pdf-review-form]');
    if (!form) return;
    const save = $('[data-pdf-save]'), draftButton = $('[data-pdf-draft]'), status = $('[data-pdf-submit-status]');
    const modal = $('[data-pdf-confirm]');
    let approved = false, saving = false, submitting = false;
    const operation = () => form.elements.operation.value;
    const fields = () => {
        const value = operation();
        root.querySelectorAll('[data-review-field]').forEach(el => {
            el.hidden = !el.dataset.reviewField.split(' ').includes(value);
            el.querySelectorAll('input,select,textarea').forEach(input => { input.disabled = el.hidden; });
        });
        if ($('[data-review-message-label]')) $('[data-review-message-label]').textContent = ({approved:'Catatan persetujuan (opsional)',meeting:'Tujuan dan pesan pertemuan',hardcopy:'Instruksi penyerahan',rejected:'Alasan penolakan',revision_requested:'Catatan perbaikan untuk mahasiswa',note:'Catatan review'})[value] || 'Catatan';
        if ($('[data-review-instruction-label]')) $('[data-review-instruction-label]').textContent = value === 'return_admin' ? 'Alasan pengembalian ke Admin (wajib, internal)' : 'Instruksi untuk Super Admin (internal, opsional)';
        if ($('[data-review-outcome]')) $('[data-review-outcome]').textContent = decisionMessages[value]?.[1] || '';
    };
    on(form, 'change', fields); fields();
    const canSend = () => {
        sync();
        if (!valid()) { status.textContent = 'PDF harus siap. Maksimal 300 tanda pada halaman yang tersedia.'; return false; }
        return true;
    };
    const complete = () => {
        const value = operation();
        for (const name of ['applicant_message','admin_instruction','hardcopy_document']) {
            const field = form.elements[name];
            if (!field) continue;
            const required = name === 'applicant_message' ? ['revision_requested','rejected','meeting','hardcopy'].includes(value) : name === 'admin_instruction' ? value === 'return_admin' : value === 'hardcopy';
            field.required = required;
            if (required && !field.value.trim()) { status.textContent = 'Lengkapi catatan atau instruksi wajib untuk keputusan ini.'; field.focus(); return false; }
        }
        if (value === 'revision_requested' && !form.querySelector('[name="revision_requirements[]"]:checked')) { status.textContent = 'Pilih dokumen yang perlu diperbaiki.'; return false; }
        return form.reportValidity ? form.reportValidity() : true;
    };
    on(form, 'submit', event => {
        if (submitting) { event.preventDefault(); return; }
        if (approved) {
            approved = false; submitting = true;
            save.disabled = true; if(draftButton) draftButton.disabled = true;
            status.textContent = 'Mengirim keputusan…'; return;
        }
        event.preventDefault();
        if (saving || !canSend() || !complete()) return;
        if (!modal?.showModal) { status.textContent = 'Modal keputusan tidak tersedia. Muat ulang atau gunakan browser yang mendukung dialog.'; return; }
        const [title, description, cancel, accept] = decisionMessages[operation()];
        $('[data-pdf-confirm-title]').textContent = title; $('[data-pdf-confirm-description]').textContent = description;
        $('[data-pdf-confirm-cancel]').textContent = cancel; $('[data-pdf-confirm-accept]').textContent = accept;
        modal.showModal();
    });
    on($('[data-pdf-confirm-cancel]'), 'click', () => modal.close());
    on($('[data-pdf-confirm-accept]'), 'click', () => {
        if (saving || submitting || !canSend() || !complete()) { modal.close(); return; }
        approved = true; modal.close(); form.requestSubmit(save);
    });
    on(draftButton, 'click', async () => {
        if (saving || submitting || !canSend()) return;
        // A draft may be incomplete; no final-decision validity check is run here.
        saving = true; draftButton.disabled = true; save.disabled = true; status.textContent = 'Menyimpan draft review…';
        const body = new FormData(form);
        body.set('_method','PUT');
        if (!body.has('visibility')) body.set('visibility', operation() === 'return_admin' ? 'INTERNAL':'APPLICANT');
        try {
            const response = await win.fetch(form.dataset.draftUrl, {method:'POST', body, credentials:'same-origin', headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}});
            const result = await response.json();
            if (!response.ok) throw new Error(response.status === 409 ? 'Draft atau tahap berubah. Muat ulang sebelum melanjutkan.' : Object.values(result.errors || {}).flat()[0] || 'Draft gagal disimpan. Periksa sesi dan data review.');
            form.elements.draft_revision.value = String(result.revision); status.textContent = result.message;
        } catch (error) { status.textContent = error.message || 'Koneksi terputus. Draft belum dapat dikonfirmasi tersimpan.'; }
        finally { saving = false; draftButton.disabled = false; save.disabled = false; }
    });
    // The final request uses an explicit visibility even when the selector is hidden.
    on(form, 'formdata', event => {
        if (!event.formData.has('visibility')) event.formData.set('visibility', operation() === 'return_admin' ? 'INTERNAL':'APPLICANT');
    });
}
