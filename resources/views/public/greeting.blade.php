@extends('public.layout')
@section('title', 'Sambutan Kepala LPKA')
@section('content')
@php
    $blocks = preg_split('/\R\s*\R/u', trim($greeting->greeting_content)) ?: [];
    if (($blocks[0] ?? null) === 'SAMBUTAN KEPALA LPKA') {
        array_shift($blocks);
    }
    $institution = ($blocks[0] ?? null) === 'Universitas Muhammadiyah Tasikmalaya' ? array_shift($blocks) : null;
    $motto = str_starts_with($blocks[0] ?? '', 'LPKA: ') ? array_shift($blocks) : null;
    $credo = preg_match('/^["“].+["”]$/u', $blocks[0] ?? '') ? array_shift($blocks) : null;
    $signature = str_starts_with($blocks[array_key_last($blocks)] ?? '', 'Kepala Lembaga Pengembangan Kemahasiswaan dan Alumni') ? array_pop($blocks) : null;
    $photoAvailable = app(\App\Services\PublicWebsite\PublicMedia::class)->path($greeting->greeting_photo) !== null;
@endphp
<div class="public-container public-page-shell greeting-editorial">
    <x-public-page-heading title="Sambutan Kepala LPKA" eyebrow="LPKA UMTAS" />

    @if($institution || $motto || $credo || $photoAvailable)
    <header class="greeting-feature {{ $photoAvailable ? 'greeting-feature--with-photo' : '' }}">
        <div class="greeting-feature-copy">
            <p class="greeting-feature-institution">{{ $institution ?: 'Universitas Muhammadiyah Tasikmalaya' }}</p>
            @if($motto)<p class="greeting-feature-motto">{{ $motto }}</p>@endif
            @if($credo)<p class="greeting-feature-credo">{{ $credo }}</p>@endif
        </div>
        @if($photoAvailable)
            <figure class="greeting-feature-portrait">
                <img src="{{ route('public.image', ['greeting', 'institution']) }}" alt="{{ $greeting->greeting_photo_alt ?: $greeting->greeting_name }}" width="300" height="375">
            </figure>
        @endif
    </header>
    @endif

    <article class="greeting-reading" aria-label="Isi sambutan Kepala LPKA">
        @foreach($blocks as $block)
            @php
                $lines = preg_split('/\R/u', trim($block)) ?: [];
                $isNumberedList = count($lines) > 1 && collect($lines)->every(fn ($line) => preg_match('/^\d+[.)]\s+/u', trim($line)) === 1);
            @endphp
            @if($isNumberedList)
                <ol class="greeting-services">
                    @foreach($lines as $line)
                        <li><span class="greeting-service-number" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><span>{{ preg_replace('/^\d+[.)]\s+/u', '', trim($line)) }}</span></li>
                    @endforeach
                </ol>
            @else
                <p class="{{ $loop->first ? 'greeting-salutation' : ($loop->index === 1 ? 'greeting-opening' : '') }}">{{ $block }}</p>
            @endif
        @endforeach

        <footer class="greeting-signature">
            @if($signature)<p class="greeting-signature-context">{{ $signature }}</p>@endif
            <p class="greeting-signature-name">{{ $greeting->greeting_name }}</p>
            @unless($signature)<p class="greeting-signature-role">{{ $greeting->greeting_position }}</p>@endunless
        </footer>
    </article>

    <a class="greeting-back" href="{{ route('home') }}"><x-public-division-icon name="arrow" /> Kembali ke beranda</a>
</div>
@endsection
