<?php

namespace App\Console\Commands;

use App\Actions\Services\SetupRevisionV2ServicesAction;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class SetupRevisionV2ServicesCommand extends Command
{
    protected $signature = 'lpka:services-setup-v2 {--actor= : Authorized Super Admin user ID} {--lpj-division=} {--lpj-workflow=} {--sk-division=} {--sk-workflow=} {--sk-requirement=} {--correspondence-division=} {--correspondence-institution}';

    protected $description = 'Idempotently configure approved V2 services without replacing existing administrator choices';

    public function handle(SetupRevisionV2ServicesAction $action): int
    {
        $actor = User::find($this->option('actor'));
        if (! $actor || ! $actor->canAccessApplication() || ! $actor->hasVerifiedEmail() || ! $actor->hasRole('super_admin') || ! $actor->can('manage-services') || $actor->hasAnyRole(['mahasiswa', 'kepala_bagian'])) {
            $this->error('Pilih akun Super Admin aktif, terverifikasi, dan berwenang.');

            return self::FAILURE;
        }
        Auth::setUser($actor);
        try {
            $configuration = [];
            foreach (['lpj-division', 'lpj-workflow', 'sk-division', 'sk-workflow', 'sk-requirement', 'correspondence-division'] as $key) {
                $configuration[str_replace('-', '_', $key)] = $this->option($key);
            }
            $configuration['correspondence_institution'] = (bool) $this->option('correspondence-institution');
            foreach ($action->execute($actor, $configuration) as $message) {
                $this->line($message);
            }

            return self::SUCCESS;
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $messages) {
                $this->error(implode(' ', $messages));
            }

            return self::FAILURE;
        } finally {
            Auth::forgetUser();
        }
    }
}
