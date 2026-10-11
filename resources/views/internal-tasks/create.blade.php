<x-layouts::app title="Buat Penugasan">
<div class="dashboard-page mx-auto max-w-4xl space-y-6">
    <a class="text-sm underline" href="{{ route('internal-tasks.index') }}">Penugasan Internal</a><x-dashboard-heading class="text-2xl font-semibold">Buat penugasan</x-dashboard-heading>
    @include('service-master.feedback')
    <form method="POST" enctype="multipart/form-data" action="{{ route('internal-tasks.store') }}" class="space-y-5" data-confirm-message="Berikan penugasan ini kepada satu admin yang dipilih?" onsubmit="return confirm('Berikan penugasan ini kepada satu admin yang dipilih?')">@csrf
        <flux:input name="title" label="Judul tugas" :value="old('title')" required maxlength="255" />
        <flux:textarea name="instructions" label="Instruksi" rows="5" required maxlength="20000">{{ old('instructions') }}</flux:textarea>
        <flux:select name="assigned_to" label="Admin yang ditugaskan" required><option value="">Pilih satu admin</option>@foreach($assignees as $assignee)<option value="{{ $assignee->id }}" @selected(old('assigned_to') == $assignee->id)>{{ $assignee->name }}</option>@endforeach</flux:select>
        @if($assignees->isEmpty())<p class="text-sm">Belum ada Super Admin aktif dan terverifikasi yang memenuhi kewenangan penugasan.</p>@endif
        <flux:input name="destination_office" label="Kantor tujuan penyerahan fisik" :value="old('destination_office')" required maxlength="255" description="Contoh: ADUM. Kantor tujuan tidak menerima akses akun melalui penugasan ini." />
        <flux:input name="deadline" type="date" label="Tenggat (opsional, WIB)" :value="old('deadline')" />
        <div><label for="task-instruction-file" class="mb-2 block text-sm">Lampiran instruksi PDF (opsional, maksimal 20 MB)</label><input id="task-instruction-file" type="file" name="file" accept=".pdf" class="text-sm"></div>
        <flux:button type="submit" variant="primary">Berikan penugasan</flux:button>
    </form>
</div>
</x-layouts::app>
