@props(['label', 'value', 'tone' => 'blue', 'icon' => 'document-text'])
<div {{ $attributes->class(['av3-metric', 'av3-tone-'.$tone]) }}>
    <dt><span>{{ $label }}</span><flux:icon :name="$icon" class="size-5" /></dt>
    <dd>{{ number_format($value, 0, ',', '.') }}</dd>
</div>
