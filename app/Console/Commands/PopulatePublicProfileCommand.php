<?php

namespace App\Console\Commands;

use App\Actions\PublicWebsite\PopulatePublicProfileAction;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class PopulatePublicProfileCommand extends Command
{
    protected $signature = 'lpka:profile-content {--actor= : ID Super Admin yang berwenang}';

    protected $description = 'Isi tiga halaman profil dan empat referensi pengelola dengan konten resmi yang diberikan pemilik proyek.';

    public function handle(PopulatePublicProfileAction $action): int
    {
        $actor = User::find($this->option('actor'));
        if (! $actor instanceof User || ! $actor->is_active || ! $actor->hasVerifiedEmail()) {
            $this->error('Gunakan akun Super Admin aktif, terverifikasi, dan berwenang.');

            return self::FAILURE;
        }
        try {
            $result = $action->execute($actor);
        } catch (ValidationException $exception) {
            $this->error(implode(' ', array_merge(...array_values($exception->errors()))));

            return self::FAILURE;
        }
        $this->info('Profil terisi: '.$result['pages'].' halaman, '.$result['members'].' pengelola; '.$result['changed'].' perubahan. Foto dan akun pengguna tidak diubah.');

        return self::SUCCESS;
    }
}
