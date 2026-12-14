<?php

namespace App\Services\PublicWebsite;

use App\Models\ServiceType;
use App\Models\ServiceWorkflowStep;
use App\Services\Submissions\SubmissionProfileRules;
use Illuminate\Validation\ValidationException;

class ServiceIntakeAvailability
{
    public function ready(ServiceType $service): bool
    {
        return $service->isAvailable() && $this->configurationIssues($service) === [];
    }

    /** Configuration checks do not depend on active state, so activation uses the same rules as intake.
     * @return list<string>
     */
    public function configurationIssues(ServiceType $service): array
    {
        if ($service->usesAchievementRegister()) {
            return [];
        }
        if (! $service->acceptsInternalSubmissions()) {
            return $service->externalSubmissionUrl() === null ? ['Masukkan URL formulir eksternal HTTPS yang valid.'] : [];
        }
        $issues = [];
        $service->loadMissing(['requirements', 'workflowSteps']);
        try {
            app(SubmissionProfileRules::class)->assertLpjRequirements($service);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $messages) {
                array_push($issues, ...$messages);
            }
        }
        if ($service->form_profile->value === 'CORRESPONDENCE') {
            if (! $service->allow_guest || $service->is_confidential || $service->workflowSteps->isNotEmpty()) {
                $issues[] = 'Profil persuratan internal menggunakan akses tamu, tidak rahasia, dan tanpa workflow approval.';
            }
            if (ServiceType::available()->where('form_profile', 'CORRESPONDENCE')->where('submission_method', 'INTERNAL')->whereKeyNot($service->id)->exists()) {
                $issues[] = 'Layanan Kirim Surat lain masih tersedia.';
            }

            return $issues;
        }
        if ($service->workflowSteps->isEmpty()) {
            $issues[] = 'Lengkapi tahapan persetujuan sebelum mengaktifkan layanan internal.';
        }
        foreach ($service->workflowSteps as $step) {
            if (! in_array($step->role_key, ServiceWorkflowStep::ROLES, true) || $step->step_order < 1) {
                $issues[] = 'Periksa urutan dan role pemeriksa pada workflow internal.';
            }
            if ($step->role_key === 'kepala_bagian' && $service->division_id === null) {
                $issues[] = 'Tetapkan bagian penanggung jawab untuk tahap Kepala Bagian.';
            }
            if ($service->is_confidential && $step->role_key !== 'kepala_bagian') {
                $issues[] = 'Layanan rahasia hanya dapat diperiksa Kepala Bagian penanggung jawab.';
            }
        }
        if ($service->form_profile->value === 'ORMAWA_SK' && $service->requirements->where('is_required', true)->isEmpty()) {
            $issues[] = 'Tetapkan dokumen pemohon SK yang diwajibkan institusi.';
        }

        return array_values(array_unique($issues));
    }

    /** @return list<string> */
    public function missing(ServiceType $service): array
    {
        $missing = [];
        if ($service->archived_at) {
            $missing[] = 'Layanan diarsipkan.';
        }
        if (! $service->is_active) {
            $missing[] = 'Layanan nonaktif.';
        }
        if ($service->division_id !== null && ! $service->division?->is_active) {
            $missing[] = 'Bagian penanggung jawab nonaktif.';
        }
        if (! $service->is_public) {
            $missing[] = 'Tidak ditampilkan di katalog publik.';
        }
        if (blank($service->publicDescription())) {
            $missing[] = 'Lengkapi deskripsi resmi layanan.';
        }

        return array_merge($this->configurationIssues($service), $missing);
    }
}
