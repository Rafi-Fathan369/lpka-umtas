@props(['href', 'icon', 'description'])
<a href="{{ $href }}" class="dashboard-shortcut" wire:navigate>
    <flux:icon :icon="$icon" variant="outline" aria-hidden="true" />
    <span><strong>{{ $slot }}</strong><span>{{ $description }}</span></span>
    <flux:icon.chevron-right class="dashboard-shortcut-arrow" aria-hidden="true" />
</a>
