@props(['service', 'full' => false])
<article class="student-service-card" @if($full) id="layanan-{{ $service->id }}" @endif>
    <a class="student-service-card-link" href="{{ route('student-services.show', $service->slug) }}" aria-label="Lihat detail {{ $service->name }}" wire:navigate>
        <x-service-media :service="$service" />
        <div class="student-service-card-body">
            <p class="student-service-division">{{ $service->division?->name ?? 'LPKA UMTAS' }}</p>
            <span class="student-service-method">{{ $service->submission_method->value === 'INTERNAL' ? 'Internal · Website' : 'Eksternal · Tautan' }}</span>
            <h3>{{ $service->name }}</h3>
            <p class="student-service-description">{{ \Illuminate\Support\Str::limit($service->publicDescription() ?: 'Informasi layanan sedang dilengkapi oleh LPKA.', 120) }}</p>
            <span class="student-service-detail-link">Lihat Detail <x-sidebar-icon name="chevron" /></span>
        </div>
    </a>
</article>
