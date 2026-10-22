@props(['reference', 'kind', 'identifier', 'alt', 'variant' => 'logo'])
@php($available = app(\App\Services\PublicWebsite\PublicMedia::class)->path($reference) !== null)
<div {{ $attributes->class(['division-media', 'division-media-'.$variant]) }}>
    @if($available)
        <img src="{{ route('public.image', [$kind, $identifier], false) }}" alt="{{ $alt }}" width="{{ $variant === 'hero' ? 960 : 320 }}" height="{{ $variant === 'hero' ? 720 : ($variant === 'person' ? 400 : 320) }}" loading="{{ $variant === 'hero' ? 'eager' : 'lazy' }}" @if($variant === 'hero') fetchpriority="high" @endif decoding="async">
    @else
        <div class="division-media-fallback" aria-hidden="true">
            @if($variant === 'hero'){{ $slot }}@else<x-public-division-icon :name="$variant === 'person' ? 'person' : 'organization'" />@endif
        </div>
    @endif
</div>
