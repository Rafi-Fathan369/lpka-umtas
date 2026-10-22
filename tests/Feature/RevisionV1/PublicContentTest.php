<?php

use App\Actions\PublicWebsite\SavePublicContentAction;
use App\Enums\OrmawaCategory;
use App\Models\AuditLog;
use App\Models\Division;
use App\Models\OrganizationMember;
use App\Models\Ormawa;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\PublicSiteSetting;
use App\Models\QuickLink;
use App\Models\ServiceType;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\PublicWebsiteSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

function r2OrmawaPayload(array $overrides = []): array
{
    return array_replace(['name' => 'Organisasi uji R2', 'category' => OrmawaCategory::UKM->value, 'sort_order' => 0, 'is_active' => true], $overrides);
}

function r2Setting(): PublicSiteSetting
{
    return PublicSiteSetting::where('key', 'institution')->firstOrFail();
}

function r2SettingsPayload(array $overrides = []): array
{
    return array_replace(['institution_name' => r2Setting()->getAttribute('institution_name')], $overrides);
}

beforeEach(function () {
    $this->seed([DivisionSeeder::class, PublicWebsiteSeeder::class]);
    Storage::fake('public_media');
    Http::preventStrayRequests();
});

test('R2 migrations preserve populated legacy settings and hierarchy on SQLite and can resume', function () {
    $oldConnection = DB::getDefaultConnection();
    config(['database.connections.r2_legacy' => ['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true]]);
    $connection = DB::connection('r2_legacy');
    $schema = $connection->getSchemaBuilder();
    DB::setDefaultConnection('r2_legacy');
    try {
        $schema->create('public_site_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->string('institution_name');
            $table->string('hero_image')->nullable();
        });
        $schema->create('organization_members', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->foreignId('parent_id')->nullable()->constrained('organization_members')->restrictOnDelete();
        });
        $connection->table('public_site_settings')->insert(['id' => 1, 'key' => 'institution', 'institution_name' => 'Institusi lama', 'hero_image' => 'media/retained.png']);
        $connection->table('organization_members')->insert([['id' => 1, 'name' => 'Pejabat lama', 'parent_id' => null], ['id' => 2, 'name' => 'Anggota lama', 'parent_id' => 1]]);
        $before = $connection->table('organization_members')->orderBy('id')->get()->toArray();
        foreach (['2026_10_08_000002_add_homepage_content_fields_to_public_site_settings.php', '2026_10_08_000003_create_ormawas_table.php'] as $file) {
            $migration = require database_path('migrations/'.$file);
            $migration->up();
            $migration->up();
        }
        expect((array) $connection->table('public_site_settings')->first())->toMatchArray(['id' => 1, 'institution_name' => 'Institusi lama', 'hero_image' => 'media/retained.png', 'hero_title' => null, 'greeting_is_active' => 0, 'structure_image' => null])
            ->and($connection->table('organization_members')->orderBy('id')->get()->toArray())->toEqual($before)
            ->and($connection->table('ormawas')->count())->toBe(0);
        $connection->table('ormawas')->insert(['name' => 'Baru', 'slug' => 'baru', 'category' => OrmawaCategory::UKM->value]);
        expect((int) $connection->table('ormawas')->value('is_active'))->toBe(0);
    } finally {
        DB::setDefaultConnection($oldConnection);
        DB::purge('r2_legacy');
    }
});

test('super admin manages ORMAWA through the existing CMS with safe audit and stable slugs', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $this->actingAs($admin)->get(route('public-content.create', 'ormawas'))->assertOk()->assertSee('Unit Kegiatan Mahasiswa')->assertSee('Lembaga Mahasiswa');
    $this->post(route('public-content.store', 'ormawas'), r2OrmawaPayload(['name' => 'Unit Musik', 'abbreviation' => 'UM', 'description' => 'Deskripsi resmi', 'instagram_url' => 'https://www.instagram.com/unit_musik/']))->assertRedirect(route('public-content.edit', ['ormawas', Ormawa::where('name', 'Unit Musik')->sole()->id]));
    $ormawa = Ormawa::sole();
    expect($ormawa->slug)->toBe('unit-musik')->and($ormawa->category)->toBe(OrmawaCategory::UKM);
    $this->get(route('public-content.edit', ['ormawas', $ormawa->id]))->assertOk()->assertSee('value="UKM" selected', false);
    $this->put(route('public-content.update', ['ormawas', $ormawa->id]), r2OrmawaPayload(['name' => 'Unit Musik Baru', 'category' => OrmawaCategory::LEMBAGA_MAHASISWA->value, 'sort_order' => 7, 'is_active' => false]))->assertRedirect();
    expect($ormawa->fresh()->slug)->toBe('unit-musik')->and($ormawa->fresh()->category)->toBe(OrmawaCategory::LEMBAGA_MAHASISWA)->and($ormawa->fresh()->is_active)->toBeFalse();
    $this->get(route('public.ormawa', 'unit-musik'))->assertNotFound();
    $this->post(route('public-content.store', 'ormawas'), r2OrmawaPayload(['name' => 'Unit Musik']))->assertRedirect();
    expect(Ormawa::where('slug', 'unit-musik-2')->exists())->toBeTrue();
    $audit = AuditLog::where('event', 'PUBLIC_CONTENT_SAVED')->where('subject_type', 'Ormawa')->latest('id')->firstOrFail();
    expect($audit->getAttribute('metadata'))->toBe(['section' => 'ormawas']);
    $this->delete(route('public-content.destroy', ['ormawas', $ormawa->id]))->assertForbidden();
    expect(fn () => $ormawa->delete())->toThrow(LogicException::class);
});

