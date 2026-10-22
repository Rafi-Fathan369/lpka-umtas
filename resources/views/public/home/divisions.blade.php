@if($publicDivisions->isNotEmpty())
<section class="public-container home-divisions" aria-labelledby="home-divisions-heading">
    <div class="home-section-heading"><div><p class="home-eyebrow">Bagian LPKA</p><h2 id="home-divisions-heading">Terhubung dengan bagian yang tepat.</h2></div></div>
    <div class="home-division-grid">@foreach($publicDivisions as $division)<a href="{{ route('public.division', $division->slug) }}"><span class="home-division-code">{{ $division->code }}</span><h3>{{ $division->name }}</h3><span class="home-division-link">Kenali bagian <x-public-division-icon name="arrow" /></span></a>@endforeach</div>
</section>
@endif
