@props(['href', 'title', 'description' => null, 'meta' => null, 'external' => false, 'headingLevel' => 2, 'actionLabel' => null])
<a href="{{ $href }}" {{ $attributes->class(['public-list-row']) }} @if($external) target="_blank" rel="noopener noreferrer external" @endif>
    <div class="public-list-copy">
        @if(filled($meta))<span class="public-meta">{{ $meta }}</span>@endif
        @if($headingLevel === 3)<h3 class="public-list-title">{{ $title }}</h3>@else<h2 class="public-list-title">{{ $title }}</h2>@endif
        @if(filled($description))<span class="public-list-description">{{ $description }}</span>@endif
        @if(filled($actionLabel))<span class="public-list-action">{{ $actionLabel }}</span>@endif
        @if($external)<span class="sr-only"> (buka di tab baru)</span>@endif
    </div>
    <span aria-hidden="true" class="public-list-arrow">{{ $external ? '↗' : '→' }}</span>
</a>
