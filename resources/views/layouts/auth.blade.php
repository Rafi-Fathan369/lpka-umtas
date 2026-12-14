<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>@include('partials.head')</head>
    <body class="auth-site antialiased">
        <a class="auth-skip-link" href="#account-content">Lewati ke formulir</a>
        <div class="auth-page">
            <div class="auth-shell">
                <aside class="auth-identity" aria-label="Identitas LPKA UMTAS">
                    <x-auth-brand />
                    <p class="auth-identity-note">Layanan kemahasiswaan dan ruang kerja LPKA UMTAS. Gunakan fitur sesuai akses akun Anda.</p>
                </aside>
                <div class="auth-panel">
                    <nav class="auth-navigation" aria-label="Navigasi akun">
                        <x-website-return-link />
                        @auth
                            @if(auth()->user()->hasVerifiedEmail())
                                @can('viewDashboard', \App\Models\User::class)
                                    <a href="{{ route('dashboard') }}">Dashboard</a>
                                @endcan
                            @endif
                            <a href="{{ route('profile.edit') }}">Pengaturan akun</a>
                        @else
                            @if(!request()->routeIs('login') && Route::has('login'))
                                <a href="{{ route('login') }}" wire:navigate>Kembali ke Masuk</a>
                            @endif
                        @endauth
                    </nav>
                    <main id="account-content" class="auth-content" tabindex="-1">{{ $slot }}</main>
                    <footer class="auth-footer">Akses akun LPKA UMTAS</footer>
                </div>
            </div>
        </div>
        @persist('toast')<flux:toast.group><flux:toast /></flux:toast.group>@endpersist
        @fluxScripts
    </body>
</html>
