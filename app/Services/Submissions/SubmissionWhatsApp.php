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

    /** @return array{label:string, url:?string}|null */
    public function forSubmission(User $actor, Submission $submission): ?array
    {
        if (! Gate::forUser($actor)->allows('view', $submission) || $submission->confidential() || $submission->status === 'DRAFT') {
            return null;
        }
        $proposalOrLpj = $submission->getAttribute('proposal_v5') || $submission->proposalFollowUp()->exists() || $submission->parentProposalLink()->exists();
        if (! $proposalOrLpj) {
            return null;
        }
        if ($actor->hasRole('mahasiswa') && $submission->user_id === $actor->id) {
            $contact = $this->activeContact();
            $message = "Halo Admin LPKA UMTAS, saya sudah mengirim pengajuan melalui website.\n\nNama: ".$actor->name."\nJenis Pengajuan: ".$submission->serviceType->name."\nNomor Pengajuan: ".$submission->tracking_code."\n\nMohon diperiksa. Terima kasih.";

            return ['label' => 'Konfirmasi Pengajuan via WhatsApp', 'url' => $this->link($contact?->getAttribute('phone'), $message)];
        }
        if (app(ProposalV5::class)->head($actor, $submission)) {
            $contact = $this->activeContact();
            $state = ['APPROVED' => 'Disetujui', 'REVISION_REQUIRED' => 'Perlu Revisi', 'REJECTED' => 'Ditolak'][$submission->status] ?? 'Ada catatan atau permintaan pemeriksa';

            return ['label' => 'Kabari Admin via WhatsApp', 'url' => $this->link($contact?->getAttribute('phone'), 'Halo Admin LPKA, Proposal Kegiatan '.$submission->title." sudah saya periksa.\nKeputusan: ".$state.".\nMohon tindak lanjuti instruksi di website dan hubungi mahasiswa jika diperlukan.")];
        }
        if (app(ProposalV5::class)->administrator($actor)) {
            return ['label' => 'Kabari Mahasiswa via WhatsApp', 'url' => $this->link($submission->user?->getAttribute('phone'), 'Halo, ada pembaruan pada pengajuan '.$submission->tracking_code.'. Silakan buka website LPKA UMTAS dan periksa status serta catatan pemeriksa.')];
        }

        return null;
    }
}
