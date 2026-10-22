<?php

namespace App\Services\PublicWebsite;

use App\Enums\ServiceFormProfile;
use App\Models\Achievement;
use App\Models\ServiceType;
use App\Models\Submission;
use Illuminate\Support\Facades\Gate;

class PublicServicePresentation
{
    /** @param list<int> $linkedLpjIds
     * @return array{ready: bool, linked_lpj: bool, audience: string, href: ?string, label: string, external: bool, guest_href: ?string}
     */
    public function describe(ServiceType $service, array $linkedLpjIds): array
    {
        $linked = $service->form_profile === ServiceFormProfile::LPJ || in_array($service->id, $linkedLpjIds, true);
        $ready = app(ServiceIntakeAvailability::class)->ready($service);
        $external = ! $service->acceptsInternalSubmissions();
        $result = ['ready' => $ready, 'linked_lpj' => $linked,
            'audience' => $linked ? 'Untuk Mahasiswa UMTAS' : ($external ? 'Menggunakan Formulir Eksternal' : ($service->allow_guest ? 'Terbuka untuk Umum' : 'Untuk Mahasiswa UMTAS')),
            'href' => null, 'label' => '', 'external' => false, 'guest_href' => null];
        if ($service->usesAchievementRegister() && $ready) {
            $result['audience'] = 'Pencatatan Prestasi Mahasiswa';
            if (auth()->guest() || Gate::allows('create', Achievement::class)) {
                $result['href'] = route('achievements.create');
                $result['label'] = auth()->guest() ? 'Masuk untuk Mencatat Prestasi' : 'Catat Prestasi';
            } elseif (Gate::allows('viewAny', Achievement::class)) {
                $result['href'] = route('achievements.index');
                $result['label'] = 'Lihat Prestasi';
            }

            return $result;
        }
        if ($linked) {
            if (auth()->guest() || Gate::allows('create', Submission::class)) {
                $result['href'] = route('submissions.index');
                $result['label'] = 'Buka proposal saya';
            }
        } elseif ($ready) {
            if ($external) {
                $result['href'] = $service->externalSubmissionUrl();
                $result['label'] = $service->external_cta_label ?: 'Buka Formulir';
                $result['external'] = true;
            } elseif ($service->form_profile === ServiceFormProfile::CORRESPONDENCE) {
                $result['href'] = route('public.letter-create');
                $result['label'] = 'Kirim Surat';
            } elseif (Gate::allows('create', Submission::class) || auth()->guest()) {
                $result['href'] = route('submissions.create', ['service_type_id' => $service->id]);
                $result['label'] = auth()->guest() ? 'Masuk untuk Mengajukan' : 'Ajukan Sekarang';
                if (auth()->guest() && $service->allow_guest) {
                    $result['guest_href'] = route('guest-submissions.create', ['service_type_id' => $service->id]);
                }
            }
        }

        return $result;
    }
}
