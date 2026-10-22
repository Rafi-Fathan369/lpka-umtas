<?php

namespace App\Services\Submissions;

use App\Enums\ActivitySubmitterType;
use App\Enums\ServiceFormProfile;
use App\Models\ServiceType;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SubmissionProfileRules
{
    public function assertLpjRequirements(ServiceType $service, bool $ready = true): void
    {
        if (! in_array($service->form_profile, [ServiceFormProfile::LPJ, ServiceFormProfile::CORRESPONDENCE], true)) {
            return;
        }
        $requirements = $service->requirements()->get();
        if ((! $ready && $requirements->isEmpty()) || ($requirements->count() === 1 && $requirements->first()->is_required
            && $requirements->first()->allowed_extensions === ['pdf'] && (float) $requirements->first()->max_size_mb <= 20 && (float) $requirements->first()->max_size_mb > 0)) {
            return;
        }
        throw ValidationException::withMessages(['service_type_id' => 'Profil ini harus memiliki tepat satu dokumen wajib PDF, maksimal 20 MB.']);
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function metadata(ServiceFormProfile $profile, array $data, ?User $actor, bool $complete, bool $proposalV5 = false): array
    {
        if ($profile === ServiceFormProfile::CORRESPONDENCE) {
            throw ValidationException::withMessages(['service_type_id' => 'Gunakan formulir Kirim Surat untuk layanan persuratan.']);
        }
        $special = $profile !== ServiceFormProfile::STANDARD;
        if ($special && ! $actor) {
            throw ValidationException::withMessages(['service_type_id' => 'Layanan ini memerlukan akun mahasiswa.']);
        }
        $input = array_intersect_key($data, array_flip(['activity_date', 'ormawa_id', 'submitter_type', 'submitter_label']));
        if ($proposalV5 && $profile === ServiceFormProfile::STANDARD) {
            abort_unless($actor instanceof User, 403);

            return app(ProposalApplicant::class)->metadata($actor, $data, $complete);
        }
        if (! $special) {
            Validator::make($input, array_fill_keys(array_keys($input), ['prohibited']))->validate();

            return [];
        }
        if ($profile === ServiceFormProfile::ORMAWA_SK) {
            Validator::make($input, ['activity_date' => ['prohibited'], 'submitter_type' => ['prohibited'], 'submitter_label' => ['prohibited']])->validate();
            $input['submitter_type'] = ActivitySubmitterType::MAHASISWA->value;
        } else {
            $input['submitter_type'] ??= ActivitySubmitterType::MAHASISWA->value;
        }
        if ($input['submitter_type'] === ActivitySubmitterType::MAHASISWA->value) {
            $input['submitter_label'] = $actor->name;
        }
        $rules = [
            'ormawa_id' => [Rule::requiredIf($complete && $profile === ServiceFormProfile::ORMAWA_SK), 'nullable', 'integer', Rule::exists('ormawas', 'id')->where('is_active', true)],
            'submitter_type' => ['required', Rule::enum(ActivitySubmitterType::class)],
            'submitter_label' => [Rule::requiredIf($complete), 'nullable', 'string', 'max:255'],
        ];
        if ($profile === ServiceFormProfile::LPJ) {
            $rules['activity_date'] = [Rule::requiredIf($complete), 'nullable', 'date_format:Y-m-d'];
        }

        return Validator::make($input, $rules, ['required' => ':attribute wajib diisi sebelum dikirim.', 'exists' => 'ORMAWA yang dipilih harus aktif.', 'date_format' => 'Tanggal kegiatan harus berupa tanggal yang valid.'])->validate();
    }

    public function validateSending(Submission $submission): void
    {
        $data = $submission->only(['activity_date', 'ormawa_id', 'submitter_type', 'submitter_label']);
        $data['activity_date'] = $submission->activity_date?->format('Y-m-d');
        if ($submission->getAttribute('proposal_v5')) {
            $data += $submission->only(['planned_end_date', 'activity_location', 'proposer_category', 'proposer_name']);
        }
        if ($submission->form_profile === ServiceFormProfile::ORMAWA_SK) {
            unset($data['activity_date'], $data['submitter_type'], $data['submitter_label']);
        }
        $this->metadata($submission->form_profile, $data, $submission->user, true, (bool) $submission->getAttribute('proposal_v5'));
        if ($submission->form_profile !== ServiceFormProfile::STANDARD && ! filled($submission->title)) {
            throw ValidationException::withMessages(['title' => 'Nama kegiatan atau judul pengajuan wajib diisi.']);
        }
    }
}