test('ORMAWA rejects invalid master values and duplicate or malformed slugs', function (array $overrides, string $field) {
    Ormawa::factory()->create(['slug' => 'existing']);
    $admin = User::factory()->create()->assignRole('super_admin');
    $this->actingAs($admin)->post(route('public-content.store', 'ormawas'), r2OrmawaPayload($overrides))->assertSessionHasErrors($field);
    expect(Ormawa::count())->toBe(1);
})->with([
    [['name' => ''], 'name'], [['name' => str_repeat('a', 256)], 'name'], [['category' => 'OTHER'], 'category'],
    [['slug' => 'existing'], 'slug'], [['slug' => '../path'], 'slug'], [['sort_order' => -1], 'sort_order'], [['is_active' => 'yes'], 'is_active'],
]);

test('only active authorized super admins can manage R2 content even with direct grants', function (string $role) {
    $actor = User::factory()->create(['division_id' => $role === 'kepala_bagian' ? Division::where('code', 'PMB')->value('id') : null])->assignRole($role)->givePermissionTo('manage-settings');
    $ormawa = Ormawa::factory()->create();
    $setting = r2Setting();
    $before = $setting->getAttributes();
    $this->actingAs($actor)->get(route('public-content.index', 'ormawas'))->assertForbidden();
    $this->post(route('public-content.store', 'ormawas'), r2OrmawaPayload())->assertForbidden();
    $this->put(route('public-content.update', ['ormawas', $ormawa->id]), r2OrmawaPayload())->assertForbidden();
    $this->put(route('public-content.update', ['settings', $setting->getKey()]), r2SettingsPayload(['structure_image' => UploadedFile::fake()->image('image.png'), 'structure_image_alt' => 'Struktur', 'greeting_is_active' => false]))->assertForbidden();
    expect($setting->fresh()->getAttributes())->toBe($before)->and(Storage::disk('public_media')->allFiles())->toBe([]);
    expect(fn () => app(SavePublicContentAction::class)->execute('ormawas', $ormawa, $actor, r2OrmawaPayload()))->toThrow(AuthorizationException::class);
})->with(['mahasiswa', 'kepala_bagian', 'kepala_lpka']);

