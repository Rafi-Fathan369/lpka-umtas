@props(['reference', 'kind', 'identifier', 'alt', 'width' => 600, 'height' => 400])
@if(app(\App\Services\PublicWebsite\PublicMedia::class)->path($reference) !== null)
    <img src="{{ route('public.image', [$kind, $identifier], false) }}" alt="{{ $alt }}" width="{{ $width }}" height="{{ $height }}" loading="lazy" {{ $attributes }}>
@else
    <p {{ $attributes->class(['flex items-center justify-center border border-zinc-200 bg-zinc-50 p-4 text-xs text-zinc-500']) }}>Gambar belum tersedia</p>
@endif
