@php($selectedMethod = old('submission_method', isset($service) ? $service->submission_method->value : 'INTERNAL'))
<fieldset class="service-method-settings"><legend>Metode Pengajuan</legend>
    <div class="service-method-options">
        @foreach(['INTERNAL' => ['Internal - Melalui Website', 'Formulir dan proses pemeriksaan di website LPKA.'], 'EXTERNAL_LINK' => ['Eksternal - Melalui Tautan', 'Formulir di luar website, tanpa workflow internal.']] as $value => [$label, $description])
            <label><input type="radio" name="submission_method" value="{{ $value }}" @checked($selectedMethod === $value) data-service-method required><span><strong>{{ $label }}</strong><small>{{ $description }}</small></span></label>
        @endforeach
    </div>
    <div class="space-y-4 mt-4" data-service-external-fields @if($selectedMethod !== 'EXTERNAL_LINK') hidden @endif>
        <flux:input name="external_url" type="url" label="URL Formulir Eksternal" :value="old('external_url', $service->external_url ?? '')" maxlength="2048" description="Tautan resmi HTTPS. Wajib sebelum layanan eksternal diaktifkan." />
        <flux:input name="external_cta_label" label="Teks tombol (opsional)" :value="old('external_cta_label', $service->external_cta_label ?? '')" maxlength="100" />
    </div>
</fieldset>
