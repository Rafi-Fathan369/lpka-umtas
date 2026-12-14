<section aria-labelledby="student-applications-heading">
    <h2 id="student-applications-heading" class="text-lg font-semibold">Pengajuan Internal Saya</h2>
    <x-dashboard-table label="Pengajuan internal mahasiswa" mobile="records"><table class="w-full text-left text-sm"><thead><tr><th scope="col">Layanan / pengajuan</th><th scope="col">Tanggal</th><th scope="col">Status</th><th scope="col">Catatan</th><th scope="col">Tindakan</th></tr></thead><tbody>
        @forelse($applications as $application)
            <tr><td><span class="dashboard-record-label" aria-hidden="true">Layanan / pengajuan</span><strong>{{ $application->serviceType->name }}</strong><p>{{ $application->title }}</p></td><td><span class="dashboard-record-label" aria-hidden="true">Tanggal</span>{{ ($application->submitted_at ?? $application->created_at)->timezone('Asia/Jakarta')->format('d/m/Y') }}</td><td><span class="dashboard-record-label" aria-hidden="true">Status</span><x-submission-status :status="$application->status" /></td><td><span class="dashboard-record-label" aria-hidden="true">Catatan</span>{{ \Illuminate\Support\Str::limit($application->latestApplicantComment?->body ?? '—', 180) }}</td><td><span class="dashboard-record-label" aria-hidden="true">Tindakan</span><a class="student-ach-text-link" href="{{ route('submissions.show', $application) }}" wire:navigate>Lihat Detail</a>@can('uploadRevision', $application)<a class="student-ach-text-link" href="{{ route('submissions.show', $application) }}#submission-documents" wire:navigate>Perbaiki</a>@endcan</td></tr>
        @empty<tr><td colspan="5">Belum ada pengajuan internal. Pilih layanan pada tab Daftar Layanan.</td></tr>@endforelse
    </tbody></table></x-dashboard-table>
    {{ $applications->links() }}
</section>
