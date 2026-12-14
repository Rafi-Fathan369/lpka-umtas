<?php

namespace App\Services\Correspondence;

use App\Enums\LetterSenderOrigin;
use App\Models\Ormawa;
use App\Models\ServiceType;
use App\Services\Submissions\SubmissionProfileRules;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CorrespondenceIntake
{
    public function service(bool $lock = false): ?ServiceType
    {
        $query = ServiceType::publiclyAvailable()->internal()->where('form_profile', 'CORRESPONDENCE')->where('allow_guest', true)->where('is_confidential', false)->orderBy('id')->limit(2);
        if ($lock) {
            $query->lockForUpdate();
        }
        $records = $query->get();
        if ($records->count() !== 1) {
            return null;
        }
        $service = $records->sole();
        try {
            app(SubmissionProfileRules::class)->assertLpjRequirements($service);
        } catch (ValidationException) {
            return null;
        }

        return $service->workflowSteps()->exists() ? null : $service;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['sender_name' => ['required', 'string', 'max:255'], 'nim' => ['nullable', 'string', 'max:50'], 'sender_origin' => ['required', Rule::enum(LetterSenderOrigin::class)],
            'organization_name' => ['nullable', 'required_without:ormawa_id', 'string', 'max:255'], 'ormawa_id' => ['nullable', 'prohibited_unless:sender_origin,ORMAWA', 'integer', Rule::exists('ormawas', 'id')->where('is_active', true)],
            'email' => ['nullable', 'required_without:phone', 'email', 'max:255'], 'phone' => ['nullable', 'required_without:email', 'string', 'max:30', 'regex:/^\+?(?=(?:[^0-9]*[0-9]){8,15}[^0-9]*$)[0-9][0-9 ()-]{6,28}[0-9]$/D'],
            'subject' => ['required', 'string', 'max:255'], 'note' => ['nullable', 'string', 'max:10000']];
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function validate(array $data): array
    {
        $validated = Validator::make($data, $this->rules(), ['required' => ':attribute wajib diisi.', 'required_without' => ':attribute diperlukan jika pilihan alternatif kosong.', 'exists' => 'ORMAWA tidak tersedia atau tidak aktif.', 'email' => 'Email tidak valid.', 'phone.regex' => 'Nomor HP tidak valid.'])->validate();
        if (isset($validated['ormawa_id'])) {
            $validated['organization_name'] = Ormawa::active()->whereKey($validated['ormawa_id'])->firstOrFail()->name;
        }

        return $validated;
    }
}
