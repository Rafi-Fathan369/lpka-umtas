<?php

use App\Models\AuditLog;
use App\Models\Division;
use App\Models\OrganizationMember;
use App\Models\User;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\PublicWebsiteSeeder;

beforeEach(function () {
    $this->seed([DivisionSeeder::class, PublicWebsiteSeeder::class]);
});

test('LPKA reference hierarchy starts at its head with three division heads and repeat seeding preserves it', function () {
    $head = OrganizationMember::where('position', 'Kepala LPKA')->sole();
    expect($head->parent_id)->toBeNull()
        ->and($head->sort_order)->toBe(1)
        ->and($head->children->pluck('position')->all())->toBe(['Kepala Bagian PMB', 'Kepala Bagian KWI', 'Kepala Bagian KAL'])
        ->and(OrganizationMember::where('position', 'Wakil Rektor III')->exists())->toBeFalse();
    $before = OrganizationMember::orderBy('id')->get()->map->getAttributes()->all();
    $this->seed(PublicWebsiteSeeder::class);
    expect(OrganizationMember::orderBy('id')->get()->map->getAttributes()->all())->toBe($before);
    $this->get(route('public.profile', 'struktur-organisasi'))->assertOk()
        ->assertSeeInOrder(['Kepala LPKA', 'Kepala Bagian PMB', 'Kepala Bagian KWI', 'Kepala Bagian KAL'])
        ->assertDontSee('Wakil Rektor III');
    $admin = User::factory()->create()->assignRole('super_admin');
    $this->actingAs($admin)->get(route('public-content.index', 'organization'))->assertOk()
        ->assertSeeInOrder(['Kepala LPKA', 'Kepala Bagian PMB', 'Kepala Bagian KWI', 'Kepala Bagian KAL'])
        ->assertSee('Posisi teratas LPKA')->assertDontSee('Wakil Rektor III');
});

test('dependent structure deletion is refused until the head is moved and other records are preserved', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $root = OrganizationMember::create(['position' => 'Wakil Rektor III', 'sort_order' => 0, 'is_active' => true]);
    $head = OrganizationMember::where('position', 'Kepala LPKA')->sole();
    $head->update(['parent_id' => $root->id]);
    $children = $head->children->map->getAttributes()->all();
    $users = User::orderBy('id')->get()->map->getAttributes()->all();
    $this->actingAs($admin)->delete(route('public-content.destroy', ['organization', $root->id]))->assertSessionHasErrors('organization');
    expect($root->fresh())->not->toBeNull()->and($head->fresh()->parent_id)->toBe($root->id);
    $this->put(route('public-content.update', ['organization', $head->id]), [
        'name' => $head->name, 'position' => $head->position, 'parent_id' => null, 'division_id' => null,
        'sort_order' => 1, 'is_active' => true,
    ])->assertRedirect();
    $this->delete(route('public-content.destroy', ['organization', $root->id]))->assertRedirect(route('public-content.index', 'organization'));
    expect($root->fresh())->toBeNull()->and($head->fresh()->parent_id)->toBeNull()
        ->and($head->fresh()->children->map->getAttributes()->all())->toBe($children)
        ->and(User::orderBy('id')->get()->map->getAttributes()->all())->toBe($users)
        ->and(AuditLog::where('event', 'PUBLIC_CONTENT_DELETED')->where('subject_id', $root->id)->count())->toBe(1);
    $this->get(route('public.profile', 'struktur-organisasi'))->assertOk()->assertDontSee('Wakil Rektor III');
});

test('nonadministrator roles cannot delete reference structure entries', function (string $role) {
    $actor = User::factory()->create(['division_id' => $role === 'kepala_bagian' ? Division::firstOrFail()->id : null])->assignRole($role);
    $member = OrganizationMember::where('position', 'Kepala Bagian PMB')->sole();
    $this->actingAs($actor)->delete(route('public-content.destroy', ['organization', $member->id]))->assertForbidden();
    expect($member->fresh())->not->toBeNull();
})->with(['mahasiswa', 'kepala_bagian', 'kepala_lpka']);

test('guests cannot delete reference structure entries', function () {
    $member = OrganizationMember::firstOrFail();
    $this->delete(route('public-content.destroy', ['organization', $member->id]))->assertRedirect(route('login'));
    expect($member->fresh())->not->toBeNull();
});
