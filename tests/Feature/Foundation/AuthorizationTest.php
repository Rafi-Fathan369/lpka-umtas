<?php

use App\Models\Division;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Route::middleware(['web', 'auth', 'permission:manage-users'])->get('/_foundation/admin', fn () => 'Authorized');
    Route::middleware(['web', 'auth', 'role:super_admin'])->get('/_foundation/role', fn () => 'Authorized');
    Route::middleware(['web', 'auth'])->get('/_foundation/divisions/{division}', function (Division $division) {
        Gate::authorize('view', $division);

        return $division->code;
    });
});

test('exactly four roles and the eighteen planned permissions are seeded idempotently', function () {
    $this->seed(RolePermissionSeeder::class);

    expect(Role::orderBy('name')->pluck('name')->all())->toBe([
        'kepala_bagian', 'kepala_lpka', 'mahasiswa', 'super_admin',
    ])->and(Permission::count())->toBe(18)
        ->and(Permission::where('guard_name', 'web')->count())->toBe(18);
});

test('the role permissions follow the planned capability boundaries', function (string $role, string $allowed, string $denied) {
    $user = User::factory()->create([
        'division_id' => $role === 'kepala_bagian' ? Division::factory()->create()->id : null,
    ]);
    $user->assignRole($role);

    expect($user->can($allowed))->toBeTrue()->and($user->can($denied))->toBeFalse();
})->with([
    ['mahasiswa', 'create-submission', 'manage-users'],
    ['super_admin', 'manage-users', 'approve-head-submission'],
    ['kepala_bagian', 'review-division-submission', 'view-all-report-archive'],
    ['kepala_lpka', 'approve-head-submission', 'manage-users'],
]);

test('super admin passes both permission middleware and administrative policies', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $subject = User::factory()->create();

    $this->actingAs($admin)->get('/_foundation/admin')->assertOk();
    $this->get('/_foundation/role')->assertOk();
    expect(Gate::forUser($admin)->allows('update', $subject))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('create', Division::class))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('undefined-ability'))->toBeFalse();
});

test('other roles cannot perform super admin operations', function (string $role) {
    $user = User::factory()->create([
        'division_id' => $role === 'kepala_bagian' ? Division::factory()->create()->id : null,
    ])->assignRole($role);

    $this->actingAs($user)->get('/_foundation/admin')->assertForbidden();
    $this->get('/_foundation/role')->assertForbidden();
    expect(Gate::forUser($user)->allows('update', User::factory()->create()))->toBeFalse();
})->with(['mahasiswa', 'kepala_bagian', 'kepala_lpka']);

test('granting manage users directly does not allow a student to assign roles', function () {
    $user = User::factory()->create()->assignRole('mahasiswa');
    $user->givePermissionTo('manage-users');

    expect(Gate::forUser($user)->allows('update', User::factory()->create()))->toBeFalse();
});

test('guests cannot access protected routes or policies', function () {
    $this->get('/_foundation/admin')->assertRedirect(route('login'));
    expect(Gate::allows('view', Division::factory()->create()))->toBeFalse();
});

test('kepala bagian can access only their own division even when the url id changes', function () {
    $own = Division::factory()->create();
    $other = Division::factory()->create();
    $head = User::factory()->create(['division_id' => $own->id])->assignRole('kepala_bagian');

    $this->actingAs($head)->get('/_foundation/divisions/'.$own->id)->assertOk();
    $this->get('/_foundation/divisions/'.$other->id)->assertForbidden();
});

test('extra permissions cannot bypass kepala bagian division isolation', function () {
    $head = User::factory()->create(['division_id' => Division::factory()->create()->id])
        ->assignRole('kepala_bagian');
    $head->givePermissionTo('view-all-report-archive');

    $this->actingAs($head)->get('/_foundation/divisions/'.Division::factory()->create()->id)->assertForbidden();
});

test('super admin and kepala lpka can view all divisions', function (string $role) {
    $user = User::factory()->create()->assignRole($role);
    $this->actingAs($user)->get('/_foundation/divisions/'.Division::factory()->create()->id)->assertOk();
})->with(['super_admin', 'kepala_lpka']);

test('mahasiswa cannot read administrative divisions', function () {
    $user = User::factory()->create()->assignRole('mahasiswa');
    $this->actingAs($user)->get('/_foundation/divisions/'.Division::factory()->create()->id)->assertForbidden();
});

test('inactive super admin is denied by middleware and gate', function () {
    $user = User::factory()->create(['is_active' => false])->assignRole('super_admin');
    $this->actingAs($user)->get('/_foundation/admin')->assertForbidden();
    expect($user->can('manage-users'))->toBeFalse()
        ->and(Gate::forUser($user)->allows('create', User::class))->toBeFalse();
});
