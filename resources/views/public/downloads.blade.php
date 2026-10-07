@extends('public.layout')
@section('title', 'Unduhan')
@section('content')
<div class="public-container py-12"><p class="public-eyebrow">Dokumen untuk pemohon</p><h1 class="public-page-title">Unduhan publik</h1><ul class="mt-8 max-w-4xl divide-y divide-zinc-200">@forelse($downloads as $download)<li class="py-5"><a class="public-text-link text-lg font-medium" href="{{ route('public.download', $download->slug) }}">{{ $download->title }}</a><p class="mt-2 text-xs text-zinc-600">{{ $download->category ?? 'Dokumen publik' }} · {{ number_format($download->file_size / 1024, 0, ',', '.') }} KB · {{ $download->published_at->format('d/m/Y') }}</p>@if($download->description)<p class="mt-3 text-sm leading-relaxed text-zinc-600">{{ $download->description }}</p>@endif</li>@empty<li class="py-5 text-zinc-600">Belum ada dokumen publik yang diterbitkan.</li>@endforelse</ul><div class="mt-6">{{ $downloads->links() }}</div></div>
@endsection
