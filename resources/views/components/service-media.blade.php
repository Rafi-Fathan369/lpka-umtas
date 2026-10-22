@props(['service', 'hero' => false])
@php
    $photo = app(\App\Services\PublicWebsite\PublicMedia::class)->path($service->photo_path);
    $x = max(0, min(100, (int) ($service->photo_x ?? 50)));
    $y = max(0, min(100, (int) ($service->photo_y ?? 50)));
    $shade = max(0, min(70, (int) ($service->photo_shade ?? 35))) / 100;
@endphp
<div {{ $attributes->class(['service-record-media', 'is-hero' => $hero]) }} style="--service-photo-x: {{ $x }}%; --service-photo-y: {{ $y }}%; --service-photo-shade: {{ $shade }}">
    @if($photo)
        <img src="{{ route('public.image', ['service', $service->slug]) }}" alt="{{ $service->photo_alt ?: $service->name }}" width="960" height="540" @if($hero) fetchpriority="high" @else loading="lazy" @endif decoding="async" />
        <span class="service-record-shade" aria-hidden="true"></span>
    @else
        <x-service-visual-art />
    @endif
</div>
