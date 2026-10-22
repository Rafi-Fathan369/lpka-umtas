@props(['ormawa'])
<article class="division-organization-card">
    <x-public-division-media :reference="$ormawa->logo" kind="ormawa" :identifier="$ormawa->slug" :alt="$ormawa->logo_alt ?: 'Logo '.$ormawa->name" />
    <div class="division-organization-copy">
        <p class="public-meta">{{ $ormawa->category->label() }}</p>
        <h3><a href="{{ route('public.ormawa', $ormawa->slug) }}">{{ $ormawa->name }}</a></h3>
        @if($ormawa->description)<p>{{ \Illuminate\Support\Str::limit($ormawa->description, 160) }}</p>@elseif($ormawa->abbreviation)<p>{{ $ormawa->abbreviation }}</p>@endif
        <a class="public-text-link" href="{{ route('public.ormawa', $ormawa->slug) }}">Profil organisasi <span class="sr-only">{{ $ormawa->name }}</span><x-public-division-icon name="arrow" /></a>
    </div>
</article>
