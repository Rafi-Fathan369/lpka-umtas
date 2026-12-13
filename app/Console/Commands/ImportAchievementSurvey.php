<?php

namespace App\Console\Commands;

use App\Actions\Achievements\ImportAchievementSurveyAction;
use App\Models\User;
use Illuminate\Console\Command;

class ImportAchievementSurvey extends Command
{
    protected $signature = 'achievements:import-survey {file} {--actor= : ID Super Admin} {--apply : Simpan; tanpa opsi ini hanya pratinjau}';

    protected $description = 'Impor kuesioner prestasi secara idempoten sebagai data belum terverifikasi';

    public function handle(ImportAchievementSurveyAction $action): int
    {
        $actor = User::findOrFail($this->option('actor'));
        $result = $action->execute($actor, $this->argument('file'), (bool) $this->option('apply'));
        $this->table(array_keys($result), [array_values($result)]);
        $this->info($this->option('apply') ? 'Impor tersimpan. Tidak ada verifikasi otomatis.' : 'Pratinjau saja; tidak ada perubahan data.');

        return self::SUCCESS;
    }
}
