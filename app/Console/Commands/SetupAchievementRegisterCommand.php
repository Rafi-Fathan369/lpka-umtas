<?php

namespace App\Console\Commands;

use App\Models\Achievement;
use App\Models\ServiceType;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use Database\Seeders\AchievementOptionSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SetupAchievementRegisterCommand extends Command
{
    protected $signature = 'lpka:achievements-setup {--actor= : ID Super Admin aktif yang mengotorisasi pengaturan}';

    protected $description = 'Isi master prestasi tanpa menimpa edit dan hubungkan PREST PMB ke pencatatan internal; URL lama tetap disimpan.';

    public function handle(): int
    {
        $actor = User::find((int) $this->option('actor'));
        if (! $actor || ! Gate::forUser($actor)->allows('masters', Achievement::class)) {
            $this->error('Super Admin aktif dan terverifikasi diperlukan.');

            return self::FAILURE;
        }

        return DB::transaction(function () use ($actor): int {
            $matches = ServiceType::where('code', 'PREST')->lockForUpdate()->get();
            $service = $matches->count() === 1 ? $matches->sole() : null;
            if ($service === null || $service->division?->code !== 'PMB' || $service->is_confidential) {
                $this->error('PREST PMB nonrahasia harus teridentifikasi secara unik. Tidak ada perubahan diterapkan.');

                return self::FAILURE;
            }
            (new AchievementOptionSeeder)->run();
            if (! $service->getAttribute('achievement_register_enabled')) {
                $service->newQuery()->whereKey($service->id)->toBase()->update(['achievement_register_enabled' => true]);
                app(AuditRecorder::class)->record('ACHIEVEMENT_MASTER_SAVED', $actor, $service, metadata: ['is_active' => $service->is_active]);
            }
            $this->info('Master prestasi tersedia. Navigasi PREST terhubung ke Prestasi Mandiri; URL, status layanan, workflow, dan data lama dipertahankan.');

            return self::SUCCESS;
        });
    }
}
