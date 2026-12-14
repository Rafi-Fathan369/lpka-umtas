<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\Users\AdminAccountGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Throwable;

class RequestUserPasswordResetAction
{
    public function execute(User $actor, User $subject): void
    {
        $email = DB::transaction(function () use ($actor, $subject): string {
            $subject = app(AdminAccountGuard::class)->lockSubject($actor, $subject->id);
            if (! $subject->is_active) {
                throw ValidationException::withMessages(['account' => 'Aktifkan akun sebelum meminta reset password.']);
            }
            app(AuditRecorder::class)->record('USER_PASSWORD_RESET_REQUESTED', $actor, $subject);

            return $subject->email;
        });
        try {
            $result = Password::broker()->sendResetLink(['email' => $email]);
        } catch (Throwable $exception) {
            Log::warning('ADMIN_PASSWORD_RESET_DELIVERY_FAILED', ['exception_class' => $exception::class]);
            throw ValidationException::withMessages(['account' => 'Tautan belum berhasil dikirim. Periksa konfigurasi email atau coba kembali nanti.']);
        }
        if ($result !== Password::RESET_LINK_SENT) {
            throw ValidationException::withMessages(['account' => 'Permintaan belum dapat diproses. Tunggu sebelum mencoba kembali.']);
        }
    }
}
