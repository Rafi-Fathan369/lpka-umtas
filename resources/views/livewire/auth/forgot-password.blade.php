<x-layouts::auth title="Lupa kata sandi">
    <div class="flex flex-col gap-6">
        <x-auth-header title="Lupa kata sandi" description="Masukkan email akun Anda untuk meminta tautan pengaturan ulang kata sandi." />
        <x-auth-session-status :status="session('status')" />
        <form method="POST" action="{{ route('password.email') }}" class="auth-form">
            @csrf
            <x-account-input id="recovery-email" name="email" label="Email" :value="old('email')" type="email" required label:badge="Wajib" autofocus autocomplete="email" placeholder="nama@contoh.ac.id" />
            <flux:button variant="primary" type="submit" class="w-full" data-test="email-password-reset-link-button">Kirim tautan pemulihan</flux:button>
        </form>
        <p class="auth-meta">Periksa kotak masuk dan folder spam setelah mengirim permintaan.</p>
    </div>
</x-layouts::auth>
