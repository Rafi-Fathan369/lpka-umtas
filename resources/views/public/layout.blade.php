<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ trim($__env->yieldContent('title', 'Beranda')) }} — LPKA UMTAS</title>
    <meta name="description" content="{{ trim($__env->yieldContent('description', $site?->short_description ?? 'Informasi layanan LPKA Universitas Muhammadiyah Tasikmalaya.')) }}">
    <link rel="canonical" href="{{ url()->current() }}">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="public-site bg-white text-zinc-900 antialiased">
    <a href="#main-content" class="public-skip">Lewati navigasi</a>
    <header class="border-b border-zinc-300">
        <div class="public-container flex flex-wrap items-center justify-between gap-5 py-6">
            <a href="{{ route('home') }}" aria-label="LPKA UMTAS — Beranda" class="flex items-center gap-4">
                <span class="text-3xl font-semibold tracking-tight">LPKA<span class="ml-2 font-normal">UMTAS</span></span>
                <span class="hidden max-w-52 border-l border-zinc-300 pl-4 text-xs leading-relaxed sm:block">Universitas Muhammadiyah<br>Tasikmalaya</span>
            </a>
            <p class="hidden text-xs tracking-wide text-zinc-600 xl:block">KEMAHASISWAAN & ALUMNI</p>
            <details class="public-mobile-nav lg:hidden"><summary class="cursor-pointer rounded-md border border-zinc-300 px-4 py-2 text-sm">Menu</summary><nav aria-label="Navigasi publik mobile" class="mt-4">@include('public.navigation', ['mobile' => true])</nav></details>
        </div>
        <nav aria-label="Navigasi utama" class="public-container hidden border-t border-zinc-200 lg:block">@include('public.navigation', ['mobile' => false])</nav>
    </header>
    <main id="main-content" tabindex="-1">@yield('content')</main>
    <footer class="mt-16 border-t border-zinc-300 bg-zinc-50">
        <div class="public-container grid gap-8 py-10 md:grid-cols-2">
            <div><p class="font-semibold">LPKA UMTAS</p><p class="mt-2 max-w-md text-sm leading-relaxed text-zinc-600">{{ $site?->institution_name ?? 'Lembaga Pengembangan Kemahasiswaan dan Alumni' }}<br>Universitas Muhammadiyah Tasikmalaya</p></div>
            <nav aria-label="Informasi pendukung" class="flex flex-wrap content-start gap-x-6 gap-y-3 text-sm"><a href="{{ route('public.guide') }}">Panduan</a><a href="{{ route('public.faq') }}">FAQ</a><a href="{{ route('public.portal') }}">Portal</a><a href="{{ route('public.contact') }}">Kontak</a></nav>
        </div>
        <div class="public-container border-t border-zinc-200 py-5 text-xs text-zinc-600">&copy; {{ now()->year }} LPKA UMTAS.</div>
    </footer>
</body>
</html>
