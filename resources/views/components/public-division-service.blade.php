@props(['service', 'linkedLpjIds' => []])
@php
    $presentation = app(\App\Services\PublicWebsite\PublicServicePresentation::class)->describe($service, $linkedLpjIds);
    $ready = $presentation['ready'];
@endphp
<article class="division-service-card">
    <x-service-media :service="$service" />
    <div class="division-service-meta"><x-public-division-icon name="document" /><span>{{ $presentation['audience'] }}</span></div>
    <a href="{{ route('public.service', $service->slug) }}"><h3>{{ $service->name }}</h3></a>
    <p>{{ \Illuminate\Support\Str::limit($service->publicDescription() ?: 'Lihat informasi layanan dan persyaratan sebelum mengajukan.', 200) }}</p>
    <div class="division-service-action">
        @if($presentation['href'] && ($presentation['external'] || $presentation['linked_lpj'] || $service->form_profile === \App\Enums\ServiceFormProfile::CORRESPONDENCE))
            <a class="public-text-link" href="{{ $presentation['href'] }}" @if($presentation['external'])target="_blank" rel="noopener noreferrer"@endif>{{ $presentation['label'] }} <x-public-division-icon name="arrow" /></a>
        @else
            <a class="public-text-link" href="{{ route('public.service', $service->slug) }}">{{ $ready ? 'Persyaratan & pengajuan' : 'Informasi layanan' }} <x-public-division-icon name="arrow" /></a>
        @endif
    </div>
</article>
