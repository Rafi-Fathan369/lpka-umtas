<div class="public-news-grid">
    @forelse($posts as $post)
        <article class="public-news-story">
            <a href="{{ route('public.article', $post->slug) }}" tabindex="-1" aria-hidden="true">
                <x-public-media :reference="$post->thumbnail" kind="post" :identifier="$post->slug" :alt="$post->thumbnail_alt ?: $post->title" width="600" height="400" class="public-news-thumbnail" />
            </a>
            <p class="public-meta">{{ $post->category->name }} · <time datetime="{{ $post->published_at->toIso8601String() }}">{{ $post->published_at->format('d/m/Y') }}</time></p>
            <h3><a href="{{ route('public.article', $post->slug) }}">{{ $post->title }}</a></h3>
            @if($post->excerpt)<p class="public-list-description">{{ $post->excerpt }}</p>@endif
        </article>
    @empty<x-public-empty>Belum ada berita yang dipublikasikan.</x-public-empty>@endforelse
</div>
