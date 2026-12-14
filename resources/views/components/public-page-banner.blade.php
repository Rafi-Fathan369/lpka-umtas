@props(['site' => null, 'title', 'eyebrow' => null, 'description' => null, 'backUrl' => null, 'backLabel' => null])
@php($banner = app(\App\Services\PublicWebsite\PublicSiteQuery::class)->pageBanner($site))
<section {{ $attributes->class(['profile-hero', 'public-page-banner', 'has-photo' => $banner !== null]) }} aria-labelledby="page-heading">
    @if($banner)
        <img class="profile-hero-photo" src="{{ $banner['url'] }}" alt="{{ $banner['alt'] }}" width="1600" height="900" fetchpriority="high" decoding="async" style="object-position:{{ $banner['x'] }}% {{ $banner['y'] }}%">
    @endif
    <div class="public-container profile-hero-inner">
        <nav aria-label="Jejak navigasi" class="public-breadcrumb">
            <ol>
                <li><a href="{{ route('home') }}">Beranda</a></li>
                @if($backUrl && $backLabel)<li><a href="{{ $backUrl }}">{{ $backLabel }}</a></li>@endif
                <li><span aria-current="page">{{ $title }}</span></li>
            </ol>
        </nav>
        <div class="profile-hero-grid">
            <div>
                @if(filled($eyebrow))<p class="public-eyebrow">{{ $eyebrow }}</p>@endif
                <h1 id="page-heading">{{ $title }}</h1>
                @if(filled($description))<p class="profile-hero-caption">{{ $description }}</p>@endif
            </div>
        </div>
    </div>
</section>