test('guest inactive unverified and capability-revoked administrators cannot manage R2', function () {
    $this->get(route('public-content.create', 'ormawas'))->assertRedirect(route('login'));
    $this->post(route('public-content.store', 'ormawas'), r2OrmawaPayload())->assertRedirect(route('login'));
    $admin = User::factory()->create(['is_active' => false])->assignRole('super_admin');
    $this->actingAs($admin)->post(route('public-content.store', 'ormawas'), r2OrmawaPayload())->assertForbidden();
    $unverified = User::factory()->unverified()->create()->assignRole('super_admin');
    $this->actingAs($unverified)->post(route('public-content.store', 'ormawas'), r2OrmawaPayload())->assertRedirect(route('verification.notice'));
    $admin = User::factory()->create()->assignRole('super_admin');
    $admin->roles()->firstOrFail()->revokePermissionTo('manage-settings');
    $this->actingAs($admin)->post(route('public-content.store', 'ormawas'), r2OrmawaPayload())->assertForbidden();
    expect(Ormawa::count())->toBe(0);
});

test('public ORMAWA is active-only ordered paginated and filtered by both enum categories', function () {
    $late = Ormawa::factory()->create(['name' => 'Zeta aktif', 'is_active' => true, 'sort_order' => 5]);
    $ukm = Ormawa::factory()->create(['name' => 'Alfa aktif', 'is_active' => true]);
    $lembaga = Ormawa::factory()->create(['name' => 'Beta aktif', 'category' => OrmawaCategory::LEMBAGA_MAHASISWA, 'is_active' => true]);
    $hidden = Ormawa::factory()->create(['name' => 'Tersembunyi']);
    $this->get(route('public.ormawas'))->assertOk()->assertSeeInOrder([$ukm->name, $lembaga->name, $late->name])->assertDontSee($hidden->name);
    $this->get(route('public.ormawas', ['kategori' => 'UKM']))->assertOk()->assertSee($ukm->name)->assertDontSee($lembaga->name);
    $this->get(route('public.ormawas', ['kategori' => 'LEMBAGA_MAHASISWA']))->assertOk()->assertSee($lembaga->name)->assertDontSee($ukm->name);
    $this->get(route('public.ormawas', ['kategori' => 'OTHER']))->assertNotFound();
    $this->get('/ormawa?kategori[]=UKM')->assertNotFound();
    $this->get(route('public.ormawa', $hidden->slug))->assertNotFound();
    $this->get('/ormawa/not-found')->assertNotFound();
    Ormawa::factory()->count(13)->create(['is_active' => true, 'sort_order' => 10]);
    $this->get(route('public.ormawas', ['kategori' => 'UKM']))->assertOk()->assertViewHas('ormawas', fn ($rows) => $rows->count() === 12 && $rows->total() === 15)->assertSee('kategori=UKM', false);
});

test('ORMAWA detail escapes text and uses a safe Instagram link without administrative paths', function () {
    $ormawa = Ormawa::factory()->create(['is_active' => true, 'name' => 'Nama <script>alert(1)</script>', 'abbreviation' => 'UJI', 'description' => '<img src=x onerror=alert(1)>', 'instagram_url' => 'https://instagram.com/ormawa/?ref=1&source=lpka']);
    $this->get(route('public.ormawa', $ormawa->slug))->assertOk()->assertSee($ormawa->name)->assertSee($ormawa->description)->assertSee('UJI')->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('target="_blank" rel="noopener noreferrer"', false)->assertDontSee('storage/app')->assertDontSee('dashboard/reports/archive');
    DB::table('ormawas')->where('id', $ormawa->id)->update(['instagram_url' => 'javascript:alert(1)']);
    $this->get(route('public.ormawa', $ormawa->slug))->assertOk()->assertDontSee('javascript:', false)->assertDontSee('Instagram resmi');
});

