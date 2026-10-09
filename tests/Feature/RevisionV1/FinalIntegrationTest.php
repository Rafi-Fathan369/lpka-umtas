<?php

use App\Models\Division;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\User;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\PublicWebsiteSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed([DivisionSeeder::class, PublicWebsiteSeeder::class]);
    Storage::fake('public_media');
});

test('CMS news draft scheduled publication homepage pagination detail and withdrawal work together', function () {
    $this->travelTo(now()->startOfSecond());
    $admin = User::factory()->create()->assignRole('super_admin');
    $category = PostCategory::firstOrCreate(['slug' => 'r6-fixture'], ['name' => 'Kategori fixture R6']);
    $fields = ['category_id' => $category->id, 'title' => 'Berita fixture dari CMS R6', 'slug' => 'berita-cms-r6', 'excerpt' => 'Ringkasan fixture', 'content' => '<script>private-fixture</script> Isi berita resmi fixture.', 'status' => 'DRAFT', 'published_at' => null, 'thumbnail' => UploadedFile::fake()->image('fixture.jpg'), 'thumbnail_alt' => 'Foto fixture pengujian'];
    $this->actingAs($admin)->post(route('public-content.store', 'news'), $fields)->assertRedirect(route('public-content.edit', ['news', Post::where('slug', $fields['slug'])->sole()->id]));
    $post = Post::where('slug', 'berita-cms-r6')->firstOrFail();
    $detail = route('public.article', $post->slug);
    $image = route('public.image', ['kind' => 'post', 'identifier' => $post->slug]);
    $this->actingAs(User::factory()->create()->assignRole('mahasiswa'))->get($detail)->assertNotFound();
    $this->get($image)->assertNotFound();
    unset($fields['thumbnail']);
    $fields['status'] = 'PUBLISHED';
    $fields['published_at'] = now()->addDay()->format('Y-m-d H:i:s');
    $this->actingAs($admin)->put(route('public-content.update', ['section' => 'news', 'record' => $post->id]), $fields)->assertRedirect();
    $this->get($detail)->assertNotFound();
    $this->get(route('home'))->assertOk()->assertDontSee($post->title);
    $this->travel(1)->days();
    for ($i = 0; $i < 11; $i++) {
        Post::create(['category_id' => $category->id, 'title' => 'Fixture terbit '.$i, 'slug' => 'fixture-terbit-'.$i, 'content' => 'Konten fixture.', 'status' => 'PUBLISHED', 'published_at' => now()->subMinutes($i + 1)]);
    }
    $this->get($detail)->assertOk()->assertSee('Isi berita resmi fixture.')->assertSee('&lt;script&gt;private-fixture&lt;/script&gt;', false)->assertDontSee('<script>private-fixture</script>', false);
    $this->get($image)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->get(route('home'))->assertOk()->assertSee($post->title)->assertViewHas('posts', fn ($rows) => $rows->count() === 3 && $rows->first()->id === $post->id);
    $this->get(route('public.news', ['kategori' => 'r6-fixture']))->assertOk()->assertSee($post->title)
        ->assertViewHas('posts', fn ($rows) => $rows->total() === 12 && $rows->count() === 9);
    $this->get(route('public.news', ['kategori' => 'r6-fixture', 'page' => 2]))->assertOk()
        ->assertViewHas('posts', fn ($rows) => $rows->total() === 12 && $rows->count() === 3)->assertDontSee($post->title);
    $fields['status'] = 'DRAFT';
    $this->actingAs($admin)->put(route('public-content.update', ['section' => 'news', 'record' => $post->id]), $fields)->assertRedirect();
    $this->get($detail)->assertNotFound();
    $this->get($image)->assertNotFound();
    $this->get(route('home'))->assertOk()->assertDontSee($post->title);
    expect(Storage::disk('public_media')->exists($post->fresh()->thumbnail))->toBeTrue();
    $this->travelBack();
});

test('news management does not grant publication to other roles with direct capabilities', function (string $role) {
    $actor = User::factory()->create(['division_id' => Division::where('code', 'PMB')->firstOrFail()->id])->assignRole($role);
    $actor->givePermissionTo('manage-news');
    $category = PostCategory::firstOrCreate(['slug' => 'r6-denied'], ['name' => 'Fixture']);
    $this->actingAs($actor)->post(route('public-content.store', 'news'), ['category_id' => $category->id, 'title' => 'Forbidden fixture', 'slug' => 'forbidden', 'content' => 'Forbidden', 'status' => 'PUBLISHED', 'published_at' => now()->toDateTimeString()])->assertForbidden();
    expect(Post::where('slug', 'forbidden')->exists())->toBeFalse();
})->with(['mahasiswa', 'kepala_bagian', 'kepala_lpka']);

test('final public navigation includes real revision destinations and keeps operational archives private', function () {
    $response = $this->get(route('home'))->assertOk();
    foreach (['Beranda', 'Profil', 'ORMAWA', 'Bagian', 'Layanan', 'Agenda', 'Berita', 'Kuesioner', 'Portal', 'Unduhan', 'Kontak', 'Login', 'Ajukan Layanan', 'Cek Status', 'Panduan', 'FAQ'] as $label) {
        $response->assertSee($label);
    }
    foreach (['public.ormawas', 'public.agendas', 'public.news', 'public.services', 'public.portal', 'public.downloads', 'public.contact', 'guest-submissions.tracking', 'public.guide', 'public.faq'] as $name) {
        $response->assertSee(route($name), false);
    }
    $response->assertDontSee('Arsip Administrasi')->assertDontSee('Arsip Laporan')->assertDontSee('lpka:backup')->assertDontSee('Disposisi');
    $this->get('/dashboard/persuratan')->assertRedirect(route('login'));
    $this->get('/dashboard/arsip-administrasi')->assertRedirect(route('login'));
    $this->get('/dashboard/reports/archive')->assertRedirect(route('login'));
});
