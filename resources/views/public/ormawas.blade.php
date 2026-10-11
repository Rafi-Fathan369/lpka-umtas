@extends('public.layout')
@section('title', 'ORMAWA')
@section('content')
<div class="public-container public-page-shell">
    <x-public-page-heading title="ORMAWA UMTAS" eyebrow="Organisasi kemahasiswaan" />
    <nav aria-label="Kategori ORMAWA" class="public-category-nav">
        <a href="{{ route('public.ormawas') }}" @if($selectedCategory === null) aria-current="page" @endif>Semua ORMAWA</a>
        @foreach(\App\Enums\OrmawaCategory::cases() as $category)
            <a href="{{ route('public.ormawas', ['kategori' => $category->value]) }}" @if($selectedCategory === $category->value) aria-current="page" @endif>{{ $category->label() }}</a>
        @endforeach
    </nav>
    @include('public.ormawa-list', ['headingLevel' => 2])
    <div class="public-pagination">{{ $ormawas->links() }}</div>
</div>
@endsection
