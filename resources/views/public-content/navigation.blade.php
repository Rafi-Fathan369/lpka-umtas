<nav aria-label="Pengelolaan konten publik" class="flex flex-wrap gap-x-5 gap-y-3 border-b border-zinc-200 pb-4 text-sm dark:border-zinc-700">
    @foreach($registry::SECTIONS as $entry)
        @can('managePublicContent', [\App\Models\User::class, $entry])
            <a href="{{ route('public-content.index', $entry) }}" @if($section === $entry) aria-current="page" @endif class="{{ $section === $entry ? 'font-semibold underline underline-offset-4' : '' }}">{{ $registry->label($entry) }}</a>
        @endcan
    @endforeach
</nav>
