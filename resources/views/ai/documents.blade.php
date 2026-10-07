@can('useAi')
<section class="mx-auto mt-6 max-w-4xl border-t border-zinc-300 pt-5"><h2 class="text-lg font-semibold">Bantuan dokumen</h2><p class="mt-2 text-xs text-zinc-500">{{ \App\DTOs\Ai\AiResult::NOTICE }} Ringkasan mendukung DOCX berisi teks. Dokumen rahasia tidak diproses.</p>
@foreach($submission->files as $file)<form method="POST" action="{{ route('ai.document', $file) }}" class="flex flex-wrap items-center gap-3 border-b border-zinc-200 py-3 text-sm">@csrf<span>{{ $file->document_category }} · versi {{ $file->version }}</span><button name="mode" value="document_summary" class="rounded-md border border-zinc-300 px-3 py-2">Minta ringkasan</button>
@if($file->is_current && (auth()->user()->can('update', $submission) || auth()->user()->can('uploadRevision', $submission)))<button name="mode" value="document_check" class="rounded-md border border-zinc-300 px-3 py-2">Saran kelengkapan</button>@endif</form>@endforeach
</section>
@endcan
