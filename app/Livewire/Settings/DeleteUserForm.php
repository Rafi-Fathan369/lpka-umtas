<?php

namespace App\Livewire\Settings;

use App\Concerns\PasswordValidationRules;
use App\Livewire\Actions\Logout;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\Users\AdminAccountGuard;
use App\Services\Users\UserRetention;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class DeleteUserForm extends Component
{
    use PasswordValidationRules;

    public string $password = '';

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout): void
    {
        $this->validate([
            'password' => $this->currentPasswordRules(),
        ]);

        $user = Auth::user();
        abort_unless($user instanceof User, 403);
        DB::transaction(function () use ($user): void {
            $guard = app(AdminAccountGuard::class);
            $subject = $guard->lockSelf($user);
            $guard->protectLastAdministrator($subject, false, false, false);
            if (app(UserRetention::class)->hasHistory($subject)) {
                throw ValidationException::withMessages(['account' => 'Akun memiliki riwayat yang harus dipertahankan. Hubungi Super Admin untuk penonaktifan akun.']);
            }
            app(AuditRecorder::class)->record('USER_DELETED', subject: $subject);
            $subject->forceDelete();
        });
        $logout();

        $this->redirect('/', navigate: true);
    }
}
