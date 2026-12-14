@props(['title', 'description', 'href' => null, 'action' => null])
<div class="v4-empty"><x-management-illustration /><h3>{{ $title }}</h3><p>{{ $description }}</p>@if($href && $action)<a class="av3-button av3-button-soft" href="{{ $href }}">{{ $action }}</a>@endif</div>
