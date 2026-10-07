@props(['status'])
@php($color = match ($status) {
    'REVISION_REQUIRED' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-200',
    'REJECTED' => 'border-red-200 bg-red-50 text-red-800 dark:border-red-700 dark:bg-red-950 dark:text-red-200',
    'COMPLETED', 'APPROVED' => 'border-green-200 bg-green-50 text-green-800 dark:border-green-700 dark:bg-green-950 dark:text-green-200',
    default => 'border-zinc-200 bg-zinc-50 text-zinc-700 dark:border-zinc-600 dark:bg-zinc-900 dark:text-zinc-200',
})
<span {{ $attributes->class(['inline-block rounded border px-2 py-1 text-xs', $color]) }}>@include('submissions.status', ['status' => $status])</span>
