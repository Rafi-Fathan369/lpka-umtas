<?php

use App\Actions\Achievements\SaveAchievementAction;
use App\Actions\Achievements\TransitionAchievementAction;
use App\Models\Achievement;
use App\Models\AchievementOption;
use App\Models\Division;
use App\Models\User;
use Illuminate\Support\Str;

function achievementActor(string $role, string $code = 'PMB'): User
{
    $division = Division::firstOrCreate(['code' => $code], ['name' => $code, 'slug' => strtolower($code), 'is_active' => true]);
    $user = User::factory()->create(['division_id' => $role === 'kepala_bagian' ? $division->id : null, 'nim' => 'A'.Str::upper(Str::random(9))]);
    $user->forceFill(['study_program' => 'Informatika'])->save();
    $user->assignRole($role);

    return $user;
}

function achievementPayload(?User $owner = null): array
{
    $data = ['entry_token' => (string) Str::uuid(), 'competition' => 'Kompetisi Riset Mahasiswa', 'field' => 'Inovasi', 'organizer' => 'Penyelenggara Pengujian', 'year' => 2024, 'certificate_url' => 'https://example.org/sertifikat', 'participants' => [['nim' => $owner?->nim ?? 'NIM001', 'name' => $owner?->name ?? 'Peserta Historis', 'study_program' => 'Informatika']], 'advisers' => []];
    foreach (['level' => 'NATIONAL', 'category' => 'STEM', 'rank' => 'FIRST', 'participation' => 'INDIVIDUAL', 'format' => 'OFFLINE'] as $group => $code) {
        $data[$group.'_id'] = AchievementOption::where('group', $group)->where('code', $code)->value('id');
    }

    return $data;
}

function achievementSave(User $actor, ?array $data = null): Achievement
{
    return app(SaveAchievementAction::class)->execute($actor, $data ?? achievementPayload($actor->hasRole('mahasiswa') ? $actor : null));
}

function achievementTransition(Achievement $record, User $actor, string $operation, array $extra = []): Achievement
{
    return app(TransitionAchievementAction::class)->execute($record, $actor, $operation, ['revision' => $record->revision, 'confirmed' => 1, 'reason' => 'Catatan pemeriksaan pengujian', ...$extra]);
}
