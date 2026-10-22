<?php

namespace App\Services\Submissions;

use App\Models\Ormawa;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProposalApplicant
{
    public const CATEGORIES = ['INDIVIDUAL' => 'Individu', 'HIMPUNAN' => 'Himpunan Mahasiswa', 'UKM' => 'UKM', 'BEM' => 'BEM', 'OTHER' => 'Organisasi Lainnya'];

    /** @return list<string> */
    public function missing(User $user): array
    {
        $missing = [];
        foreach (['name' => 'Nama lengkap', 'nim' => 'NIM', 'study_program' => 'Program Studi', 'email' => 'Email', 'phone' => 'Nomor WhatsApp'] as $field => $label) {
            if (blank($user->getAttribute($field)) || ($field === 'email' && ! filter_var($user->email, FILTER_VALIDATE_EMAIL))
                || ($field === 'phone' && ! app(SubmissionWhatsApp::class)->normalize($user->phone))) {
                $missing[] = $label;
            }
        }

        return $missing;
    }

    /** @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    public function metadata(User $actor, array $data, bool $complete): array
    {
        $actor = $actor->fresh() ?? $actor;
        if ($complete && $this->missing($actor) !== []) {
            throw ValidationException::withMessages(['profile' => 'Lengkapi Profil: '.implode(', ', $this->missing($actor)).'.']);
        }
        $keys = ['activity_date', 'planned_end_date', 'activity_location', 'proposer_category', 'proposer_name', 'ormawa_id'];
        $input = array_intersect_key($data, array_flip($keys));
        $validated = Validator::make($input, [
            'activity_date' => [Rule::requiredIf($complete), 'nullable', 'date_format:Y-m-d'],
            'planned_end_date' => [Rule::requiredIf($complete), 'nullable', 'date_format:Y-m-d', Rule::when(filled($input['activity_date'] ?? null), 'after_or_equal:activity_date')],
            'activity_location' => [Rule::requiredIf($complete), 'nullable', 'string', 'max:255'],
            'proposer_category' => [Rule::requiredIf($complete), 'nullable', Rule::in(array_keys(self::CATEGORIES))],
            'proposer_name' => ['nullable', 'string', 'max:255'],
            'ormawa_id' => ['nullable', 'integer', Rule::exists('ormawas', 'id')->where('is_active', true)],
        ], ['required' => ':attribute wajib diisi sebelum mengirim Proposal.', 'after_or_equal' => 'Tanggal selesai rencana tidak boleh sebelum tanggal mulai.'])->validate();
        if (($validated['proposer_category'] ?? null) === 'INDIVIDUAL') {
            $validated['ormawa_id'] = null;
            $validated['proposer_name'] = null;
        } elseif (! empty($validated['ormawa_id'])) {
            $organization = Ormawa::active()->whereKey($validated['ormawa_id'])->firstOrFail();
            $category = $validated['proposer_category'] ?? null;
            // Existing master distinguishes UKM from student institutions, not BEM/Himpunan.
            if (($category === 'UKM' && $organization->category->value !== 'UKM') || (in_array($category, ['HIMPUNAN', 'BEM'], true) && $organization->category->value !== 'LEMBAGA_MAHASISWA')) {
                throw ValidationException::withMessages(['ormawa_id' => 'Kategori organisasi harus sesuai kategori pengusul.']);
            }
            $validated['proposer_name'] = $organization->name;
        } elseif ($complete && blank($validated['proposer_name'] ?? null)) {
            throw ValidationException::withMessages(['proposer_name' => 'Pilih organisasi terdaftar atau isi nama organisasi.']);
        }

        return $validated + ['submitter_type' => 'MAHASISWA', 'submitter_label' => $actor->name];
    }
}
