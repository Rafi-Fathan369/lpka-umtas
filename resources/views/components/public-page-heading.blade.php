@props(['title', 'eyebrow' => null, 'description' => null, 'backUrl' => null, 'backLabel' => null])
<header {{ $attributes->class(['public-page-heading']) }}>
    <nav aria-label="Jejak navigasi" class="public-breadcrumb">
        <ol><li><a href="{{ route('home') }}">Beranda</a></li>
            @if($backUrl && $backLabel)<li><a href="{{ $backUrl }}">{{ $backLabel }}</a></li>@endif
            <li><span aria-current="page">{{ $title }}</span></li>
        </ol>
    </nav>
    @if(filled($eyebrow))<p class="public-eyebrow">{{ $eyebrow }}</p>@endif
    <h1 id="page-heading">{{ $title }}</h1>
    @if(filled($description))<p class="public-page-description">{{ $description }}</p>@endif
</header>
