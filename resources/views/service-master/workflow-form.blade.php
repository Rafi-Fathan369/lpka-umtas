<x-layouts::app title="Workflow Layanan">
    <div class="dashboard-page mx-auto max-w-3xl space-y-6">
        <header><a class="text-sm underline underline-offset-4" href="{{ route('services.edit', $service) }}">{{ $service->name }}</a><x-dashboard-heading class="mt-3">{{ $workflowStep->exists ? 'Edit tahap workflow' : 'Tambah tahap workflow' }}</x-dashboard-heading></header>
        @include('service-master.feedback')
        <form method="POST" action="{{ $workflowStep->exists ? route('services.workflow.update', [$service, $workflowStep]) : route('services.workflow.store', $service) }}" class="space-y-5">
            @csrf
            @if ($workflowStep->exists) @method('PUT') @endif
            <div class="grid gap-5 md:grid-cols-2">
                <flux:input name="name" label="Nama tahap" :value="old('name', $workflowStep->name)" required />
                <flux:input type="number" name="step_order" label="Urutan tahap" min="1" max="4294967295" :value="old('step_order', $workflowStep->step_order)" required description="Urutan harus unik dalam layanan ini." />
            </div>
            <flux:select name="role_key" label="Penanggung jawab" required>
                @foreach ($roles as $role)
                    <option value="{{ $role }}" @selected(old('role_key', $workflowStep->role_key) === $role)>{{ str_replace('_', ' ', ucfirst($role)) }}</option>
                @endforeach
            </flux:select>
            <flux:text>Kepala Bagian menggunakan bagian penanggung jawab layanan. Tahap Kepala LPKA hanya ditambahkan jika diperlukan.</flux:text>
            <flux:textarea name="description" label="Deskripsi tahap" rows="3">{{ old('description', $workflowStep->description) }}</flux:textarea>
            <input type="hidden" name="is_required" value="0"><label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_required" value="1" @checked(old('is_required', $workflowStep->is_required)) class="size-4">Tahap wajib</label>
            <div class="flex gap-3"><flux:button type="submit" variant="primary">Simpan tahap</flux:button><flux:button :href="route('services.edit', $service)" variant="ghost">Batal</flux:button></div>
        </form>
    </div>
</x-layouts::app>
