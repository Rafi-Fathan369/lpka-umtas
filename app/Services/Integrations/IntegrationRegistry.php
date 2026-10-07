<?php

namespace App\Services\Integrations;

use App\Contracts\Integrations\AlumniInformationProvider;
use App\Contracts\Integrations\CampusSsoProvider;
use App\Contracts\Integrations\MessagingProvider;
use App\Contracts\Integrations\StudentInformationProvider;
use App\DTOs\Integrations\IntegrationState;
use App\Integrations\DisabledIntegrationProvider;
use App\Integrations\Fakes\FakeAlumniInformationProvider;
use App\Integrations\Fakes\FakeCampusSsoProvider;
use App\Integrations\Fakes\FakeMessagingProvider;
use App\Integrations\Fakes\FakeStudentInformationProvider;
use InvalidArgumentException;

class IntegrationRegistry
{
    public const NAMES = ['siakad' => 'SIAKAD', 'sso' => 'SSO kampus', 'tracer' => 'Tracer Study', 'email' => 'Email', 'whatsapp' => 'WhatsApp'];

    public function state(string $key): IntegrationState
    {
        if (! isset(self::NAMES[$key])) {
            throw new InvalidArgumentException('Integrasi tidak dikenal.');
        }
        $requested = config('integrations.'.$key.'.enabled') === true;
        $driver = config('integrations.'.$key.'.driver');
        $configured = false;
        $reason = 'Belum dikonfigurasi';
        $safeDriver = in_array($driver, ['disabled', 'fake', 'laravel'], true) ? $driver : 'unavailable';
        if ($key === 'email' && $driver === 'laravel') {
            $mailer = config('integrations.email.mailer');
            if ($mailer === 'array' && ! app()->isProduction()) {
                $configured = true;
                $reason = 'Transport lokal; tidak mengirim ke luar aplikasi';
            } elseif ($mailer === 'smtp') {
                $smtp = config('mail.mailers.smtp', []);
                $configured = is_array($smtp) && ($smtp['transport'] ?? null) === 'smtp' && is_string($smtp['host'] ?? null) && $smtp['host'] !== ''
                    && filter_var($smtp['port'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]) !== false
                    && in_array($smtp['scheme'] ?? null, [null, 'smtp', 'smtps'], true)
                    && isset($smtp['timeout']) && is_numeric($smtp['timeout']) && $smtp['timeout'] > 0 && $smtp['timeout'] <= 10
                    && empty($smtp['url']) && ($smtp['require_tls'] ?? false) === true
                    && ($smtp['verify_peer'] ?? true) === true && ($smtp['auto_tls'] ?? true) === true
                    && filter_var(config('mail.from.address'), FILTER_VALIDATE_EMAIL) !== false;
                $reason = $configured ? 'SMTP dikonfigurasi; koneksi belum diuji' : 'Konfigurasi SMTP aman belum tersedia';
            }
        } elseif ($driver === 'fake' && app()->environment('testing')) {
            $configured = true;
            $reason = 'Driver pengujian; bukan koneksi institusi';
        }

        $enabled = $requested && $configured;
        if ($key === 'email' && config('integrations.email.mailer') === 'smtp'
            && ! in_array(config('queue.connections.'.config('queue.default').'.driver'), ['database', 'redis', 'sqs', 'beanstalkd'], true)) {
            $enabled = false;
            if ($configured) {
                $reason = 'Antrean asinkron diperlukan untuk pengiriman SMTP';
            }
        }

        return new IntegrationState($key, self::NAMES[$key], $requested, $enabled, $configured, $safeDriver, $requested ? $reason : 'Dinonaktifkan');
    }

    public function student(): StudentInformationProvider
    {
        return $this->state('siakad')->enabled ? app(FakeStudentInformationProvider::class) : app(DisabledIntegrationProvider::class);
    }

    public function alumni(): AlumniInformationProvider
    {
        return $this->state('tracer')->enabled ? app(FakeAlumniInformationProvider::class) : app(DisabledIntegrationProvider::class);
    }

    public function sso(): CampusSsoProvider
    {
        return $this->state('sso')->enabled ? app(FakeCampusSsoProvider::class) : app(DisabledIntegrationProvider::class);
    }

    public function messaging(): MessagingProvider
    {
        return $this->state('whatsapp')->enabled ? app(FakeMessagingProvider::class) : app(DisabledIntegrationProvider::class);
    }
}
