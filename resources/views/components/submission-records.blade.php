@props(['submissions', 'label', 'showApplicant' => false, 'showDivision' => false, 'showStage' => false, 'dateField' => 'submitted_at', 'dateLabel' => 'Tanggal kirim', 'emptyMessage' => 'Belum ada pengajuan.'])
<x-dashboard-table :label="$label" mobile="records">
    <table class="av3-table w-full text-left text-sm" role="table" aria-label="{{ $label }}">
        <thead role="rowgroup"><tr role="row" class="border-b border-zinc-300 dark:border-zinc-600">
            <th role="columnheader" scope="col">Pengajuan</th>
            <th role="columnheader" scope="col">Layanan</th>
            @if($showDivision)<th role="columnheader" scope="col">Bagian</th>@endif
            @if($showStage)<th role="columnheader" scope="col">Tahap</th>@endif
            <th role="columnheader" scope="col">Status</th>
            <th role="columnheader" scope="col">{{ $dateLabel }}</th>
        </tr></thead>
        <tbody role="rowgroup">
            @forelse($submissions as $submission)
                <tr role="row" class="border-b border-zinc-200 dark:border-zinc-700">
                    <td role="cell">
                        <a href="{{ route('submissions.show', $submission) }}" class="font-medium underline underline-offset-4">{{ $submission->title }}</a>
                        @if($submission->letter_type)<p class="mt-1 text-xs text-zinc-500">{{ $submission->letter_type->label() }}</p>@endif
                        <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ $submission->tracking_code }}</p>@if($showApplicant)<p class="av3-muted">Pemohon: {{ $submission->submitter_label ?: ($submission->user?->name ?: $submission->guest_name) }}</p>@endif
                    </td>
                    <td role="cell"><span class="dashboard-record-label" aria-hidden="true">Layanan</span>{{ $submission->serviceType->name }}</td>
                    @if($showDivision)<td role="cell"><span class="dashboard-record-label" aria-hidden="true">Bagian</span>{{ $submission->division?->name ?? 'LPKA / tingkat lembaga' }}</td>@endif
                    @if($showStage)<td role="cell"><span class="dashboard-record-label" aria-hidden="true">Tahap</span>{{ $submission->currentWorkflowStep?->name ?? match($submission->status) {'COMPLETED' => 'Proses selesai', 'APPROVED' => 'Persetujuan selesai', 'REJECTED' => 'Pengajuan ditolak', default => 'Tahap belum ditentukan'} }}</td>@endif
                    <td role="cell"><span class="dashboard-record-label" aria-hidden="true">Status</span><x-submission-status :status="$submission->status" /></td>
                    <td role="cell" class="whitespace-nowrap"><span class="dashboard-record-label" aria-hidden="true">{{ $dateLabel }}</span>@if($submission->{$dateField})<time datetime="{{ $submission->{$dateField}->toIso8601String() }}">{{ $submission->{$dateField}->format('d/m/Y') }}</time>@else Belum dikirim @endif</td>
                </tr>
            @empty
                <tr role="row"><td role="cell" colspan="{{ 4 + (int) $showDivision + (int) $showStage }}">{{ $emptyMessage }}</td></tr>
            @endforelse
        </tbody>
    </table>
</x-dashboard-table>
