<nav aria-label="Jenis pemeriksaan status" class="my-6 flex flex-wrap gap-5 border-y border-zinc-200 py-4 text-sm">
    <a href="{{ route('guest-submissions.tracking') }}" @if($mode === 'service') aria-current="page" class="font-semibold underline underline-offset-4" @endif>Status Pengajuan Layanan</a>
    <a href="{{ route('public.letter-tracking') }}" @if($mode === 'letter') aria-current="page" class="font-semibold underline underline-offset-4" @endif>Status Surat Masuk</a>
</nav>
@auth
    @can('create', \App\Models\Submission::class)
        <p class="mb-5 text-sm">Pengajuan melalui akun tersedia pada <a href="{{ route('submissions.index') }}" class="underline">pengajuan saya</a>.</p>
    @endcan
@endauth