test('unsafe or non-Instagram URLs are rejected by request and model', function (string $url) {
    $admin = User::factory()->create()->assignRole('super_admin');
    $this->actingAs($admin)->post(route('public-content.store', 'ormawas'), r2OrmawaPayload(['instagram_url' => $url]))->assertSessionHasErrors('instagram_url');
    expect(fn () => Ormawa::factory()->create(['instagram_url' => $url]))->toThrow(ValidationException::class);
})->with(['javascript:alert(1)', 'file:///tmp/x', '//instagram.com/x', 'http://instagram.com/x', 'https://instagram.com.evil.test/x', 'https://evil.test/instagram.com', 'https://user:password@instagram.com/x', 'https://instagram.com:444/x', "https://instagram.com/\nx", 'https://instagram.com\\@evil.test/x']);

test('accepted logo formats use randomized public media with publication checks', function (string $extension) {
    $admin = User::factory()->create()->assignRole('super_admin');
    $this->actingAs($admin)->post(route('public-content.store', 'ormawas'), r2OrmawaPayload(['logo' => UploadedFile::fake()->image('official.'.$extension), 'logo_alt' => 'Logo resmi']))->assertRedirect();
    $ormawa = Ormawa::sole();
    expect($ormawa->logo)->toMatch('/^media\/[a-f0-9]{40}\.'.$extension.'$/D');
    Storage::disk('public_media')->assertExists($ormawa->logo);
    $this->get(route('public.ormawa', $ormawa->slug))->assertOk()->assertSee('alt="Logo resmi"', false)->assertDontSee($ormawa->logo);
    $this->get(route('public.image', ['ormawa', $ormawa->slug]))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    $ormawa->update(['is_active' => false]);
    $this->get(route('public.image', ['ormawa', $ormawa->slug]))->assertNotFound();
})->with(['png', 'jpg', 'webp']);

test('invalid SVG executable MIME mismatch oversized and unlabelled images are rejected', function (string $kind) {
    $upload = match ($kind) {
        'svg' => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
        'exe' => UploadedFile::fake()->createWithContent('logo.php', '<?php echo 1;'),
        'mismatch' => UploadedFile::fake()->createWithContent('logo.png', '<?php echo 1;'),
        'oversized' => UploadedFile::fake()->image('logo.png')->size(4097),
        default => UploadedFile::fake()->image('logo.png'),
    };
    $admin = User::factory()->create()->assignRole('super_admin');
    $this->actingAs($admin)->post(route('public-content.store', 'ormawas'), r2OrmawaPayload(['logo' => $upload, 'logo_alt' => $kind === 'unlabelled' ? null : 'Logo']))->assertSessionHasErrors($kind === 'unlabelled' ? 'logo_alt' : 'logo');
    expect(Ormawa::count())->toBe(0)->and(Storage::disk('public_media')->allFiles())->toBe([]);
})->with(['svg', 'exe', 'mismatch', 'oversized', 'unlabelled']);

