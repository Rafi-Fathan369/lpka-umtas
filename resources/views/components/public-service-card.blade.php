@props(['service', 'linkedLpjIds' => []])
@php
    $presentation = app(\App\Services\PublicWebsite\PublicServicePresentation::class)->describe($service, $linkedLpjIds);
    $documents = $service->usesAchievementRegister() ? 1 : $service->requirements->where('is_required', true)->count();
@endphp
<article class="service-portal-card" data-service-reveal>
    <a href="{{ route('public.service', $service->slug) }}" class="service-card-photo-link" aria-label="Lihat detail {{ $service->name }}" tabindex="-1" aria-hidden="true"><x-service-media :service="$service" /></a>
    <div class="service-card-body">
        <div class="service-card-top"><span class="service-division-tag">{{ $service->division?->code ?? 'LPKA' }}</span><p class="service-availability {{ $presentation['ready'] ? 'is-ready' : '' }}"><span aria-hidden="true"></span>{{ $presentation['linked_lpj'] ? 'Tindak lanjut proposal' : ($presentation['ready'] ? 'Tersedia' : 'Belum menerima pengajuan') }}</p></div>
        <h3><a href="{{ route('public.service', $service->slug) }}">{{ $service->name }}</a></h3>
        <p class="service-card-description">{{ \Illuminate\Support\Str::limit($service->publicDescription() ?: 'Informasi layanan sedang dilengkapi oleh LPKA.', 150) }}</p>
        <ul class="service-card-meta"><li><x-sidebar-icon name="files"/>{{ $documents }} dokumen wajib</li><li><x-sidebar-icon name="users"/>{{ $presentation['linked_lpj'] ? 'Melalui proposal asal' : $presentation['audience'] }}</li></ul>
        <div class="service-card-bottom">
            @if($presentation['href'] && ($service->usesAchievementRegister() || $presentation['linked_lpj'] || $presentation['external'] || $service->form_profile === \App\Enums\ServiceFormProfile::CORRESPONDENCE))
                <a class="service-card-action" href="{{ $presentation['href'] }}" @if($presentation['external'])target="_blank" rel="noopener noreferrer"@endif>{{ $presentation['label'] }}<x-sidebar-icon :name="$presentation['external'] ? 'external' : 'chevron'"/>@if($presentation['external'])<span class="sr-only"> (buka di tab baru)</span>@endif</a>
            @else
                <a class="service-card-action" href="{{ route('public.service', $service->slug) }}">Lihat Detail <span aria-hidden="true">&rarr;</span></a>
            @endif
        </div>
    </div>
</article>
