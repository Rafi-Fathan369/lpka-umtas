<x-layouts::auth title="Konfirmasi kata sandi">
    <div class="flex flex-col gap-6">
        <x-auth-header title="Konfirmasi kata sandi" description="Konfirmasi identitas Anda sebelum melanjutkan ke pengaturan yang dilindungi." />
        <x-auth-session-status :status="session('status')" />
        <x-passkey-verify options-route="passkey.confirm-options" submit-route="passkey.confirm" label="Konfirmasi dengan passkey" loading-label="Memverifikasi..." separator="Atau konfirmasi dengan kata sandi" />
        <form method="POST" action="{{ route('password.confirm.store') }}" class="auth-form">
            @csrf
            <x-account-input id="confirm-password" name="password" label="Kata sandi" type="password" required label:badge="Wajib" autocomplete="current-password" viewable />
            <flux:button variant="primary" type="submit" class="w-full" data-test="confirm-password-button">Konfirmasi</flux:button>
        </form>
    </div>
</x-layouts::auth>
