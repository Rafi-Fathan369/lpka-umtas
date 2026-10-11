<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ trim($__env->yieldContent('title', 'Beranda')) }} — LPKA UMTAS</title>
    <meta name="description" content="{{ trim($__env->yieldContent('description', $site?->short_description ?: 'Informasi layanan LPKA Universitas Muhammadiyah Tasikmalaya.')) }}">
    <link rel="canonical" href="{{ url()->current() }}">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="public-site bg-white text-zinc-900 antialiased">
    <a href="#main-content" class="public-skip">Lewati navigasi</a>
    @include('public.header')
    <main id="main-content" tabindex="-1"@unless(request()->routeIs('home')) class="public-secondary"@endunless>@yield('content')</main>
    @include('public.footer')
    @stack('public-scripts')
</body>
</html>
