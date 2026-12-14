@php
    $publicWhatsApp = app(\App\Services\Submissions\SubmissionWhatsApp::class)->forPublic(auth()->user(), request()->routeIs('public.service') && ($service ?? null) instanceof \App\Models\ServiceType ? $service : null);
    if($publicWhatsApp) request()->attributes->set('public_whatsapp_rendered', true);
@endphp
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
<body class="public-site bg-white text-zinc-900 antialiased{{ $publicWhatsApp ? ' has-public-whatsapp' : '' }}{{ !request()->routeIs('ai.public.answer') ? ' has-ai-widget' : '' }}">
    <a href="#main-content" class="public-skip">Lewati navigasi</a>
    @include('public.header')
    <main id="main-content" tabindex="-1"@unless(request()->routeIs('home')) class="public-secondary"@endunless>@yield('content')</main>
    @include('public.footer')
    @if($publicWhatsApp) @include('public.whatsapp') @endif
    @unless(request()->routeIs('ai.public.answer')) @include('ai.widget') @endunless
    @stack('public-scripts')
</body>
</html>
