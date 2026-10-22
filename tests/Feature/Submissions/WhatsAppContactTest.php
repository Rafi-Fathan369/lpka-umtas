<?php

use App\Actions\Submissions\SaveSubmissionSettingsAction;
use App\Models\AuditLog;
use App\Models\Division;
use App\Models\ServiceType;
use App\Models\SubmissionContactSetting;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\Submissions\SubmissionWhatsApp;
use Database\Seeders\PublicWebsiteSeeder;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function () {
    $this->seed(PublicWebsiteSeeder::class);
    $this->admin = User::factory()->create()->assignRole('super_admin');
    $this->waPayload = ['operation' => 'contact', 'recipient_name' => 'Admin LPKA', 'phone' => '081234567890', 'default_message' => SubmissionWhatsApp::DEFAULT_MESSAGE, 'is_active' => true];
});

function savedWhatsApp(array $extra = []): SubmissionContactSetting
{
    return SubmissionContactSetting::create($extra + ['key' => 'submission', 'recipient_name' => 'Admin', 'phone' => '6281234567890', 'default_message' => SubmissionWhatsApp::DEFAULT_MESSAGE, 'is_active' => true]);
}

test('contact settings show only simple fields and preserve proposal management elsewhere', function () {
    $this->actingAs($this->admin)->get(route('submission-settings'))->assertOk()->assertSee('Kontak WhatsApp Admin')->assertSee('Template pesan default')->assertSee('Simpan kontak')->assertSee('Uji WhatsApp')->assertSee('Chat Admin belum tampil')
        ->assertDontSee('Sumber nomor')->assertDontSee('Akun petugas')->assertDontSee('Jalur Proposal V5')->assertDontSee('name="recipient_id"', false);
    $proposal = ServiceType::factory()->create(['code' => 'PROP']);
    $this->get(route('services.edit', ['serviceType' => $proposal, 'tab' => 'settings']))->assertOk()->assertSee('Jalur Proposal V5');
    $ordinary = ServiceType::factory()->create();
    $this->get(route('services.edit', ['serviceType' => $ordinary, 'tab' => 'settings']))->assertOk()->assertDontSee('Jalur Proposal V5');
});

test('only authorized super admin can read or change contact', function (string $role) {
    $actor = User::factory()->create(['division_id' => Division::factory()->create()->id])->assignRole($role);
    $this->actingAs($actor)->get(route('submission-settings'))->assertForbidden();
    $this->post(route('submission-settings.store'), $this->waPayload)->assertForbidden();
    expect(SubmissionContactSetting::count())->toBe(0);
})->with(['mahasiswa', 'kepala_bagian', 'kepala_lpka']);

test('one contact normalizes number supports template replacement and deactivation without user changes', function () {
    $before = $this->admin->fresh()->getAttributes();
    $this->actingAs($this->admin)->post(route('submission-settings.store'), $this->waPayload)->assertRedirect(route('submission-settings'))->assertSessionHasNoErrors();
    expect(SubmissionContactSetting::sole()->phone)->toBe('6281234567890');
    $audits = AuditLog::where('event', 'SUBMISSION_CONTACT_SAVED')->count();
    $this->post(route('submission-settings.store'), $this->waPayload)->assertSessionHasNoErrors();
    expect(SubmissionContactSetting::count())->toBe(1)->and(AuditLog::where('event', 'SUBMISSION_CONTACT_SAVED')->count())->toBe($audits);
    $this->post(route('submission-settings.store'), array_replace($this->waPayload, ['phone' => '+628999999999', 'default_message' => 'Salam & bantuan?', 'is_active' => false]))->assertSessionHasNoErrors();
    $contact = SubmissionContactSetting::sole();
    expect($contact->phone)->toBe('628999999999')->and($contact->is_active)->toBeFalse()->and($contact->default_message)->toBe('Salam & bantuan?')->and($this->admin->fresh()->getAttributes())->toBe($before);
    $this->get(route('submission-settings'))->assertOk()->assertSee('value="0" selected', false);
});

