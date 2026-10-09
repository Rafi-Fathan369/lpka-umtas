<div class="public-utility">
    <div class="public-container public-utility-inner">
        <p>Universitas Muhammadiyah Tasikmalaya</p>
        <nav aria-label="Tautan universitas"><a href="{{ route('public.portal') }}">Portal</a><a href="{{ route('public.contact') }}">Kontak</a></nav>
    </div>
</div>
<header class="public-header" data-public-navigation>
    <div class="public-container public-header-inner">
        <x-public-brand />
        <nav aria-label="Navigasi utama" class="public-desktop-nav">
            @include('public.navigation', ['mobile' => false])
        </nav>
        <details class="public-mobile-nav">
            <summary><span>Menu</span><span class="public-menu-lines" aria-hidden="true"></span></summary>
            <nav aria-label="Navigasi publik mobile" class="public-mobile-panel">
                @include('public.navigation', ['mobile' => true])
            </nav>
        </details>
    </div>
</header>
