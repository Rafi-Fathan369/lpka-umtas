@props(['description' => null])
<div {{ $attributes->class('dashboard-heading') }}>
    <h1>{{ $slot }}</h1>
    @if($description)<p>{{ $description }}</p>@endif
</div>
