<x-layouts::auth title="Atur ulang kata sandi">
    <div class="flex flex-col gap-6">
        <x-auth-header title="Atur ulang kata sandi" description="Masukkan kata sandi baru dan ulangi untuk memastikan penulisannya." />
        <x-auth-session-status :status="session('status')" />
        <form method="POST" action="{{ route('password.update') }}" class="auth-form">
            @csrf
            <input type="hidden" name="token" value="{{ request()->route('token') }}">
            <x-account-input id="reset-email" name="email" value="{{ request('email') }}" label="Email" type="email" required label:badge="Wajib" autocomplete="email" />
            <x-account-input id="reset-password" name="password" label="Kata sandi baru" type="password" required label:badge="Wajib" autocomplete="new-password" passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}" description="Gunakan kata sandi yang unik dan ikuti persyaratan yang ditampilkan saat validasi." viewable />
            <x-account-input id="reset-password-confirmation" name="password_confirmation" label="Ulangi kata sandi baru" type="password" required label:badge="Wajib" autocomplete="new-password" passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}" viewable />
            <flux:button type="submit" variant="primary" class="w-full" data-test="reset-password-button">Simpan kata sandi baru</flux:button>
        </form>
    </div>
</x-layouts::auth>
