<x-layouts::app title="Detail Pengguna">
<div class="dashboard-page av3-page mx-auto max-w-4xl space-y-6">
    <header><a class="av3-link" href="{{ route('users.index') }}">Daftar pengguna</a><x-dashboard-heading class="mt-3">{{ $subject->name }}</x-dashboard-heading><p class="av3-muted mt-2">Profil administratif akun. Akses dokumen dan pengajuan mengikuti kebijakan masing-masing modul.</p></header>
    @include('users.navigation')
    <dl class="av3-profile av3-panel">@foreach(['Email' => $subject->email, 'NIM' => $subject->nim, 'Telepon' => $subject->phone, 'Role' => $subject->getRoleNames()->implode(', '), 'Bagian' => $subject->division?->name, 'Status akun' => $subject->is_active ? 'Aktif' : 'Nonaktif', 'Verifikasi email' => $subject->hasVerifiedEmail() ? 'Terverifikasi' : 'Belum terverifikasi'] as $label => $value)<div><dt>{{ $label }}</dt><dd>{{ $value ?: 'Tidak diisi' }}</dd></div>@endforeach</dl>
    <section class="av3-panel"><h2>Izin efektif akun</h2><p class="av3-muted mt-2">Daftar ini bersifat informatif. Policy, lingkup bagian, status akun dan kepemilikan tetap berlaku pada setiap tindakan.</p><ul class="av3-permissions">@foreach($subject->getAllPermissions()->sortBy('name') as $permission)<li>{{ $permission->name }}</li>@endforeach</ul></section>
    <a class="av3-button" href="{{ route('users.edit', $subject) }}">Kelola akun</a>
</div>
</x-layouts::app>