test('logo replacement removal and audit failure retain prior bytes and clean failed new writes', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $action = app(SavePublicContentAction::class);
    $ormawa = $action->execute('ormawas', new Ormawa, $admin, r2OrmawaPayload(['logo' => UploadedFile::fake()->image('one.png'), 'logo_alt' => 'Logo satu']));
    $oldPath = $ormawa->getAttribute('logo');
    $oldBytes = Storage::disk('public_media')->get($oldPath);
    $ormawa = $action->execute('ormawas', $ormawa, $admin, ['logo' => UploadedFile::fake()->image('two.png'), 'logo_alt' => 'Logo dua']);
    $newPath = $ormawa->getAttribute('logo');
    expect($newPath)->not->toBe($oldPath)->and(Storage::disk('public_media')->get($oldPath))->toBe($oldBytes);
    $this->actingAs($admin)->get(route('public-content.edit', ['ormawas', $ormawa->getKey()]))->assertOk()->assertSee('name="remove_logo"', false)->assertDontSee($newPath);
    $this->put(route('public-content.update', ['ormawas', $ormawa->getKey()]), r2OrmawaPayload(['logo' => UploadedFile::fake()->image('three.png'), 'logo_alt' => 'Logo', 'remove_logo' => true]))->assertSessionHasErrors('logo');
    $before = $ormawa->fresh()->getAttributes();
    $files = Storage::disk('public_media')->allFiles();
    $this->mock(AuditRecorder::class, function ($mock) {
        $mock->shouldReceive('record')->once()->andThrow(new RuntimeException('audit failed'));
    });
    expect(fn () => $action->execute('ormawas', $ormawa, $admin, ['name' => 'Failed metadata', 'logo' => UploadedFile::fake()->image('failed.png'), 'logo_alt' => 'Failed']))->toThrow(RuntimeException::class);
    expect($ormawa->fresh()->getAttributes())->toBe($before)->and(Storage::disk('public_media')->allFiles())->toBe($files);
    $this->app->forgetInstance(AuditRecorder::class);
    $action->execute('ormawas', $ormawa, $admin, ['remove_logo' => true]);
    expect($ormawa->fresh()->getAttribute('logo'))->toBeNull();
    Storage::disk('public_media')->assertExists($oldPath);
    Storage::disk('public_media')->assertExists($newPath);
    $this->get(route('public.image', ['ormawa', $ormawa->getAttribute('slug')]))->assertNotFound();
});

test('actions and routes reject supplied raw media paths and unsafe removal flags', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $ormawa = Ormawa::factory()->create();
    $this->actingAs($admin)->post(route('public-content.store', 'ormawas'), r2OrmawaPayload(['logo' => '../../private/report.pdf']))->assertSessionHasErrors('logo');
    $action = app(SavePublicContentAction::class);
    expect(fn () => $action->execute('ormawas', $ormawa, $admin, ['logo' => '../../private/report.pdf']))->toThrow(ValidationException::class);
    expect(fn () => $action->execute('ormawas', $ormawa, $admin, ['remove_logo' => 'delete-all']))->toThrow(ValidationException::class);
    DB::table('ormawas')->where('id', $ormawa->id)->update(['is_active' => true, 'logo' => '../../private/report.pdf']);
    $this->get(route('public.image', ['ormawa', $ormawa->slug]))->assertNotFound();
    expect(Storage::disk('public_media')->allFiles())->toBe([]);
});

