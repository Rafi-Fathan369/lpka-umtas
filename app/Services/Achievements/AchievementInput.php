<?php

namespace App\Services\Achievements;

use App\Models\Achievement;
use App\Models\AchievementOption;
use App\Models\User;
use App\Rules\SafeExternalServiceUrl;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AchievementInput
{
    public const GROUPS = ['level', 'category', 'rank', 'participation', 'format'];

    public const CONTENT = ['competition', 'field', 'organizer', 'level_id', 'category_id', 'rank_id', 'participation_id', 'format_id', 'university_count', 'year', 'activity_date', 'certificate_date', 'competition_url', 'certificate_url', 'photo_url', 'invitation_url', 'notes', 'award_subtype'];

    public static function nim(string $value): string
    {
        return strtoupper(preg_replace('/\s+/u', '', trim($value)) ?? '');
    }

    /** @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function validate(array $input, User $actor, ?Achievement $achievement = null): array
    {
        if (is_string($input['entry_token'] ?? null)) {
            $input['entry_token'] = strtolower($input['entry_token']);
        }
        foreach (is_array($input['advisers'] ?? null) ? $input['advisers'] : [] as $index => $adviser) {
            if (is_array($adviser) && is_string($adviser['key'] ?? null)) {
                $input['advisers'][$index]['key'] = strtolower($adviser['key']);
            }
        }
        foreach (is_array($input['participants'] ?? null) ? $input['participants'] : [] as $index => $participant) {
            if (is_array($participant) && is_string($participant['nim'] ?? null)) {
                $input['participants'][$index]['nim'] = self::nim($participant['nim']);
            }
        }
        $rules = [
            'entry_token' => ['required', 'uuid'], 'revision' => ['nullable', 'integer', 'min:1'],
            'competition' => ['required', 'string', 'max:255'], 'field' => ['required', 'string', 'max:255'], 'organizer' => ['required', 'string', 'max:255'],
            'university_count' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'year' => ['required', 'integer', 'min:1900', 'max:'.now()->year],
            'activity_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'], 'certificate_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'award_subtype' => ['nullable', 'string', 'max:160'],
            'owner_id' => ['nullable', 'integer', 'min:1'], 'confirm_owner' => ['sometimes', 'accepted'],
            'participants' => ['required', 'array', 'min:1', 'max:50'],
            'participants.*.nim' => ['required', 'string', 'max:60', 'regex:/^[A-Z0-9.\/-]+$/', 'distinct:strict'],
            'participants.*.name' => ['required', 'string', 'max:160'], 'participants.*.study_program' => ['required', 'string', 'max:160'],
            'advisers' => ['nullable', 'array', 'max:10'], 'advisers.*.key' => ['required', 'uuid', 'distinct:strict'],
            'advisers.*.identifier' => ['nullable', 'string', 'max:60'], 'advisers.*.name' => ['required', 'string', 'max:160'],
            'advisers.*.assignment_url' => ['nullable', 'string', 'max:2048', new SafeExternalServiceUrl],
            'advisers.*.file' => ['nullable', 'file', 'max:20480'],
        ];
        foreach (['competition', 'certificate', 'photo', 'invitation'] as $kind) {
            $rules[$kind.'_url'] = ['nullable', 'string', 'max:2048', new SafeExternalServiceUrl];
        }
        foreach (['certificate', 'photo', 'invitation'] as $slot) {
            $rules[$slot.'_file'] = ['nullable', 'file', 'max:20480'];
        }
        foreach (self::GROUPS as $group) {
            $rules[$group.'_id'] = ['required', 'integer', Rule::exists('achievement_options', 'id')->where('group', $group)->where(fn ($query) => $query->where('is_active', true)->when($achievement !== null, fn ($q) => $q->orWhere('id', $achievement->getAttribute($group.'_id'))))];
        }
        $data = Validator::make($input, $rules, ['participants.*.nim.distinct' => 'NIM anggota tidak boleh berulang dalam satu prestasi.'])->validate();
        foreach (self::GROUPS as $group) {
            if (AchievementOption::whereKey($data[$group.'_id'])->where('code', 'IMPORT_UNSPECIFIED')->exists()) {
                throw ValidationException::withMessages([$group.'_id' => 'Lengkapi pilihan berdasarkan bukti prestasi sebelum menyimpan.']);
            }
        }
        $rank = AchievementOption::whereKey($data['rank_id'])->firstOrFail();
        if ($rank->code === 'APPRECIATION' && blank($data['award_subtype'] ?? null)) {
            throw ValidationException::withMessages(['award_subtype' => 'Tuliskan capaian asli, misalnya Juara Umum atau Penghargaan Tambahan.']);
        }
        $data['award_subtype'] = $rank->code === 'APPRECIATION' ? $data['award_subtype'] : null;
        if (empty($data['certificate_file']) && empty($data['certificate_url']) && ! $achievement?->files()->where('slot', 'certificate')->where('is_current', true)->exists()) {
            throw ValidationException::withMessages(['certificate_file' => 'Sertifikat wajib tersedia berupa file atau tautan HTTPS.']);
        }
        if ($achievement !== null && (! isset($data['revision']) || (int) $data['revision'] !== $achievement->revision)) {
            throw ValidationException::withMessages(['revision' => 'Data sudah berubah. Muat ulang sebelum menyimpan.']);
        }
        if (! empty($data['activity_date']) && (int) substr($data['activity_date'], 0, 4) !== (int) $data['year']) {
            throw ValidationException::withMessages(['activity_date' => 'Tahun dan tanggal kegiatan harus sesuai.']);
        }
        $participation = AchievementOption::whereKey($data['participation_id'])->firstOrFail();
        if ($participation->classification === 'INDIVIDUAL' && count($data['participants']) !== 1) {
            throw ValidationException::withMessages(['participants' => 'Prestasi individu hanya memiliki satu peserta.']);
        }
        if ($participation->classification === 'GROUP' && count($data['participants']) < 2) {
            throw ValidationException::withMessages(['participants' => 'Tambahkan minimal dua anggota untuk prestasi kelompok.']);
        }
        if (app(AchievementAccess::class)->role($actor) === 'student') {
            $ownNim = self::nim($actor->nim ?? '');
            if ($ownNim === '' || blank($actor->study_program)) {
                throw ValidationException::withMessages(['participants' => 'Lengkapi NIM dan program studi pada profil terlebih dahulu.']);
            }
            if (! in_array($ownNim, array_column($data['participants'], 'nim'), true)) {
                throw ValidationException::withMessages(['participants' => 'Pemilik akun wajib tercatat sebagai peserta sesuai NIM profil.']);
            }
            foreach ($data['participants'] as &$participant) {
                if ($participant['nim'] === $ownNim) {
                    $participant['name'] = $actor->name;
                    $participant['study_program'] = $actor->study_program;
                }
            }
            unset($participant);
            if ($achievement?->survey_imported) {
                if (! $achievement->participants()->where('user_id', $actor->id)->where('nim', $ownNim)->exists()) {
                    throw ValidationException::withMessages(['participants' => 'NIM profil harus sesuai peserta yang telah ditautkan admin ke akun Anda. Hubungi admin untuk koreksi identitas.']);
                }
                // A member may complete a shared imported claim, but may not
                // remove or rewrite the other participants' identities.
                foreach ($achievement->participants as $member) {
                    if ($member->user_id === $actor->id) {
                        continue;
                    }
                    $submitted = null;
                    foreach ($data['participants'] as $candidate) {
                        if ($candidate['nim'] === $member->nim) {
                            $submitted = $candidate;
                            break;
                        }
                    }
                    if (! $submitted || $submitted['name'] !== $member->name || $submitted['study_program'] !== $member->study_program) {
                        throw ValidationException::withMessages(['participants' => 'Identitas anggota lain pada data impor harus dipertahankan. Hubungi admin untuk koreksi identitas.']);
                    }
                }
                $data['owner_id'] = $achievement->owner_id;
            } else {
                $data['owner_id'] = $actor->id;
            }
        } elseif (! empty($data['owner_id'])) {
            $owner = User::whereKey($data['owner_id'])->first();
            if (! $owner || ! $owner->canAccessApplication() || ! $owner->hasVerifiedEmail() || ! $owner->hasRole('mahasiswa') || $owner->roles()->count() !== 1
                || blank($owner->nim) || ! in_array(self::nim($owner->nim), array_column($data['participants'], 'nim'), true)
                || (empty($data['confirm_owner']) && $achievement?->owner_id !== $owner->id)) {
                throw ValidationException::withMessages(['owner_id' => 'Pilih akun mahasiswa aktif terverifikasi, cocokkan NIM peserta, lalu konfirmasikan penautannya.']);
            }
        }
        // An existing ownership link cannot be silently reassigned through a content edit.
        if ($achievement?->owner_id && (int) ($data['owner_id'] ?? 0) !== $achievement->owner_id) {
            throw ValidationException::withMessages(['owner_id' => 'Pemilik akun yang telah ditautkan harus dipertahankan.']);
        }

        // A matching NIM alone never grants account access. Only the authenticated
        // owner and previously confirmed staff links survive a content edit.
        $links = $achievement?->participants()->whereNotNull('user_id')->pluck('user_id', 'nim')->all() ?? [];
        $owner = ! empty($data['owner_id']) ? User::whereKey($data['owner_id'])->first() : null;
        foreach ($data['participants'] as &$participant) {
            $participant['user_id'] = $links[$participant['nim']] ?? null;
            if ($owner && self::nim($owner->nim ?? '') === $participant['nim']) {
                $participant['user_id'] = $owner->id;
            }
        }
        unset($participant);
        $linked = array_values(array_filter(array_column($data['participants'], 'user_id'), fn ($id) => $id !== null));
        if (count($linked) !== count(array_unique($linked))) {
            throw ValidationException::withMessages(['participants' => 'Satu akun mahasiswa hanya boleh ditautkan sekali pada satu prestasi. Periksa kembali NIM anggota.']);
        }

        return $data;
    }
}
