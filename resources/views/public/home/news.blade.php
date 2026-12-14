<section class="home-news" aria-labelledby="news-heading">
    <div class="home-section-heading"><div><p class="home-eyebrow">Kabar kampus</p><h2 id="news-heading">Berita terbaru</h2></div><a href="{{ route('public.news') }}" class="home-more-link">Lihat semua berita <span aria-hidden="true">→</span></a></div>
    <div class="home-news-grid">
        @forelse($posts as $post)
            <article class="home-news-item">
                <a href="{{ route('public.article', $post->slug) }}" tabindex="-1" aria-hidden="true">
                    <x-public-media :reference="$post->thumbnail" kind="post" :identifier="$post->slug" :alt="$post->thumbnail_alt ?: $post->title" width="600" height="400" class="home-news-photo" />
                </a>
                <div class="home-news-copy">
                    <time datetime="{{ $post->published_at->toIso8601String() }}">{{ $post->published_at->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y') }}</time>
                    <h3><a href="{{ route('public.article', $post->slug) }}">{{ $post->title }}</a></h3>
                    <p class="home-news-excerpt">{{ \Illuminate\Support\Str::limit(preg_replace('/\s+/u', ' ', $post->excerpt ?: strip_tags($post->content)), 120) }}</p>
                    <p class="home-news-category">{{ $post->category->name }}</p>
                </div>
            </article>
        @empty
            <p class="home-empty">Belum ada berita yang dipublikasikan.</p>
        @endforelse
    </div>
</section>