test('existing settings manage hero greeting and structure while retaining all original data', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $setting = r2Setting();
    $legacy = $setting->only(['key', 'email', 'phone', 'address', 'office_hours']);
    $members = OrganizationMember::orderBy('id')->get()->map->getAttributes()->all();
    $payload = r2SettingsPayload(['hero_title' => 'Judul beranda resmi', 'short_description' => 'Pengantar resmi', 'hero_image' => UploadedFile::fake()->image('hero.jpg'), 'hero_alt' => 'Kegiatan kampus', 'greeting_name' => 'Nama resmi uji', 'greeting_position' => 'Kepala LPKA UMTAS', 'greeting_content' => "Assalamu’alaikum\nSambutan resmi <script>bad()</script>", 'greeting_photo' => UploadedFile::fake()->image('head.png'), 'greeting_photo_alt' => 'Foto pimpinan', 'greeting_is_active' => true, 'structure_image' => UploadedFile::fake()->image('structure.png'), 'structure_image_alt' => 'Struktur resmi UMTAS']);
    $this->actingAs($admin)->put(route('public-content.update', ['settings', $setting->getKey()]), $payload)->assertRedirect();
    expect($setting->fresh()->only(array_keys($legacy)))->toBe($legacy)->and(OrganizationMember::orderBy('id')->get()->map->getAttributes()->all())->toBe($members);
    $this->get(route('home'))->assertOk()->assertSeeInOrder(['Judul beranda resmi', 'id="greeting-heading"', 'Nama resmi uji', 'Berita terbaru', 'id="agenda-heading"', 'Portal UMTAS'], false)
        ->assertSee('Pengantar resmi')->assertSee('alt="Foto pimpinan"', false)->assertDontSee('<script>bad()</script>', false)->assertSee(route('public.services'), false)->assertSee(route('guest-submissions.tracking'), false);
    $this->get(route('public.image', ['greeting', 'institution']))->assertOk();
    $this->get(route('public.image', ['hero', 'institution']))->assertOk();
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->get(route('public.profile', 'struktur-organisasi'))->assertOk()->assertSee('alt="Struktur resmi UMTAS"', false)->assertSee(route('public.image', ['structure', 'institution']), false)->assertDontSee('Wakil Rektor III');
    $queries = collect(DB::getQueryLog())->pluck('query')->implode(' ');
    DB::disableQueryLog();
    expect(substr_count($queries, 'from "organization_members"') + substr_count($queries, 'from `organization_members`'))->toBe(1);
    $this->get(route('public.image', ['structure', 'institution']))->assertOk();
    Page::where('slug', 'struktur-organisasi')->firstOrFail()->update(['is_active' => false]);
    $this->get(route('public.image', ['structure', 'institution']))->assertNotFound();
});

test('greeting visibility and optional photo are empty-safe and incomplete publication is rejected', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $setting = r2Setting();
    $this->get(route('home'))->assertOk()->assertDontSee('id="greeting-heading"', false)->assertDontSee('id="ormawa-heading"', false);
    $this->get(route('public.profile', 'struktur-organisasi'))->assertOk()->assertSee('Bagan internal LPKA')->assertDontSee('public-structure-image');
    $this->actingAs($admin)->put(route('public-content.update', ['settings', $setting->getKey()]), r2SettingsPayload(['greeting_is_active' => true]))->assertSessionHasErrors(['greeting_name', 'greeting_position', 'greeting_content']);
    $setting->update(['greeting_name' => 'Nama tanpa foto', 'greeting_position' => 'Kepala LPKA', 'greeting_content' => 'Sambutan tanpa foto', 'greeting_is_active' => true]);
    $this->get(route('home'))->assertOk()->assertSee('Sambutan tanpa foto')->assertDontSee(route('public.image', ['greeting', 'institution']), false);
    $setting->update(['greeting_is_active' => false]);
    $this->get(route('home'))->assertOk()->assertDontSee('Sambutan tanpa foto');
    $this->get(route('public.image', ['greeting', 'institution']))->assertNotFound();
    DB::table('public_site_settings')->where('id', $setting->getKey())->update(['greeting_is_active' => true, 'greeting_content' => '']);
    $this->get(route('home'))->assertOk()->assertDontSee('id="greeting-heading"', false);
    $this->get(route('public.image', ['greeting', 'institution']))->assertNotFound();
    $setting->delete();
    $this->get(route('home'))->assertOk()->assertSee('Bersama Mengembangkan Potensi Mahasiswa')->assertDontSee('id="greeting-heading"', false);
});

