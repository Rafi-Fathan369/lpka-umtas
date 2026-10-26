<div class="account-settings">
    <nav class="account-settings-navigation" aria-label="Pengaturan akun">
        <flux:navlist>
            <flux:navlist.item :href="route('profile.edit')" :current="request()->routeIs('profile.edit')" icon="user" wire:navigate>Profil</flux:navlist.item>
            <flux:navlist.item :href="route('security.edit')" :current="request()->routeIs('security.edit')" icon="shield-check" wire:navigate>Keamanan</flux:navlist.item>
            @if(auth()->user() && app(\App\Services\Submissions\SigningAssets::class)->canManage(auth()->user()))
                <flux:navlist.item :href="route('signing-settings.index')" :current="request()->routeIs('signing-settings.*')" icon="pencil-square" wire:navigate>Tanda tangan & stempel</flux:navlist.item>
            @endif
        </flux:navlist>
    </nav>
    <div class="account-settings-content">
        <header>
            <flux:heading level="2" size="lg">{{ $heading ?? '' }}</flux:heading>
            <flux:subheading>{{ $subheading ?? '' }}</flux:subheading>
        </header>
        <div class="account-settings-fields">{{ $slot }}</div>
    </div>
</div>
