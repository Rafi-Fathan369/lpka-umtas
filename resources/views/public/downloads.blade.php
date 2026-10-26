@extends('public.layout')
@section('title', 'Unduhan')
@section('content')
<x-public-page-banner :site="$site" title="Unduhan publik" eyebrow="Dokumen untuk pemohon" />
<div class="public-container public-page-shell">
    <div class="public-document-list">
        @forelse($downloads as $download)
            <x-public-list-row :href="route('public.download', $download->slug)" :title="$download->title" :description="$download->description" :meta="($download->category ?? 'Dokumen publik').' · '.number_format($download->file_size / 1024, 0, ',', '.').' KB · '.$download->published_at->format('d/m/Y')" action-label="Unduh dokumen" />
        @empty<x-public-empty>Belum ada dokumen publik yang diterbitkan.</x-public-empty>@endforelse
    </div>
    <div class="public-pagination">{{ $downloads->links() }}</div>
</div>
@endsection
