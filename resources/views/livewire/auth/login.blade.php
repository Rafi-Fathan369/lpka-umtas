<x-layouts::auth title="Masuk ke LPKA">
    <div class="flex flex-col gap-6">
        <x-auth-header title="Masuk ke LPKA" description="Masukkan email dan kata sandi untuk mengakses akun Anda." />
        <x-auth-session-status :status="session('status')" />
        <x-passkey-verify label="Masuk dengan passkey" loading-label="Memverifikasi..." separator="Atau gunakan email dan kata sandi" />
        <form method="POST" action="{{ route('login.store') }}" class="auth-form">
            @csrf
            <x-account-input id="login-email" name="email" label="Email" :value="old('email')" type="email" required label:badge="Wajib" autofocus autocomplete="email" placeholder="nama@contoh.ac.id" />
            <x-account-input id="login-password" name="password" label="Kata sandi" type="password" required label:badge="Wajib" autocomplete="current-password" viewable />
            @if (\Laravel\Fortify\Features::enabled(\Laravel\Fortify\Features::resetPasswords()) && Route::has('password.request'))
                <flux:link :href="route('password.request')" wire:navigate>Lupa kata sandi?</flux:link>
            @endif
            <flux:checkbox name="remember" label="Ingat saya" :checked="old('remember')" />
            <flux:button variant="primary" type="submit" class="w-full" data-test="login-button">Masuk</flux:button>
        </form>
        @if(\Laravel\Fortify\Features::enabled(\Laravel\Fortify\Features::registration()) && Route::has('register'))
            <p class="auth-meta">Belum memiliki akun? <flux:link :href="route('register')" wire:navigate>Daftar akun</flux:link></p>
        @endif
    </div>
</x-layouts::auth>
