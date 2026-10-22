<?php

namespace App\Actions\Services;

use App\Enums\ServiceFormProfile;
use App\Enums\ServiceSubmissionMethod;
use App\Models\Division;
use App\Models\ServiceType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SetupRevisionV2ServicesAction
{
    public const PRESTASI_URL = 'https://docs.google.com/forms/d/e/1FAIpQLSei6hfulQGRBz4GstvPpdnngGIaMJ5d48oUYEvT4cluh3CfSQ/viewform?usp=sharing&ouid=109741266728685838338';

    /** @param array<string, mixed> $configuration
     * @return list<string>
     */
    public function execute(User $actor, array $configuration, ?string $only = null): array
    {
        abort_unless($only === null || in_array($only, ['lpj', 'sk', 'correspondence'], true), 404);
        $actor = $actor->fresh();
        abort_unless($actor instanceof User && $actor->hasVerifiedEmail(), 403);
        Gate::forUser($actor)->authorize('create', ServiceType::class);
        abort_if($actor->hasAnyRole(['mahasiswa', 'kepala_bagian']), 403);
        $rules = [];
        foreach (['lpj', 'sk', 'correspondence'] as $key) {
            $rules[$key.'_division'] = ['nullable', 'string', Rule::exists('divisions', 'code')->where('is_active', true)];
        }
        foreach (['lpj', 'sk'] as $key) {
            $rules[$key.'_workflow'] = ['nullable', 'required_with:'.$key.'_division', Rule::in(['division', 'head'])];
        }
        $rules['sk_requirement'] = ['nullable', 'required_with:sk_division', 'string', 'max:255'];
        $rules['correspondence_institution'] = ['sometimes', 'boolean'];
        if ($only !== null) {
            $rules[$only.'_division'][] = Rule::requiredIf($only !== 'correspondence' || ! ($configuration['correspondence_institution'] ?? false));
            if ($only !== 'correspondence') {
                $rules[$only.'_workflow'][] = 'required';
            } else {
                $rules['correspondence_division'][] = Rule::prohibitedIf((bool) ($configuration['correspondence_institution'] ?? false));
            }
            if ($only === 'sk') {
                $rules['sk_requirement'][] = 'required';
            }
        }
        Validator::make($configuration, $rules)->validate();

        return DB::transaction(function () use ($configuration, $only): array {
            $messages = [];
            if ($only === null) {
                $legacy = ServiceType::where('code', 'PINJAM')->lockForUpdate()->first();
                if ($legacy) {
                    if ($legacy->form_profile !== ServiceFormProfile::STANDARD || ServiceType::where('name', $legacy->name)->whereKeyNot($legacy->id)->exists()) {
                        throw ValidationException::withMessages(['service' => 'Layanan peminjaman ambigu; periksa record sebelum menonaktifkan.']);
                    }
                    if ($legacy->is_active) {
                        $legacy->update(['is_active' => false]);
                    }
                    $messages[] = 'PINJAM dinonaktifkan; seluruh riwayat dipertahankan.';
                }
                $prestasi = ServiceType::where('code', 'PREST')->lockForUpdate()->first();
                if ($prestasi) {
                    if ($prestasi->form_profile !== ServiceFormProfile::STANDARD || ServiceType::where('name', $prestasi->name)->whereKeyNot($prestasi->id)->exists()) {
                        throw ValidationException::withMessages(['service' => 'Layanan prestasi ambigu; periksa record sebelum mengubah jalur.']);
                    }
                    if ($prestasi->acceptsInternalSubmissions() && $prestasi->external_url === null) {
                        $prestasi->update(['submission_method' => ServiceSubmissionMethod::EXTERNAL_LINK, 'external_url' => self::PRESTASI_URL, 'external_cta_label' => 'Isi Formulir Prestasi']);
                    }
                    $messages[] = 'PREST memakai konfigurasi eksternal; konfigurasi eksternal yang sudah ada dipertahankan.';
                }
            }
            foreach (['lpj' => [ServiceFormProfile::LPJ, 'LPJ', 'LPJ / Laporan Kegiatan', 'lpj-laporan-kegiatan'], 'sk' => [ServiceFormProfile::ORMAWA_SK, 'SK_ORMAWA', 'SK Kepengurusan ORMAWA', 'sk-kepengurusan-ormawa'], 'correspondence' => [ServiceFormProfile::CORRESPONDENCE, 'SURAT', 'Kirim Surat', 'kirim-surat']] as $key => [$profile, $code, $name, $slug]) {
                if ($only !== null && $only !== $key) {
                    continue;
                }
                if (ServiceType::where('form_profile', $profile->value)->exists()) {
                    $messages[] = $code.': record yang ada dipertahankan; kelola melalui Manajemen Layanan.';

                    continue;
                }
                $institution = $key === 'correspondence' && ($configuration['correspondence_institution'] ?? false);
                if (empty($configuration[$key.'_division']) && ! $institution) {
                    $messages[] = $code.': memerlukan pilihan bagian'.($key === 'correspondence' ? '.' : ', workflow dan persyaratan institusi.');

                    continue;
                }
                if (ServiceType::where('code', $code)->orWhere('slug', $slug)->exists()) {
                    throw ValidationException::withMessages(['service' => $code.': kode/slug sudah digunakan oleh profil lain.']);
                }
                $division = $institution ? null : Division::active()->where('code', $configuration[$key.'_division'])->firstOrFail();
                $service = ServiceType::create(['division_id' => $division?->id, 'code' => $code, 'slug' => $slug, 'name' => $name, 'form_profile' => $profile, 'is_active' => true, 'allow_guest' => $key === 'correspondence']);
                $service->requirements()->create(['name' => $key === 'sk' ? $configuration['sk_requirement'] : ($key === 'lpj' ? 'Laporan kegiatan' : 'Surat'), 'document_code' => $key === 'sk' ? 'PENGAJUAN_SK' : 'PDF', 'allowed_extensions' => ['pdf'], 'is_required' => true, 'max_size_mb' => 20, 'sort_order' => 1]);
                if ($key !== 'correspondence') {
                    $roles = ['super_admin', 'kepala_bagian'];
                    if ($configuration[$key.'_workflow'] === 'head') {
                        $roles[] = 'kepala_lpka';
                    }
                    foreach ($roles as $order => $role) {
                        $service->workflowSteps()->create(['step_order' => $order + 1, 'role_key' => $role, 'name' => match ($role) {
                            'super_admin' => 'Verifikasi administrasi', 'kepala_bagian' => 'Peninjauan Kepala Bagian', default => 'Keputusan Kepala LPKA'
                        }, 'is_required' => true]);
                    }
                }
                $messages[] = $code.': dibuat dengan pilihan operator; dapat dikelola melalui Manajemen Layanan.';
            }

            return $messages;
        });
    }
}
