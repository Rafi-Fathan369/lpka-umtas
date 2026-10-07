<?php

namespace App\Actions\Integrations;

use App\DTOs\Integrations\SsoIdentity;
use App\Models\ExternalIdentity;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class LinkExternalIdentityAction
{
    public function execute(User $actor, User $user, #[\SensitiveParameter] SsoIdentity $identity): ExternalIdentity
    {
        Gate::forUser($actor)->authorize('mapExternalIdentities');
        $identityKey = ExternalIdentity::keyFor($identity->provider, $identity->externalSubject);

        return DB::transaction(function () use ($actor, $user, $identity, $identityKey): ExternalIdentity {
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            abort_unless($user->canAccessApplication(), 403);
            $mapping = ExternalIdentity::where('identity_key', $identityKey)->firstOrCreate([], [
                'provider' => $identity->provider, 'external_subject' => $identity->externalSubject,
                'user_id' => $user->id, 'created_by' => $actor->id,
            ]);
            abort_unless(hash_equals($identity->provider, $mapping->provider)
                && hash_equals($identity->externalSubject, $mapping->external_subject)
                && (int) $mapping->user_id === $user->id, 409, 'Identitas sudah dipetakan.');
            if ($mapping->wasRecentlyCreated) {
                app(AuditRecorder::class)->record('EXTERNAL_IDENTITY_LINKED', $actor, $user, $user->division_id);
            }

            return $mapping;
        });
    }
}
