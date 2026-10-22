<?php

namespace App\Actions\Services;

use App\Enums\ServiceFormProfile;
use App\Models\ServiceType;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ConfigureProposalLpjAction
{
    public function execute(ServiceType $proposal, User $actor, int $days = 7, ?int $lpjId = null): ServiceType
    {
        return DB::transaction(function () use ($proposal, $actor, $days, $lpjId): ServiceType {
            $proposal = ServiceType::whereKey($proposal->id)->lockForUpdate()->firstOrFail();
            abort_unless($actor->canAccessApplication() && $actor->hasVerifiedEmail(), 403);
            Gate::forUser($actor)->authorize('update', $proposal);
            if ($proposal->form_profile !== ServiceFormProfile::STANDARD || ! $proposal->acceptsInternalSubmissions() || $proposal->allow_guest || $proposal->is_confidential || ! $proposal->workflowSteps()->exists()) {
                throw ValidationException::withMessages(['proposal' => 'Pilih layanan Proposal Kegiatan internal untuk mahasiswa dengan workflow yang sudah tersedia.']);
            }
            $lpjId ??= $proposal->lpj_service_type_id;
            if ($lpjId === null) {
                $code = 'LPJ-'.$proposal->code;
                $slug = 'lpj-'.$proposal->slug;
                if (strlen($code) > 255 || strlen($slug) > 255 || ServiceType::where('code', $code)->orWhere('slug', $slug)->exists()) {
                    throw ValidationException::withMessages(['lpj' => 'Kode/slug LPJ sudah digunakan. Pilih layanan LPJ tujuan secara eksplisit.']);
                }
                $lpj = ServiceType::create(['code' => $code, 'slug' => $slug, 'name' => 'LPJ '.mb_substr($proposal->name, 0, 240), 'division_id' => $proposal->division_id,
                    'description' => 'Laporan pertanggungjawaban kegiatan dari proposal yang telah disetujui.', 'form_profile' => ServiceFormProfile::LPJ, 'is_public' => false]);
                $lpj->requirements()->create(['name' => 'Laporan Pertanggungjawaban', 'document_code' => 'LPJ', 'is_required' => true, 'allowed_extensions' => ['pdf'], 'max_size_mb' => 20, 'sort_order' => 1]);
                foreach ($proposal->workflowSteps as $step) {
                    $lpj->workflowSteps()->create($step->only(['step_order', 'role_key', 'name', 'description', 'is_required']));
                }
                $lpjId = $lpj->id;
            }
            $proposal->fill(['proposal_lpj_enabled' => true, 'lpj_service_type_id' => $lpjId, 'lpj_deadline_days' => $days]);
            if ($proposal->isDirty()) {
                $proposal->save();
                app(AuditRecorder::class)->record('PROPOSAL_LPJ_CONFIGURED', $actor, $proposal, $proposal->division_id);
            }

            return ServiceType::findOrFail($lpjId);
        });
    }
}
