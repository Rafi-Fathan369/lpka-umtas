@can('useAi')
<section class="mx-auto mt-6 max-w-6xl border-t border-zinc-300 pt-5"><h2 class="text-lg font-semibold">Penjelasan laporan</h2><p class="mt-2 text-xs text-zinc-500">Hanya agregat dan filter laporan ini digunakan. Tabel bagian/layanan dibatasi 20 baris; isi pengajuan tidak dikirim.</p>
<form method="POST" action="{{ route('ai.report') }}" class="mt-3 max-w-2xl space-y-3">@csrf
@foreach(['date_from', 'date_to', 'division_id', 'service_type_id', 'status'] as $key)@if(isset($filters[$key]))<input type="hidden" name="{{ $key }}" value="{{ $filters[$key] }}">@endif@endforeach
<label class="block text-sm">Pertanyaan tentang agregat<textarea name="question" required maxlength="1000" rows="2" class="mt-2 block w-full rounded-md border border-zinc-300 bg-white p-2 dark:bg-zinc-800">Jelaskan jumlah dan distribusi pengajuan sesuai filter laporan ini.</textarea></label><button type="submit" class="rounded-md border border-zinc-300 px-3 py-2 text-sm">Minta penjelasan</button></form></section>
@endcan
