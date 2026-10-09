<div class="grid gap-x-10 md:grid-cols-2 lg:grid-cols-3">
    @forelse($ormawas as $ormawa)
        <article class="flex items-start gap-4 border-t border-zinc-200 py-6">
            <x-public-media :reference="$ormawa->logo" kind="ormawa" :identifier="$ormawa->slug" :alt="$ormawa->logo_alt ?: $ormawa->name" width="80" height="80" loading="lazy" class="size-20 shrink-0 object-contain" />
            <div class="min-w-0">
                <p class="text-xs text-zinc-600">{{ $ormawa->category->label() }}</p>
                <h{{ $headingLevel }} class="mt-2 text-lg font-medium"><a href="{{ route('public.ormawa', $ormawa->slug) }}" class="break-words hover:underline">{{ $ormawa->name }}</a></h{{ $headingLevel }}>
                @if($ormawa->abbreviation)<p class="mt-2 text-sm text-zinc-600">{{ $ormawa->abbreviation }}</p>@endif
            </div>
        </article>
    @empty
        <p class="py-5 text-sm text-zinc-600">Informasi ORMAWA sedang dilengkapi oleh pengelola LPKA.</p>
    @endforelse
</div>
