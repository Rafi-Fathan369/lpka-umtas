<?php

namespace App\Services\Users;

use Illuminate\Support\Collection;
use Spatie\Permission\Models\Permission;

class PermissionPresentation
{
    /** @return Collection<string, Collection<int, array{name: string, label: string, important: bool}>> */
    public function groups(): Collection
    {
        $labels = [
            'view-submission' => ['Dashboard & Pengajuan', 'Lihat dashboard dan pengajuan sesuai lingkup'],
            'create-submission' => ['Dashboard & Pengajuan', 'Buat pengajuan sendiri'],
            'manage-services' => ['Layanan', 'Kelola konfigurasi layanan'],
            'verify-submission' => ['Persetujuan & Persuratan', 'Verifikasi administrasi dan persuratan'],
            'review-division-submission' => ['Persetujuan & Persuratan', 'Tinjau pengajuan bagian sendiri'],
            'approve-head-submission' => ['Persetujuan & Persuratan', 'Putuskan tahap Kepala LPKA yang terkonfigurasi'],
            'request-revision' => ['Persetujuan & Persuratan', 'Minta revisi pada tahap berwenang'],
            'reject-submission' => ['Persetujuan & Persuratan', 'Tolak pada tahap berwenang'],
            'upload-report-archive' => ['Arsip & Laporan', 'Unggah arsip sesuai lingkup role'],
            'view-own-report-archive' => ['Arsip & Laporan', 'Lihat arsip bagian sendiri'],
            'view-all-report-archive' => ['Arsip & Laporan', 'Lihat arsip lintas bagian jika policy mengizinkan'],
            'view-system-report' => ['Arsip & Laporan', 'Lihat laporan agregat sesuai lingkup'],
            'manage-news' => ['Website Publik', 'Kelola berita dan publikasi'],
            'manage-questionnaires' => ['Website Publik', 'Kelola kuesioner dan hasil berwenang'],
            'manage-quick-links' => ['Website Publik', 'Kelola tautan portal'],
            'manage-downloads' => ['Website Publik', 'Kelola unduhan publik'],
            'manage-users' => ['Pengguna', 'Kelola akun dan penetapan role'],
            'manage-settings' => ['Pengaturan Sistem', 'Kelola pengaturan dan fungsi administratif sensitif'],
        ];

        return Permission::where('guard_name', 'web')->orderBy('name')->get()->map(fn (Permission $permission) => [
            'group' => $labels[$permission->name][0] ?? 'Pengaturan Sistem',
            'name' => $permission->name,
            'label' => $labels[$permission->name][1] ?? str($permission->name)->replace('-', ' ')->ucfirst()->toString(),
            'important' => in_array($permission->name, ['manage-users', 'manage-settings', 'approve-head-submission', 'review-division-submission'], true),
        ])->groupBy('group')->mapWithKeys(fn ($rows) => [$rows->firstOrFail()['group'] => $rows->map(fn ($row) => [
            'name' => $row['name'], 'label' => $row['label'], 'important' => $row['important'],
        ])]);
    }
}