test('invalid numbers templates and removed source fields cannot change the contact', function (array $bad) {
    $this->actingAs($this->admin)->post(route('submission-settings.store'), array_replace($this->waPayload, $bad))->assertSessionHasErrors();
    expect(SubmissionContactSetting::count())->toBe(0);
})->with([[['phone' => 'javascript:alert(1)']], [['phone' => '123']], [['default_message' => '']], [['default_message' => str_repeat('a', 1001)]], [['is_active' => 'maybe']], [['contact_source' => 'account']], [['recipient_id' => 1]]]);

test('guest floating button uses saved default and safe official link on public pages', function () {
    savedWhatsApp(['default_message' => "Assalamu'alaikum & bantuan?\nTerima kasih."]);
    $url = app(SubmissionWhatsApp::class)->forPublic(null);
    parse_str(parse_url($url, PHP_URL_QUERY), $query);
    expect($query['text'])->toBe("Assalamu'alaikum & bantuan?\nTerima kasih.");
    foreach (['home', 'public.services', 'public.contact', 'public.news', 'public.ormawas', 'public.agendas'] as $route) {
        $this->get(route($route))->assertOk()->assertSee('data-public-whatsapp', false)->assertSee($url)->assertSee('rel="noopener noreferrer"', false)->assertHeader('Vary', 'Cookie');
    }
});

test('authenticated public chat includes available profile and public service but no private identifiers', function () {
    savedWhatsApp();
    $student = User::factory()->create(['name' => 'Rani Mahasiswa', 'study_program' => 'Informatika', 'nim' => 'PRIVATE_NIM', 'phone' => '081111111111'])->assignRole('mahasiswa');
    $service = ServiceType::factory()->create(['name' => 'Proposal Publik']);
    $this->actingAs($student)->get(route('public.service', $service->slug))->assertOk()->assertHeader('Cache-Control', 'no-store, private')
        ->assertSee(rawurlencode('Nama: Rani Mahasiswa'), false)->assertSee(rawurlencode('Prodi: Informatika'), false)->assertSee(rawurlencode('Layanan: Proposal Publik'), false)->assertDontSee('PRIVATE_NIM')->assertDontSee('081111111111');
    $this->get(route('home'))->assertOk()->assertSee(rawurlencode('Nama: Rani Mahasiswa'), false)->assertDontSee(rawurlencode('Layanan: Proposal Publik'), false);
    $this->get(route('public.services'))->assertOk()->assertDontSee(rawurlencode('Layanan: Proposal Publik'), false);
    $this->app['auth']->forgetGuards();
    $this->get(route('home'))->assertOk()->assertDontSee(rawurlencode('Rani Mahasiswa'), false);
});

test('missing inactive or malformed admin contact hides public chat', function (string $state) {
    if ($state !== 'missing') {
        savedWhatsApp($state === 'inactive' ? ['is_active' => false] : ['phone' => 'invalid']);
    }
    $this->get(route('home'))->assertOk()->assertDontSee('data-public-whatsapp', false)->assertDontSee('has-public-whatsapp');
})->with(['missing', 'inactive', 'invalid']);

test('legacy contact uses general fallback and confidential service is excluded from prefill', function () {
    savedWhatsApp(['default_message' => null]);
    $student = User::factory()->create(['study_program' => null])->assignRole('mahasiswa');
    $service = ServiceType::factory()->create(['name' => 'CONFIDENTIAL_CONTEXT', 'is_confidential' => true]);
    $url = app(SubmissionWhatsApp::class)->forPublic($student, $service);
    parse_str(parse_url($url, PHP_URL_QUERY), $query);
    expect($query['text'])->toContain(SubmissionWhatsApp::DEFAULT_MESSAGE)->toContain('Nama: '.$student->name)->not->toContain('Prodi:')->not->toContain('CONFIDENTIAL_CONTEXT');
});

test('failed contact audit rolls back setting and direct action rechecks authorization', function () {
    $this->mock(AuditRecorder::class)->shouldReceive('record')->andThrow(new RuntimeException('audit unavailable'));
    expect(fn () => app(SaveSubmissionSettingsAction::class)->execute($this->admin, $this->waPayload))->toThrow(RuntimeException::class);
    expect(SubmissionContactSetting::count())->toBe(0);
    User::whereKey($this->admin->id)->update(['is_active' => false]);
    expect(fn () => app(SaveSubmissionSettingsAction::class)->execute($this->admin, $this->waPayload))->toThrow(HttpException::class);
});
