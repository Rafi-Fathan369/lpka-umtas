<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>@include('partials.head')</head>
    <body class="dashboard-app min-h-screen">
        <a class="dashboard-skip-link" href="#dashboard-content">Lewati ke konten</a>
        <div class="dashboard-shell">
            <flux:sidebar id="dashboard-sidebar" collapsible="mobile" role="complementary" aria-label="Navigasi dashboard">
                <flux:sidebar.header>
                    <x-dashboard-brand />
                    <flux:sidebar.collapse class="lg:hidden" aria-label="Tutup navigasi" />
                </flux:sidebar.header>
                @php
                    $navigationRole = auth()->user()->hasRole('mahasiswa') ? 'mahasiswa' : (auth()->user()->hasRole('kepala_bagian') ? 'kepala_bagian' : (auth()->user()->hasRole('super_admin') ? 'super_admin' : (auth()->user()->hasRole('kepala_lpka') ? 'kepala_lpka' : null)));
                    $navigationRoleLabel = ['mahasiswa' => 'Mahasiswa', 'super_admin' => 'Super Admin', 'kepala_bagian' => 'Kepala Bagian', 'kepala_lpka' => 'Kepala LPKA'][$navigationRole] ?? 'Akun terautentikasi';
                    $unreadCount = auth()->user()->unreadNotifications()->count();
                @endphp
                <div class="dashboard-context">
                    <strong>{{ $navigationRoleLabel }}</strong>
                    @if($navigationRole === 'kepala_bagian')<p>{{ auth()->user()->division?->name }}</p>@else<p>Ruang kerja LPKA UMTAS</p>@endif
                </div>
                <div class="px-3"><x-website-return-link /></div>
                @include('layouts.app.navigation')
                <flux:spacer />
                <div class="hidden lg:block"><x-desktop-user-menu :name="auth()->user()->name" /></div>
            </flux:sidebar>
            <div class="dashboard-workspace">
                <flux:header class="dashboard-topbar">
                    <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" aria-label="Buka navigasi dashboard" aria-controls="dashboard-sidebar" aria-expanded="false" />
                    <div class="dashboard-header-title"><a class="dashboard-header-identity" href="{{ route('dashboard') }}" wire:navigate>LPKA UMTAS</a><strong>{{ $title ?? 'Dashboard' }}</strong><span>LPKA UMTAS · {{ $navigationRoleLabel }}</span></div>
                    <flux:spacer />
                    <div class="hidden lg:block"><a href="{{ route('notifications.index') }}" class="flex min-h-11 items-center gap-2 text-sm" wire:navigate><flux:icon.bell class="size-4" /><span>Notifikasi @if($unreadCount)<span aria-label="{{ $unreadCount }} belum dibaca">({{ $unreadCount }})</span>@endif</span></a></div>
                    <div class="dashboard-mobile-account lg:hidden">
                        <flux:dropdown position="bottom" align="end">
                            <flux:profile :initials="auth()->user()->initials()" :chevron="false" aria-label="Menu akun" />
                            <flux:menu>
                                <div class="px-2 py-2 text-sm"><flux:heading class="break-words">{{ auth()->user()->name }}</flux:heading><flux:text class="break-all">{{ auth()->user()->email }}</flux:text></div>
                                <flux:menu.separator />
                                <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>Pengaturan akun</flux:menu.item>
                                <form method="POST" action="{{ route('logout') }}" class="w-full">@csrf<flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full cursor-pointer" data-test="logout-button">Keluar</flux:menu.item></form>
                            </flux:menu>
                        </flux:dropdown>
                    </div>
                    <div class="dashboard-mobile-return lg:hidden"><x-website-return-link /></div>
                </flux:header>
                {{ $slot }}
            </div>
        </div>
        <x-dashboard-confirmation />
        @persist('toast')<flux:toast.group><flux:toast /></flux:toast.group>@endpersist
        @fluxScripts
    </body>
</html>
