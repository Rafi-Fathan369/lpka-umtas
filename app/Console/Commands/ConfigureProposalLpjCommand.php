<?php

namespace App\Console\Commands;

use App\Actions\Services\ConfigureProposalLpjAction;
use App\Models\ServiceType;
use App\Models\User;
use Illuminate\Console\Command;

class ConfigureProposalLpjCommand extends Command
{
    protected $signature = 'lpka:proposal-lpj-setup {proposal : Explicit Proposal Kegiatan service ID} {--actor= : Authorized Super Admin ID} {--days=7} {--lpj= : Existing ready LPJ service; otherwise create using proposal workflow}';

    protected $description = 'Enable prospective Proposal–LPJ follow-up without updating historical submissions';

    public function handle(ConfigureProposalLpjAction $action): int
    {
        $lpj = $action->execute(ServiceType::findOrFail((int) $this->argument('proposal')), User::findOrFail((int) $this->option('actor')), (int) $this->option('days'), $this->option('lpj') ? (int) $this->option('lpj') : null);
        $this->info('Proposal–LPJ aktif untuk pengajuan baru. Layanan LPJ: '.$lpj->id.'. Pengajuan historis tetap dipertahankan.');

        return self::SUCCESS;
    }
}
