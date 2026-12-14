<?php

namespace App\Actions\Submissions;

use App\Models\SubmissionContactSetting;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\Submissions\SubmissionWhatsApp;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class SaveSubmissionSettingsAction
{
    /** @param array<string,mixed> $data */
    public function execute(User $actor, array $data): void
    {
        DB::transaction(function () use ($actor, $data): void {
            $actor = $actor->fresh();
            abort_unless($actor instanceof User && SubmissionContactSetting::canManage($actor), 403);
            $data = Validator::make($data, [
                'operation' => ['required', 'in:contact'], 'recipient_name' => ['required', 'string', 'max:150'],
                'phone' => ['required', 'string', 'max:40'], 'default_message' => ['required', 'string', 'max:1000'],
                'is_active' => ['required', 'boolean'], 'contact_source' => ['prohibited'], 'recipient_id' => ['prohibited'],
            ])->validate();
            $phone = app(SubmissionWhatsApp::class)->normalize($data['phone']);
            if (! $phone) {
                throw ValidationException::withMessages(['phone' => 'Isi nomor WhatsApp yang valid, misalnya 08… atau +62….']);
            }
            $contact = SubmissionContactSetting::firstOrNew(['key' => 'submission']);
            $contact->fill(['recipient_name' => $data['recipient_name'], 'phone' => $phone, 'default_message' => $data['default_message'], 'is_active' => (bool) $data['is_active'], 'updated_by' => $actor->id]);
            if (! $contact->isDirty()) {
                return;
            }
            $contact->save();
            app(AuditRecorder::class)->record('SUBMISSION_CONTACT_SAVED', $actor, $contact);
        });
    }
}
