@props(['footer' => false])
<a href="{{ route('home') }}" aria-label="LPKA UMTAS — Beranda" {{ $attributes->class(['public-brand', 'public-brand-footer' => $footer]) }}>
    @if(is_file(public_path('images/branding/lpka-logo.png')))
        <img src="{{ asset('images/branding/lpka-logo.png') }}" alt="Logo resmi LPKA" width="1881" height="1881" class="public-brand-logo" @if($footer) loading="lazy" @endif>
    @else
        <span class="public-brand-wordmark">LPKA</span>
    @endif
    <span class="public-brand-identity">
        <span>Lembaga Pengembangan<br>Kemahasiswaan dan Alumni</span>
        <span class="public-brand-university">Universitas Muhammadiyah Tasikmalaya</span>
    </span>
</a>
