<!DOCTYPE html>
<html lang="id">
<head>@include('partials.head', ['title' => 'Pengajuan LPKA UMTAS'])</head>
<body class="min-h-screen bg-white text-zinc-900 dark:bg-zinc-900 dark:text-zinc-100">
    <header class="border-b border-zinc-200 dark:border-zinc-700"><div class="mx-auto flex max-w-4xl flex-wrap items-center justify-between gap-4 px-5 py-5"><a href="{{ route('guest-submissions.create') }}" class="font-semibold">LPKA UMTAS</a><nav class="flex gap-5 text-sm"><a href="{{ route('guest-submissions.tracking') }}" class="underline">Cek status</a><a href="{{ route('login') }}" class="underline">Login mahasiswa</a></nav></div></header>
    <main class="mx-auto max-w-3xl space-y-6 px-5 py-10">@yield('content')</main>
    @fluxScripts
</body>
</html>
