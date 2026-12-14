<x-layouts::auth title="Verifikasi email">
    <div class="flex flex-col gap-6">
        <x-auth-header title="Verifikasi email" description="Buka tautan verifikasi yang dikirim ke email Anda untuk melanjutkan." />
        @if (session('status') == 'verification-link-sent')
            <x-auth-session-status status="Tautan verifikasi baru telah dikirim. Periksa kotak masuk dan folder spam." />
        @endif
        <div class="auth-form">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <flux:button type="submit" variant="primary" class="w-full">Kirim ulang email verifikasi</flux:button>
            </form>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <flux:button variant="outline" type="submit" class="w-full" data-test="logout-button">Keluar dari akun</flux:button>
            </form>
        </div>
    </div>
</x-layouts::auth>
