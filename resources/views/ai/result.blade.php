@isset($result)
<section class="mt-6 border-y border-zinc-300 py-5" aria-live="polite">
    <h2 class="text-lg font-semibold">Hasil bantuan</h2><p class="mt-3 whitespace-pre-wrap text-sm leading-relaxed">{{ $result->text }}</p>
    @if($result->suggestions)<ul class="mt-3 list-disc space-y-2 pl-5 text-sm">@foreach($result->suggestions as $suggestion)<li>{{ $suggestion }}</li>@endforeach</ul>@endif
    @if($result->sources)<h3 class="mt-4 text-sm font-medium">Sumber dan langkah berikutnya</h3><ul class="mt-2 space-y-2 text-sm">@foreach($result->sources as $source)<li><a href="{{ $source->url }}" class="underline">{{ $source->title }}</a></li>@endforeach</ul>@endif
    @if($result->notice() !== '')<p class="mt-4 text-xs text-zinc-500">{{ $result->notice() }}</p>@endif
</section>
@endisset
