<x-layouts::app title="Kontak WhatsApp Admin">
<div class="dashboard-page wa-settings mx-auto max-w-2xl">
    <header class="wa-settings-heading"><div><a class="av3-link" href="{{ route('administration.index') }}">← Administrasi</a><x-dashboard-heading>Kontak WhatsApp Admin</x-dashboard-heading><p>Nomor ini digunakan untuk tombol konfirmasi pengajuan dan tombol chat admin pada website publik.</p></div></header>
    @include('service-master.feedback')
    <section class="wa-settings-card">
        @if(!$contact || !$contact->is_active || !app(\App\Services\Submissions\SubmissionWhatsApp::class)->normalize($contact->phone))<p class="wa-settings-notice" role="status">Chat Admin belum tampil di website publik. Simpan nomor yang valid dan aktifkan kontak.</p>@endif
        <form class="wa-settings-form" method="POST" action="{{ route('submission-settings.store') }}" data-wa-contact>@csrf<input type="hidden" name="operation" value="contact">
            <flux:input name="recipient_name" label="Nama kontak penerima" :value="old('recipient_name', $contact?->recipient_name)" required maxlength="150" autocomplete="off"/>
            <flux:input name="phone" type="tel" label="Nomor WhatsApp aktif" :value="old('phone', $contact?->phone)" placeholder="62812xxxxxxxx" description="Nomor 08 akan disimpan sebagai 628." required maxlength="40" autocomplete="tel"/>
            <flux:textarea name="default_message" label="Template pesan default" rows="4" required maxlength="1000">{{ old('default_message', $contact?->default_message ?: \App\Services\Submissions\SubmissionWhatsApp::DEFAULT_MESSAGE) }}</flux:textarea>
            <flux:select name="is_active" label="Status"><option value="1" @selected((int)old('is_active', $contact?->is_active ?? true)===1)>Aktif</option><option value="0" @selected((int)old('is_active', $contact?->is_active ?? true)===0)>Nonaktif</option></flux:select>
            <div class="av3-actions"><button class="av3-button" type="submit">Simpan kontak</button><button class="av3-button av3-button-soft" type="button" data-wa-test><x-whatsapp-icon class="wa-test-icon"/>Uji WhatsApp</button></div>
            <p class="wa-settings-feedback" data-wa-message role="status" aria-live="polite"></p>
        </form>
    </section>
</div>
</x-layouts::app>
