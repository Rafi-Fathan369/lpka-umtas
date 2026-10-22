<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\Users\AdminAccountGuard;
use App\Services\Users\UserRetention;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DeleteUserAccountAction
{
    // Returns true when history requires a soft-deleted retained identity.
    public function execute(User $actor, User $subject, string $confirmation): bool
    {
        return DB::transaction(function () use ($actor, $subject, $confirmation): bool {
            $guard = app(AdminAccountGuard::class);
            $locked = $guard->lockSubject($actor, $subject->id);
            Gate::forUser($actor->fresh())->authorize('delete', $locked);
            if ($confirmation !== $locked->name) {
                throw ValidationException::withMessages(['confirm_name' => 'Ketik nama akun persis seperti yang ditampilkan.']);
            }
            $guard->protectLastAdministrator($locked, false, false, false);
            $retained = $actor->is($locked) || app(UserRetention::class)->hasHistory($locked);
            app(AuditRecorder::class)->record($retained ? 'USER_SOFT_DELETED' : 'USER_DELETED', $actor, $locked);
            // Credentials and active sessions are revoked; historical records and bytes stay intact.
            DB::table('sessions')->where('user_id', $locked->id)->delete();
            DB::table('password_reset_tokens')->where('email', $locked->email)->delete();
            if ($retained) {
                $locked->forceFill(['is_active' => false, 'remember_token' => Str::random(60)])->save();
                $locked->delete();
            } else {
                $locked->notifications()->delete();
                $locked->forceDelete();
            }

            return $retained;
        });
    }
}
