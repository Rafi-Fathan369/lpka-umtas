<?php

namespace App\Services\PublicWebsite;

use App\Enums\ServiceFormProfile;
use App\Models\ServiceType;
use App\Services\Submissions\SubmissionProfileRules;
use Illuminate\Validation\ValidationException;

class ServiceIntakeAvailability
{
    public function ready(ServiceType $service): bool
    {
        if (! $service->isAvailable()) {
            return false;
        }
        if ($service->usesAchievementRegister()) {
            return true;
        }
        if (! $service->acceptsInternalSubmissions()) {
            return $service->externalSubmissionUrl() !== null;
        }
        $service->loadMissing(['requirements', 'workflowSteps']);
        try {
            app(SubmissionProfileRules::class)->assertLpjRequirements($service);
        } catch (ValidationException) {
            return false;
        }
        if ($service->form_profile === ServiceFormProfile::CORRESPONDENCE) {
            return $service->allow_guest && ! $service->is_confidential && $service->workflowSteps->isEmpty()
                && ! ServiceType::available()->where('form_profile', 'CORRESPONDENCE')->whereKeyNot($service->id)->exists();
        }

        if ($service->form_profile === ServiceFormProfile::ORMAWA_SK && $service->requirements->where('is_required', true)->isEmpty()) {
            return false;
        }

        return $service->workflowSteps->isNotEmpty();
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
        if (blank($service->description) || preg_match('/^\s*Konfigurasi awal layanan\b/iu', $service->description ?? '')) {
            $missing[] = 'Lengkapi deskripsi resmi; teks sementara belum layak dipublikasikan.';
        }
        if (! $service->acceptsInternalSubmissions()) {
            if ($service->externalSubmissionUrl() === null) {
                $missing[] = 'URL eksternal HTTPS yang aman diperlukan.';
            }

            return $missing;
        }
        $service->loadMissing(['requirements', 'workflowSteps']);
        try {
            app(SubmissionProfileRules::class)->assertLpjRequirements($service);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $messages) {
                foreach ($messages as $message) {
                    $missing[] = $message;
                }
            }
        }
        if ($service->form_profile === ServiceFormProfile::CORRESPONDENCE) {
            if (! $service->allow_guest) {
                $missing[] = 'Kirim Surat memerlukan akses tamu.';
            }
            if ($service->is_confidential) {
                $missing[] = 'Kirim Surat memakai jalur persuratan nonrahasia; ubah pengaturan kerahasiaannya.';
            }
            if ($service->workflowSteps->isNotEmpty()) {
                $missing[] = 'Kirim Surat memakai klasifikasi dan disposisi, tanpa tahap persetujuan layanan.';
            }
            if (ServiceType::available()->where('form_profile', 'CORRESPONDENCE')->whereKeyNot($service->id)->exists()) {
                $missing[] = 'Layanan Kirim Surat lain masih tersedia. Nonaktifkan layanan tersebut sebelum aktivasi.';
            }
        }
        if ($service->form_profile !== ServiceFormProfile::CORRESPONDENCE && $service->workflowSteps->isEmpty()) {
            $missing[] = 'Tetapkan tahap dan kewenangan keputusan sesuai kebijakan institusi.';
        }
        if ($service->form_profile === ServiceFormProfile::ORMAWA_SK && $service->requirements->where('is_required', true)->isEmpty()) {
            $missing[] = 'Tetapkan dokumen pemohon SK yang diwajibkan institusi.';
        }

        return array_values(array_unique($missing));
    }
}
