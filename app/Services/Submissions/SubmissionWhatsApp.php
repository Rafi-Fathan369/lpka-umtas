<?php

namespace App\Services\Submissions;

use App\Models\ServiceType;
use App\Models\Submission;
use App\Models\SubmissionContactSetting;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class SubmissionWhatsApp
{
    public const DEFAULT_MESSAGE = "Assalamu'alaikum Admin LPKA UMTAS, saya ingin bertanya mengenai layanan di website LPKA.";

    public function activeContact(): ?SubmissionContactSetting
    {
        $contact = SubmissionContactSetting::where('key', 'submission')->where('is_active', true)->first();

        return $contact && $this->normalize($contact->getAttribute('phone')) ? $contact : null;
    }

    public function forPublic(?User $actor, ?ServiceType $service = null): ?string
    {
        $contact = $this->activeContact();
        if (! $contact) {
            return null;
        }
        $message = $contact->getAttribute('default_message') ?: self::DEFAULT_MESSAGE;
        if ($actor && $actor->canAccessApplication()) {
            foreach (['Nama' => $actor->name, 'Prodi' => $actor->study_program] as $label => $value) {
                if (filled($value)) {
                    $message .= "\n".$label.': '.preg_replace('/[\r\n\x00-\x1F\x7F]+/u', ' ', $value);
                }
            }
            if ($service && $service->isAvailable() && $service->is_public && ! $service->is_confidential) {
                $message .= "\nLayanan: ".preg_replace('/[\r\n\x00-\x1F\x7F]+/u', ' ', $service->name);
            }
        }

        return $this->link($contact->getAttribute('phone'), $message);
    }

    public function forSubmission(User $actor, Submission $submission): ?string
    {
        if (! Gate::forUser($actor)->allows('view', $submission) || $submission->confidential()) {
            return null;
        }
        $contact = $this->activeContact();
        if (! $contact) {
            return null;
        }
        if ($actor->hasRole('mahasiswa')) {
            if ($submission->status === 'DRAFT' && ! $submission->files()->exists()) {
                return null;
            }
            $message = "Assalamu'alaikum Admin LPKA UMTAS, saya sudah mengunggah dokumen pengajuan melalui website.\nNama: ".$actor->name;
        } else {
            $decision = $submission->approvals()->where('approver_id', $actor->id)->latest('id')->first();
            if (! $actor->hasAnyRole(['super_admin', 'kepala_bagian', 'kepala_lpka']) || ! $decision) {
                return null;
            }
            $label = ['approved' => 'Disetujui pada tahap saya', 'revision_requested' => 'Perlu revisi', 'rejected' => 'Ditolak'][$decision->decision] ?? 'Diperiksa';
            $message = "Assalamu'alaikum Admin LPKA UMTAS, saya sudah memeriksa pengajuan.\nKeputusan: ".$label;
        }
        $message .= "\nLayanan: ".$submission->serviceType->name."\nNomor pengajuan: ".$submission->tracking_code."\nSilakan periksa detail di website LPKA untuk tindak lanjut. Terima kasih.";

        return $this->link($contact->getAttribute('phone'), $message);
    }

    public function normalize(?string $value): ?string
    {
        if (! $value || ! preg_match('/^[+0-9\s().-]+$/D', $value)) {
            return null;
        }
        $phone = preg_replace('/\D/', '', $value) ?? '';
        if (str_starts_with($phone, '0')) {
            $phone = '62'.substr($phone, 1);
        }

        return preg_match('/^[1-9][0-9]{7,14}$/D', $phone) ? $phone : null;
    }

    public function link(?string $phone, string $message): ?string
    {
        $number = $this->normalize($phone);

        return $number ? 'https://wa.me/'.$number.'?text='.rawurlencode($message) : null;
    }
}
