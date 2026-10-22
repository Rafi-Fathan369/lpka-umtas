<x-layouts::auth title="Tautkan akun Google">
    <div class="flex flex-col gap-6">
        <x-auth-header title="Tautkan akun Google" description="Konfirmasi penautan setelah membuktikan kepemilikan akun lokal dan Google." />
        <p class="auth-meta">Google <strong>{{ $googleEmail }}</strong> akan ditautkan ke akun LPKA <strong>{{ auth()->user()->email }}</strong>. Role, kata sandi, dan konfigurasi akun Anda tetap dipertahankan.</p>
        <form method="POST" action="{{ route('google.link.store') }}" class="auth-form">
            @csrf
            <flux:button type="submit" variant="primary" class="w-full">Setujui penautan Google</flux:button>
        </form>
        <form method="POST" action="{{ route('google.link.cancel') }}">
            @csrf
            <flux:button type="submit" variant="outline" class="w-full">Batalkan</flux:button>
        </form>
    </div>
</x-layouts::auth>
