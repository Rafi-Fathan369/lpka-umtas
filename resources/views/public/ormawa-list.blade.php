<div class="public-organization-grid">
    @forelse($ormawas as $ormawa)
        <article class="public-organization-row">
            <x-public-media :reference="$ormawa->logo" kind="ormawa" :identifier="$ormawa->slug" :alt="$ormawa->logo_alt ?: $ormawa->name" width="80" height="80" class="public-organization-logo" />
            <div>
                <p class="public-meta">{{ $ormawa->category->label() }}</p>
                <h{{ $headingLevel }}><a href="{{ route('public.ormawa', $ormawa->slug) }}">{{ $ormawa->name }}</a></h{{ $headingLevel }}>
                @if($ormawa->abbreviation)<p class="public-meta">{{ $ormawa->abbreviation }}</p>@endif
            </div>
        </article>
    @empty<x-public-empty>Informasi ORMAWA sedang dilengkapi oleh pengelola LPKA.</x-public-empty>@endforelse
</div>
