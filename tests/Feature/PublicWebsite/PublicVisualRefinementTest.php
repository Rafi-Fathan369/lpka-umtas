<?php

use App\Actions\PublicWebsite\EnsurePublicStaffAction;
use App\Actions\PublicWebsite\PopulatePublicProfileAction;
use App\Models\AuditLog;
use App\Models\Division;
use App\Models\OrganizationMember;
use App\Models\Page;
use App\Models\ServiceType;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\PublicWebsiteSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed([DivisionSeeder::class, PublicWebsiteSeeder::class]);
    Storage::fake('public_media');
    $this->visualAdmin = User::factory()->create()->assignRole('super_admin');
});

function visualRefinementDocument(string $html): DOMXPath
{
    $document = new DOMDocument;
    $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

    return new DOMXPath($document);
}

test('staff is one editable public reference preserving existing management accounts permissions and content', function () {
    app(PopulatePublicProfileAction::class)->execute($this->visualAdmin);
    $members = OrganizationMember::orderBy('id')->get()->map->getAttributes()->all();
    $users = User::orderBy('id')->get()->map->getAttributes()->all();
    $pages = Page::orderBy('id')->get()->map->getAttributes()->all();
    $roles = Role::orderBy('id')->get()->toArray();
    $action = app(EnsurePublicStaffAction::class);
    $staff = $action->execute($this->visualAdmin);
    expect($staff->position)->toBe('Staf LPKA')->and($staff->name)->toBeNull()->and($staff->division_id)->toBeNull();
    $audits = AuditLog::count();
    expect($action->execute($this->visualAdmin)->id)->toBe($staff->id)->and(AuditLog::count())->toBe($audits)
        ->and(OrganizationMember::where('id', '!=', $staff->id)->orderBy('id')->get()->map->getAttributes()->all())->toBe($members)
        ->and(User::orderBy('id')->get()->map->getAttributes()->all())->toBe($users)
        ->and(Page::orderBy('id')->get()->map->getAttributes()->all())->toBe($pages)
        ->and(Role::orderBy('id')->get()->toArray())->toBe($roles);
    $this->get(route('public.profile', 'struktur-organisasi'))->assertOk()
        ->assertSeeInOrder(['Ir. Muhammad Taufiq, M.Kom', 'Indra Gunawan, MSN., Ph.D', 'Endah Nurmahmudah, S.Si., MM', 'Neni Sholihat, M.Psi', 'Staf LPKA'])
        ->assertSee('Di bawah koordinasi Kepala LPKA');
    $this->actingAs($this->visualAdmin)->get(route('public-content.edit', ['organization', $staff->id]))->assertOk()->assertSee('name="name"', false)->assertSee('name="photo"', false)->assertSee('name="description"', false);
    $this->put(route('public-content.update', ['organization', $staff->id]), [
        'name' => 'Nama Staf Resmi', 'position' => 'Administrasi LPKA', 'description' => 'Uraian tugas hasil edit',
        'parent_id' => $staff->parent_id, 'division_id' => null, 'sort_order' => 5, 'is_active' => true,
        'photo' => UploadedFile::fake()->image('staff.jpg'), 'photo_alt' => 'Foto staf resmi', 'photo_x' => 30, 'photo_y' => 20,
    ])->assertSessionHasNoErrors()->assertRedirect();
    $response = $this->get(route('public.profile', 'struktur-organisasi'))->assertOk()->assertSee('Nama Staf Resmi')->assertSee('Uraian tugas hasil edit');
    $dom = visualRefinementDocument($response->getContent());
    expect($dom->query('//section[@aria-label="Staf pendukung"]//*[@data-profile-member]')->length)->toBe(1)
        ->and($dom->query('//ul[contains(@class,"profile-tree-children")][not(contains(@class,"profile-tree-support"))]/li')->length)->toBe(3);
    expect($action->execute($this->visualAdmin)->fresh()->name)->toBe('Nama Staf Resmi');
    $staff->refresh()->update(['is_active' => false]);
    $this->get(route('public.profile', 'struktur-organisasi'))->assertOk()->assertDontSee('Nama Staf Resmi');
    expect($action->execute($this->visualAdmin)->is_active)->toBeFalse();
});

