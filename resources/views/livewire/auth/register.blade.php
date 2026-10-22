<x-layouts::auth title="Daftar akun LPKA">
    <div class="flex flex-col gap-6">
        <x-auth-header title="Daftar akun LPKA" description="Isi nama, email, dan kata sandi. Kolom bertanda Wajib harus diisi." />
        <x-auth-session-status :status="session('status')" />
        <x-google-sign-in />
        <form method="POST" action="{{ route('register.store') }}" class="auth-form">
            @csrf
            <x-account-input id="register-name" name="name" label="Nama lengkap" :value="old('name')" type="text" required label:badge="Wajib" autofocus autocomplete="name" />
            <x-account-input id="register-email" name="email" label="Email" :value="old('email')" type="email" required label:badge="Wajib" autocomplete="email" placeholder="nama@contoh.ac.id" />
            <x-account-input id="register-password" name="password" label="Kata sandi" type="password" required label:badge="Wajib" autocomplete="new-password" passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}" description="Gunakan kata sandi yang unik dan ikuti persyaratan yang ditampilkan saat validasi." viewable />
            <x-account-input id="register-password-confirmation" name="password_confirmation" label="Ulangi kata sandi" type="password" required label:badge="Wajib" autocomplete="new-password" passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}" viewable />
            <flux:button type="submit" variant="primary" class="w-full" data-test="register-user-button">Daftar akun</flux:button>
        </form>
        <p class="auth-meta">Sudah memiliki akun? <flux:link :href="route('login')" wire:navigate>Masuk</flux:link></p>
    </div>
</x-layouts::auth>
