@php
    $recorder = app(\App\Services\Integrations\IntegrationLogRecorder::class);
    $integrationName = \App\Services\Integrations\IntegrationRegistry::NAMES[$log->integration] ?? 'Tidak dikenal';
    $operationName = in_array($log->operation, \App\Services\Integrations\IntegrationLogRecorder::OPERATIONS[$log->integration] ?? [], true) ? $log->operation : 'Tidak dikenal';
    $errorSummary = \App\Services\Integrations\IntegrationLogRecorder::ERRORS[$log->error_code ?? ''] ?? null;
@endphp
<p>{{ $integrationName }} · {{ $operationName }}</p>
<p class="mt-1 text-xs text-zinc-500">{{ $log->status }} · Percobaan {{ $log->attempt_count }}</p>
@if($errorSummary)
    <p class="mt-2 text-xs">{{ $errorSummary }}</p>
@endif
@foreach($recorder->sanitize($log->metadata ?? []) as $key => $value)
    <p class="mt-1 text-xs">{{ $key }}: {{ is_bool($value) ? ($value ? 'Ya' : 'Tidak') : $value }}</p>
@endforeach
