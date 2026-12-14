@props(['id', 'label', 'description' => null])

@php($fieldName = $attributes->get('name') ?? $attributes->whereStartsWith('wire:model')->first())
<div class="account-field">
    <label for="{{ $id }}" class="account-label" data-flux-label>
        {{ $label }}
        @if($attributes->has('required'))<span class="account-required" aria-hidden="true">Wajib</span>@endif
    </label>
    <flux:input
        {{ $attributes->except(['name', 'label:badge'])->class('account-input') }}
        :name="$fieldName"
        id="{{ $id }}"
        aria-describedby="{{ $id }}-error{{ $description ? ' '.$id.'-description' : '' }}"
    />
    @if($description)<p id="{{ $id }}-description" class="account-description">{{ $description }}</p>@endif
    <flux:error :name="$fieldName" id="{{ $id }}-error" />
</div>
