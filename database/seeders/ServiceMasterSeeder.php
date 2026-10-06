<?php

namespace Database\Seeders;

use App\Models\Division;
use App\Models\ServiceType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ServiceMasterSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $services = [
                ['PMB', 'PROP', 'Proposal Kegiatan', false, false, ['super_admin', 'kepala_bagian', 'kepala_lpka'], [
                    ['PROP', 'Proposal', true, ['pdf', 'docx']],
                    ['RAB', 'RAB', true, ['pdf', 'xlsx']],
                    ['PENGANTAR', 'Surat Pengantar', true, ['pdf']],
                    ['LAMPIRAN', 'Lampiran', false, ['pdf', 'jpg', 'png']],
                ]],
                ['PMB', 'PINJAM', 'Surat Peminjaman', true, false, ['super_admin', 'kepala_bagian'], [
                    ['PERMOHONAN', 'Surat Permohonan', true, ['pdf', 'docx']],
                    ['LAMPIRAN', 'Lampiran', false, ['pdf']],
                ]],
                ['PMB', 'PKM', 'PKM', false, false, ['super_admin', 'kepala_bagian', 'kepala_lpka'], [
                    ['PROP', 'Proposal PKM', true, ['pdf', 'docx']],
                    ['RAB', 'RAB', true, ['pdf', 'xlsx']],
                ]],
                ['PMB', 'PREST', 'Pengajuan Prestasi', false, false, ['super_admin', 'kepala_bagian'], [
                    ['SERTIFIKAT', 'Sertifikat Prestasi', true, ['pdf', 'jpg', 'png']],
                    ['DOKUMENTASI', 'Dokumentasi', false, ['jpg', 'png']],
                ]],
                ['KWI', 'P2MW', 'P2MW', false, false, ['super_admin', 'kepala_bagian', 'kepala_lpka'], [
                    ['PROP', 'Proposal P2MW', true, ['pdf', 'docx']],
                    ['RAB', 'RAB', true, ['pdf', 'xlsx']],
                ]],
                ['KWI', 'INKUB', 'Inkubator Bisnis', false, false, ['super_admin', 'kepala_bagian'], [
                    ['RENCANA', 'Rencana Bisnis', true, ['pdf', 'docx']],
                ]],
                ['KAL', 'KONSEL', 'Konseling', false, true, ['kepala_bagian'], []],
                ['KAL', 'ALUMNI', 'Layanan Alumni', true, false, ['super_admin', 'kepala_bagian'], [
                    ['PENDUKUNG', 'Dokumen Pendukung', false, ['pdf']],
                ]],
            ];

            $stepNames = [
                'super_admin' => 'Verifikasi Administrasi',
                'kepala_bagian' => 'Review Kepala Bagian',
                'kepala_lpka' => 'Persetujuan Kepala LPKA',
            ];

            foreach ($services as [$divisionCode, $code, $name, $guest, $confidential, $roles, $requirements]) {
                $division = Division::where('code', $divisionCode)->firstOrFail();
                $service = ServiceType::firstOrCreate(['code' => $code], [
                    'division_id' => $division->id,
                    'name' => $name,
                    'slug' => Str::slug($name),
                    'description' => 'Konfigurasi awal layanan '.$name.'.',
                    'allow_guest' => $guest,
                    'is_confidential' => $confidential,
                    'is_active' => true,
                ]);

                // Seed defaults only on initial creation; preserve administrator edits and removals.
                if (! $service->wasRecentlyCreated) {
                    continue;
                }

                foreach ($roles as $index => $role) {
                    $service->workflowSteps()->create([
                        'step_order' => $index + 1,
                        'role_key' => $role,
                        'name' => $stepNames[$role],
                        'is_required' => true,
                    ]);
                }

                foreach ($requirements as $index => [$documentCode, $documentName, $required, $extensions]) {
                    $service->requirements()->create([
                        'document_code' => $documentCode,
                        'name' => $documentName,
                        'is_required' => $required,
                        'allowed_extensions' => $extensions,
                        'max_size_mb' => 10,
                        'sort_order' => $index + 1,
                    ]);
                }
            }
        });
    }
}