test('staff reference creation is denied for other roles', function (string $role) {
    $actor = User::factory()->create(['division_id' => $role === 'kepala_bagian' ? Division::firstOrFail()->id : null])->assignRole($role);
    expect(fn () => app(EnsurePublicStaffAction::class)->execute($actor))->toThrow(AuthorizationException::class);
    expect(OrganizationMember::count())->toBe(4);
})->with(['mahasiswa', 'kepala_bagian', 'kepala_lpka']);

test('staff initialization fails atomically if the audit cannot be written', function () {
    $this->mock(AuditRecorder::class)->shouldReceive('record')->andThrow(new RuntimeException('Audit failure'));
    expect(fn () => app(EnsurePublicStaffAction::class)->execute($this->visualAdmin))->toThrow(RuntimeException::class);
    expect(OrganizationMember::count())->toBe(4);
});

test('home excludes catalogue and division panels while preserving their inner destinations', function () {
    $page = Page::where('slug', 'tentang-lpka')->sole();
    $page->update(['content' => 'Pengantar CMS yang diperbarui.']);
    $division = Division::where('code', 'PMB')->sole();
    ServiceType::factory()->create(['division_id' => $division->id, 'name' => 'A Layanan Publik', 'description' => 'Ringkasan layanan dari master']);
    ServiceType::factory()->create(['division_id' => $division->id, 'name' => 'HIDDEN-INACTIVE', 'is_active' => false]);
    ServiceType::factory()->create(['division_id' => $division->id, 'name' => 'HIDDEN-PRIVATE', 'is_public' => false]);
    $hidden = Division::factory()->create(['is_active' => false, 'name' => 'HIDDEN-DIVISION']);
    ServiceType::factory()->create(['name' => 'HIDDEN-OWNER', 'division_id' => $hidden->id]);
    $response = $this->get(route('home'))->assertOk()->assertDontSee('Pengantar CMS yang diperbarui.')
        ->assertDontSee('A Layanan Publik')->assertDontSee('Ringkasan layanan dari master')->assertDontSee('HIDDEN-');
    $dom = visualRefinementDocument($response->getContent());
    expect($dom->query('//*[@id="home-services-heading"]')->length)->toBe(0)
        ->and($dom->query('//div[contains(@class,"home-division-grid")]/a')->length)->toBe(0)
        ->and($dom->query('//section[contains(@class,"home-hero")]//a')->length)->toBe(2)
        ->and($dom->query('//main//img[contains(@src,"lpka-logo.png")]')->length)->toBe(0);
    $page->update(['content' => 'DORMANT-OVERVIEW', 'is_active' => false]);
    $this->get(route('home'))->assertOk()->assertDontSee('DORMANT-OVERVIEW');
    $this->get(route('public.services'))->assertOk()->assertSee('A Layanan Publik');
    $this->get(route('public.division', $division->slug))->assertOk();
});

test('all public profiles keep one heading complete content native disclosures and no hero logo duplication', function (string $slug) {
    app(PopulatePublicProfileAction::class)->execute($this->visualAdmin);
    $response = $this->get(route('public.profile', $slug))->assertOk();
    $dom = visualRefinementDocument($response->getContent());
    expect($dom->query('//h1')->length)->toBe(1)
        ->and($dom->query('//header//img[contains(@src,"lpka-logo.png")]')->length)->toBe(1)
        ->and($dom->query('//main//img[contains(@src,"lpka-logo.png")]')->length)->toBe(0)
        ->and($dom->query('//nav[@aria-label="Halaman profil"]/div/a')->length)->toBe(3);
    if ($slug === 'tugas-fungsi') {
        expect($dom->query('//div[contains(@class,"profile-program-list")]/details/summary')->length)->toBe(10);
    }
})->with(['tentang-lpka', 'struktur-organisasi', 'tugas-fungsi']);
