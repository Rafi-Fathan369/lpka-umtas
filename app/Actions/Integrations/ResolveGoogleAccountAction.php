<?php

namespace App\Actions\Integrations;

use App\DTOs\Integrations\GoogleIdentity;
use App\Models\ExternalIdentity;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ResolveGoogleAccountAction
{
    /** @return array{user: User, requires_link: bool} */
    public function execute(#[\SensitiveParameter] GoogleIdentity $identity): array
    {
        return DB::transaction(function () use ($identity): array {
            $mapping = ExternalIdentity::where('identity_key', ExternalIdentity::keyFor('google', $identity->subject))->lockForUpdate()->first();
            if ($mapping) {
                abort_unless($mapping->provider === 'google' && hash_equals($mapping->external_subject, $identity->subject), 409);
                $user = User::whereKey($mapping->user_id)->lockForUpdate()->firstOrFail();
                abort_unless($user->canAccessApplication(), 403);

                return ['user' => $user, 'requires_link' => false];
            }
            // Include retained/deleted identities and normalize comparison on SQLite and MySQL.
            $existing = User::withTrashed()->whereRaw('LOWER(email) = ?', [$identity->email])->lockForUpdate()->first();
            if ($existing) {
                abort_unless($existing->canAccessApplication(), 403);

                return ['user' => $existing, 'requires_link' => true];
            }
            $user = User::create(['name' => $identity->name, 'email' => $identity->email, 'password' => Str::random(64)]);
            $user->setAttribute('has_local_password', false);
            $user->setAttribute('email_verified_at', now());
            $user->save();
            $user->assignRole('mahasiswa');
            $this->attach($user, $identity);

            return ['user' => $user, 'requires_link' => false];
        });
    }

    public function link(User $actor, #[\SensitiveParameter] GoogleIdentity $identity): void
    {
        DB::transaction(function () use ($actor, $identity): void {
            $user = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            abort_unless($user->canAccessApplication() && hash_equals(Str::lower($user->email), $identity->email), 403);
            $mapping = ExternalIdentity::where('identity_key', ExternalIdentity::keyFor('google', $identity->subject))->lockForUpdate()->first();
            if ($mapping) {
                abort_unless($mapping->provider === 'google' && hash_equals($mapping->external_subject, $identity->subject) && (int) $mapping->user_id === $user->id, 409);

                return;
            }
            // This is self-linking after OAuth, password confirmation and explicit consent.
            $this->attach($user, $identity);
        });
    }

    private function attach(User $user, #[\SensitiveParameter] GoogleIdentity $identity): void
    {
        ExternalIdentity::create(['provider' => 'google', 'external_subject' => $identity->subject, 'user_id' => $user->id, 'created_by' => $user->id]);
        app(AuditRecorder::class)->record('EXTERNAL_IDENTITY_LINKED', $user, $user, $user->division_id);
    }
}
