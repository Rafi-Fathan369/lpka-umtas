@props([
    'status',
])

@if ($status)
    <div role="status" aria-live="polite" {{ $attributes->merge(['class' => 'account-feedback']) }}>
        {{ $status }}
    </div>
@endif