test('structure image replacement and removal preserve hierarchy rows and previous files', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $setting = r2Setting();
    $members = OrganizationMember::orderBy('id')->get()->map->getAttributes()->all();
    $action = app(SavePublicContentAction::class);
    $saved = $action->execute('settings', $setting, $admin, ['structure_image' => UploadedFile::fake()->image('old.png'), 'structure_image_alt' => 'Ancienne structure']);
    $oldPath = $saved->getAttribute('structure_image');
    $this->actingAs($admin)->put(route('public-content.update', ['settings', $setting->getKey()]), r2SettingsPayload(['structure_image' => UploadedFile::fake()->image('new.webp'), 'structure_image_alt' => 'Struktur baru']))->assertRedirect();
    $newPath = $setting->fresh()->getAttribute('structure_image');
    expect($newPath)->not->toBe($oldPath);
    $this->get(route('public.profile', 'struktur-organisasi'))->assertOk()->assertSee('alt="Struktur baru"', false)->assertDontSee('Wakil Rektor III');
    $this->put(route('public-content.update', ['settings', $setting->getKey()]), r2SettingsPayload(['remove_structure_image' => true]))->assertRedirect();
    $this->get(route('public.profile', 'struktur-organisasi'))->assertOk()->assertSee('Bagan internal LPKA')->assertDontSee('public-structure-image');
    $this->get(route('public.image', ['structure', 'institution']))->assertNotFound();
    Storage::disk('public_media')->assertExists($oldPath);
    Storage::disk('public_media')->assertExists($newPath);
    expect(OrganizationMember::orderBy('id')->get()->map->getAttributes()->all())->toBe($members);
});

test('homepage has bounded deterministic highlights news portals service previews and working catalogue CTAs', function () {
    $category = PostCategory::create(['name' => 'Uji', 'slug' => 'uji']);
    for ($index = 1; $index <= 8; $index++) {
        Ormawa::factory()->create(['name' => 'Organisasi aktif '.$index, 'is_active' => true, 'sort_order' => $index]);
        Post::create(['category_id' => $category->getKey(), 'title' => 'Berita uji '.$index, 'slug' => 'berita-uji-'.$index, 'content' => 'Isi resmi', 'status' => 'PUBLISHED', 'published_at' => now()->subMinutes($index)]);
        QuickLink::create(['name' => 'Portal uji '.$index, 'url' => 'https://example.test/'.$index, 'is_active' => true, 'sort_order' => $index]);
    }
    Ormawa::factory()->create(['name' => 'Organisasi belum aktif']);
    foreach (['A Layanan ringkas', 'B Layanan ringkas', 'C Layanan ringkas', 'Z Katalog lengkap'] as $name) {
        ServiceType::factory()->create(['name' => $name, 'division_id' => Division::where('code', 'PMB')->value('id')]);
    }
    DB::flushQueryLog();
    DB::enableQueryLog();
    $response = $this->get(route('home'))->assertOk()->assertDontSee('Organisasi aktif 1')->assertDontSee('Organisasi aktif 6')->assertDontSee('Organisasi aktif 7')->assertDontSee('Organisasi belum aktif')
        ->assertSee('Berita uji 1')->assertSee('Berita uji 3')->assertDontSee('Berita uji 4')->assertSee('Portal uji 6')->assertDontSee('Portal uji 7')
        ->assertDontSee('A Layanan ringkas')->assertDontSee('C Layanan ringkas')->assertDontSee('Z Katalog lengkap')
        ->assertSee(route('public.services'), false)->assertSee(route('guest-submissions.tracking'), false)->assertSee('rel="noopener noreferrer external"', false);
    $queries = collect(DB::getQueryLog())->pluck('query')->implode(' ');
    DB::disableQueryLog();
    expect($queries)->not->toContain('service_types', 'downloads', 'organization_members', 'submissions', 'ormawas');
    $main = Str::between($response->getContent(), '<main id="main-content" tabindex="-1">', '</main>');
    expect(strpos($main, 'Berita terbaru'))->toBeLessThan(strpos($main, 'Agenda Terdekat'));
    $this->get(route('public.services'))->assertOk()->assertSee('Z Katalog lengkap');
    $this->get(route('guest-submissions.tracking'))->assertOk();
    $this->get(route('public.ormawas'))->assertOk()->assertSee('Organisasi aktif 8');
    expect(Schema::hasTable('agendas'))->toBeTrue();
    $response->assertSee(route('public.agendas'), false)->assertDontSee('dashboard/agenda')->assertDontSee('dashboard/reports/archive');
});
