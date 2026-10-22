@props(['steps', 'divisionName' => null, 'submission' => null, 'decisions' => null, 'editable' => false])
@php
    $lastDecisions = ($decisions ?? collect())->sortBy('id')->groupBy('workflow_step_id')->map->last();
    $approvedSteps = $steps->filter(fn ($step) => $submission?->current_workflow_step_id !== $step->id && $lastDecisions->get($step->id)?->decision === 'approved')->count();
@endphp
@if($submission && $steps->isNotEmpty())<p class="v4-workflow-summary">{{ $approvedSteps }} dari {{ $steps->count() }} tahap memiliki keputusan terakhir disetujui. Status saat ini: <x-submission-status :status="$submission->status" /></p><progress class="v4-workflow-progress" value="{{ $approvedSteps }}" max="{{ $steps->count() }}" aria-label="Tahap dengan persetujuan terakhir">{{ $approvedSteps }} / {{ $steps->count() }}</progress>@endif
<div class="av3-workflow premium-flow" aria-label="{{ $submission ? 'Workflow dan keputusan tercatat' : 'Alur persetujuan terkonfigurasi' }}">
    @forelse($steps as $step)
        @php
            $decision = $lastDecisions->get($step->id);
            $current = $submission?->current_workflow_step_id === $step->id;
            $roleLabel = ['super_admin' => 'Super Admin', 'kepala_bagian' => 'Kepala Bagian', 'kepala_lpka' => 'Kepala LPKA'][$step->role_key] ?? $step->role_key;
            $state = $current ? ($submission->status === 'REVISION_REQUIRED' ? 'Revisi diminta · Tahap saat ini' : 'Tahap saat ini') : ($decision ? 'Keputusan terakhir: '.(['approved' => 'Disetujui', 'rejected' => 'Ditolak', 'revision_requested' => 'Revisi diminta'][$decision->decision] ?? $decision->decision) : ($submission ? 'Menunggu · Belum ada keputusan' : 'Konfigurasi tersimpan'));
        @endphp
        <details @class(['av3-workflow-stage', 'av3-tone-amber' => $current || $decision?->decision === 'revision_requested', 'av3-tone-teal' => !$current && $decision?->decision === 'approved', 'av3-tone-red' => !$current && $decision?->decision === 'rejected']) @if($current) open data-workflow-current @endif>
            <summary><span class="av3-workflow-circle">@if(auth()->user()?->hasRole('super_admin') && !auth()->user()?->hasAnyRole(['mahasiswa', 'kepala_bagian']))<flux:icon :name="$step->role_key === 'kepala_bagian' ? 'building-office-2' : 'user-circle'" class="size-6"/><small>{{ $step->step_order }}</small>@else{{ $step->step_order }}@endif</span><strong>{{ $step->name }}</strong><span class="av3-workflow-role"><flux:icon :name="$step->role_key === 'kepala_bagian' ? 'building-office-2' : 'user-circle'" class="size-4" />{{ $roleLabel }}</span><span class="av3-workflow-state">{{ $state }}</span></summary>
            <div class="av3-workflow-detail"><p><strong>Penanggung jawab:</strong> {{ $roleLabel }}{{ $step->role_key === 'kepala_bagian' ? ' · '.($divisionName ?: 'Perlu Konfirmasi: bagian belum ditetapkan') : '' }}</p><p>{{ $step->is_required ? 'Tahap wajib' : 'Tahap opsional sesuai konfigurasi' }}</p>@if($step->description)<p>{{ $step->description }}</p>@endif
                @if($current)<p>Status pengajuan: <x-submission-status :status="$submission->status" /></p>@endif
                @if($decision)<p><strong>Pemeriksa tercatat:</strong> {{ $decision->approver?->name ?? 'Identitas pemeriksa tidak tersedia' }}</p><p>Keputusan terakhir: {{ ['approved' => 'Disetujui', 'rejected' => 'Ditolak', 'revision_requested' => 'Revisi diminta'][$decision->decision] ?? $decision->decision }} · {{ $decision->decided_at->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</p>@endif
                @if($editable)
                    <div class="av3-actions">@can('update', $step)<a class="av3-button av3-button-soft" href="{{ route('services.workflow.edit', [$step->service_type_id, $step]) }}">Edit tahap</a>@endcan
                    @can('delete', $step)<form method="POST" action="{{ route('services.workflow.destroy', [$step->service_type_id, $step]) }}" data-confirm-message="Hapus tahap dari konfigurasi workflow?" data-confirm-danger>@csrf @method('DELETE')<button class="av3-button v4-button-danger" type="submit">Hapus tahap</button></form>@endcan</div>
                @endif
            </div>
        </details>
    @empty
        @if($editable && request()->route('serviceType') instanceof \App\Models\ServiceType)
            <x-management-empty title="Belum ada tahap workflow" description="Tambahkan tahap sesuai alur resmi layanan." :href="route('services.workflow.create', request()->route('serviceType'))" action="Atur Alur Persetujuan"/>
        @else
            <p class="av3-notice">Perlu Konfirmasi: belum ada tahap persetujuan terkonfigurasi. Jangan menetapkan alur tanpa keputusan lembaga.</p>
        @endif
    @endforelse
</div>
