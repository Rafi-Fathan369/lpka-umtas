<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @if(! request()->routeIs('profile.edit', 'security.edit')) class="dark" @endif>
    <head>@include('partials.head')</head>
    <body class="dashboard-app min-h-screen {{ auth()->user()->hasRole('super_admin') && !auth()->user()->hasAnyRole(['mahasiswa', 'kepala_bagian']) ? 'premium-admin-app' : '' }}">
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
                    $unreadCount = auth()->user()->activeNotifications()->whereNull('read_at')->count();
                @endphp
                <div class="dashboard-context">
                    <strong>{{ $navigationRoleLabel }}</strong>
                    @if($navigationRole === 'kepala_bagian')<p>{{ auth()->user()->division?->name }}</p>@else<p>Ruang kerja LPKA UMTAS</p>@endif
                </div>
                @if(!in_array($navigationRole, ['super_admin', 'mahasiswa'], true))<div class="px-3"><x-website-return-link /></div>@endif
                @include('layouts.app.navigation')
                <flux:spacer />
                @if($navigationRole === 'mahasiswa')<div class="student-sidebar-return px-3"><x-website-return-link /></div>@endif
                @if($navigationRole === 'super_admin')
                    <div class="admin-sidebar-footer"><button type="button" class="premium-sidebar-toggle hidden lg:flex" data-premium-collapse aria-expanded="true" aria-label="Ciutkan sidebar"><x-sidebar-icon name="chevron"/><span>Ciutkan sidebar</span></button><a href="{{ route('home') }}" class="admin-nav-link" data-website-return><x-sidebar-icon name="external"/><span>Kembali ke Website</span></a></div>
                @endif
                <div class="hidden lg:block"><x-desktop-user-menu :name="auth()->user()->name" /></div>
            </flux:sidebar>
            <div class="dashboard-workspace">
                <flux:header class="dashboard-topbar">
                    <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" aria-label="Buka navigasi dashboard" aria-controls="dashboard-sidebar" aria-expanded="false" />
                    <div class="dashboard-header-title"><a class="dashboard-header-identity" href="{{ route('dashboard') }}" wire:navigate>LPKA UMTAS</a><strong>{{ $title ?? 'Dashboard' }}</strong><span>LPKA UMTAS · {{ $navigationRoleLabel }}</span></div>
                    <flux:spacer />
                    <a href="{{ route('notifications.index') }}" class="dashboard-notification-bell" aria-label="Notifikasi{{ $unreadCount ? ', '.$unreadCount.' belum dibaca' : '' }}" wire:navigate><x-sidebar-icon name="bell"/>@if($unreadCount)<span class="dashboard-notification-count" aria-hidden="true">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>@endif</a>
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
                    @if($navigationRole !== 'super_admin')<div class="dashboard-mobile-return lg:hidden"><x-website-return-link /></div>@endif
                    <x-management-loading />
                </flux:header>
                {{ $slot }}
            </div>
        </div>
        <x-dashboard-confirmation />
        @persist('toast')<flux:toast.group><flux:toast /></flux:toast.group>@endpersist
        @fluxScripts
    </body>
</html>
