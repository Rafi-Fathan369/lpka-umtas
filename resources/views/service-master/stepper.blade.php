<nav class="premium-tabs" aria-label="Tahap pengaturan layanan">
@foreach(['information' => [1, 'Informasi'], 'requirements' => [3, 'Persyaratan'], 'workflow' => [4, 'Workflow'], 'settings' => [5, 'Pengaturan']] as $key => [$number, $label])<a href="#service-step-{{ $number }}" data-premium-tab="{{ $key }}">{{ $label }}</a>@endforeach
</nav>
