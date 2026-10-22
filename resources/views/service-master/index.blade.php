<x-layouts::app title="Manajemen Layanan">
<div class="dashboard-page av3-page mx-auto max-w-7xl space-y-6">
    <header class="av3-section-title premium-page-heading"><div><p class="av3-eyebrow">Pusat layanan · LPKA UMTAS</p><x-dashboard-heading>Manajemen Layanan</x-dashboard-heading><p class="av3-muted mt-2">Tetapkan informasi, penanggung jawab, dokumen dan alur sesuai keputusan lembaga.</p></div><a class="av3-button" href="{{ route('services.create') }}"><flux:icon.plus class="size-4" />Tambah layanan</a></header>
    @include('service-master.feedback')
    <dl class="av3-metrics" aria-label="Ringkasan layanan">
        <x-admin-metric label="Total Layanan" :value="$summary['total']" icon="squares-2x2" />
        <x-admin-metric label="Aktif dan Siap Digunakan" :value="$summary['ready']" icon="check-circle" tone="teal" />
        <x-admin-metric label="Perlu Konfigurasi" :value="$summary['configuration']" icon="adjustments-horizontal" tone="amber" />
        <x-admin-metric label="Nonaktif / Diarsipkan" :value="$summary['inactive']" icon="pause-circle" tone="gray" />
    </dl>
    <details class="premium-create-menu"><summary>Konfigurasi profil khusus</summary><div>@foreach(['lpj' => 'LPJ lanjutan proposal', 'sk' => 'SK ORMAWA', 'correspondence' => 'Kirim Surat'] as $key => $label)<a href="{{ route('services.profiles.create', $key) }}">{{ $label }}</a>@endforeach</div></details>
    <form class="av3-filters v4-filter-panel" method="GET" action="{{ route('services.index') }}">
        <div><label for="service-q">Nama atau kode layanan</label><input id="service-q" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="150" placeholder="Cari layanan…"></div>
        <div><label for="service-division">Bagian</label><select id="service-division" name="division_id"><option value="">Semua bagian</option>@foreach($divisions as $division)<option value="{{ $division->id }}" @selected((string)($filters['division_id'] ?? '') === (string)$division->id)>{{ $division->code }}</option>@endforeach</select></div>
        <div><label for="service-status">Status</label><select id="service-status" name="status"><option value="">Semua status</option>@foreach(['active' => 'Aktif', 'inactive' => 'Nonaktif', 'archived' => 'Diarsipkan'] as $value => $label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></div>
        <div><label for="service-ready">Kesiapan</label><select id="service-ready" name="readiness"><option value="">Semua kesiapan</option><option value="ready" @selected(($filters['readiness'] ?? '') === 'ready')>Siap digunakan</option><option value="configuration" @selected(($filters['readiness'] ?? '') === 'configuration')>Aktif, perlu konfigurasi</option></select></div>
        <div><label for="service-access">Akses pengajuan</label><select id="service-access" name="access"><option value="">Semua akses</option>@foreach(['guest' => 'Diizinkan untuk tamu', 'account' => 'Akun mahasiswa', 'external' => 'Formulir eksternal'] as $value => $label)<option value="{{ $value }}" @selected(($filters['access'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></div>
        <button class="av3-button" type="submit">Terapkan filter</button><a class="av3-link" href="{{ route('services.index') }}">Reset</a>
    </form>
    <p class="av3-muted">{{ $services->total() }} layanan sesuai filter. Ringkasan di atas mencakup seluruh layanan; kesiapan memakai aturan sistem yang sama dengan jalur pengajuan.</p>
    <x-dashboard-table mobile="records" label="Daftar layanan"><table role="table" class="av3-table"><thead role="rowgroup"><tr role="row">@foreach(['Nama', 'Bagian', 'Status', 'Kesiapan', 'Aksi'] as $label)<th role="columnheader" scope="col">{{ $label }}</th>@endforeach</tr></thead><tbody role="rowgroup">
        @forelse($services as $service)
        <tr role="row">
            <td role="cell"><span class="v4-service-icon"><flux:icon :name="$service->form_profile->value === 'CORRESPONDENCE' ? 'envelope' : ($service->form_profile->value === 'ORMAWA_SK' ? 'academic-cap' : 'document-text')" class="size-5" /></span><a class="av3-link" href="{{ $service->form_profile->value === 'CORRESPONDENCE' && \Illuminate\Support\Facades\Gate::allows('viewAny', \App\Models\LetterDetail::class) ? route('correspondence.index') : route('services.edit', $service) }}">{{ $service->name }}</a><p class="av3-muted">{{ $service->code }} · {{ $service->submission_method->label() }}</p></td>
            <td role="cell"><span class="dashboard-record-label" aria-hidden="true">Penanggung jawab</span>{{ $service->division?->name ?? 'LPKA / tingkat lembaga' }}@if($service->division_id !== null && !$service->division?->is_active)<p class="av3-muted">Bagian nonaktif</p>@endif</td>
            <td role="cell"><span class="dashboard-record-label" aria-hidden="true">Status</span><span class="av3-status {{ $service->is_active && !$service->archived_at ? 'av3-tone-teal' : 'av3-tone-gray' }}">{{ $service->archived_at ? 'Diarsipkan' : ($service->is_active ? 'Aktif' : 'Nonaktif') }}</span><p class="av3-muted">{{ $service->is_public ? 'Katalog publik' : 'Tidak di katalog publik' }} · {{ $service->is_confidential ? 'Rahasia' : 'Standar' }}</p></td>
            <td role="cell"><span class="dashboard-record-label" aria-hidden="true">Kesiapan</span><span class="av3-status {{ $summary['readiness'][$service->id] ? 'av3-tone-teal' : 'av3-tone-amber' }}">{{ $summary['readiness'][$service->id] ? 'Siap menerima pengajuan' : 'Perlu konfigurasi / aktivasi' }}</span></td>

            <td role="cell"><span class="dashboard-record-label" aria-hidden="true">Tindakan</span><a class="av3-button av3-button-soft" href="{{ route('services.edit', $service) }}">Kelola<span class="sr-only"> {{ $service->name }}</span></a><a class="av3-link" href="{{ route('services.edit', $service) }}#service-step-1">Edit informasi</a>@include('service-master.lifecycle-actions')</td>
        </tr>
        @empty<tr role="row"><td role="cell" colspan="5"><x-management-empty title="Tidak ada layanan sesuai filter" description="Reset filter atau tambahkan layanan melalui konfigurasi resmi." :href="route('services.create')" action="Tambah layanan" /></td></tr>@endforelse
    </tbody></table></x-dashboard-table>{{ $services->links() }}

</div>
</x-layouts::app>
