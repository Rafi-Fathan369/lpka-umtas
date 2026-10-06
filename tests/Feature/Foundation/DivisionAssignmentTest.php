<?php

use App\Actions\Users\AssignUserRoleAction;
use App\Models\Division;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DevelopmentSuperAdminSeeder;
use Database\Seeders\DivisionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

test('division seeding creates exactly the three specified records and can be repeated', function () {
    $this->seed(DivisionSeeder::class);
    $this->seed(DivisionSeeder::class);

    expect(Division::orderBy('code')->pluck('name', 'code')->all())->toBe([
        'KAL' => 'Konseling dan Alumni',
        'KWI' => 'Kewirausahaan dan Inkubator Bisnis',
        'PMB' => 'Penalaran, Minat dan Bakat',
    ])->and(Division::active()->count())->toBe(3);
});

test('users and divisions have reciprocal relationships and casts', function () {
    $division = Division::factory()->create();
    $user = User::factory()->create(['division_id' => $division->id, 'nim' => '01234', 'phone' => '081234']);

    expect($user->division->is($division))->toBeTrue()
        ->and($division->users->sole()->is($user))->toBeTrue()
        ->and($user->is_active)->toBeTrue()->and($user->nim)->toBe('01234');
});

test('kepala bagian role assignment requires an active division', function (string $method, string $divisionState) {
    $division = match ($divisionState) {
        'active' => Division::factory()->create(),
        'inactive' => Division::factory()->create(['is_active' => false]),
        default => null,
    };
    $user = User::factory()->create(['division_id' => $division?->id])->assignRole('mahasiswa');

    if ($divisionState !== 'active') {
        expect(fn () => $user->{$method}('kepala_bagian'))->toThrow(ValidationException::class);
        expect($user->fresh()->hasRole('mahasiswa'))->toBeTrue()
            ->and($user->fresh()->hasRole('kepala_bagian'))->toBeFalse();
    } else {
        $user->{$method}('kepala_bagian');
        expect($user->fresh()->hasRole('kepala_bagian'))->toBeTrue();
    }
})->with(['assignRole', 'syncRoles'])->with(['none', 'inactive', 'active']);

test('role object and collection assignments also require a division', function () {
    $user = User::factory()->create();
    $role = Role::findByName('kepala_bagian');

    expect(fn () => $user->assignRole($role))->toThrow(ValidationException::class);
    expect(fn () => $user->syncRoles(collect([$role])))->toThrow(ValidationException::class);
});

test('an existing kepala bagian cannot have their division cleared', function () {
    $user = User::factory()->create(['division_id' => Division::factory()->create()->id])
        ->assignRole('kepala_bagian');

    expect(fn () => $user->update(['division_id' => null]))->toThrow(ValidationException::class);
    expect($user->fresh()->division_id)->not->toBeNull();
});

test('the other roles allow a nullable division', function (string $role) {
    $user = User::factory()->create()->assignRole($role);
    expect($user->division_id)->toBeNull()->and($user->canAccessApplication())->toBeTrue();
})->with(['mahasiswa', 'super_admin', 'kepala_lpka']);

test('invalid kepala bagian records fail closed at the authorization boundary', function () {
    $user = User::factory()->create(['division_id' => Division::factory()->create()->id])
        ->assignRole('kepala_bagian');
    // Simulate legacy data or a raw database write that bypassed model validation.
    DB::table('users')->where('id', $user->id)->update(['division_id' => null]);
    $user->refresh();

    expect($user->can('review-division-submission'))->toBeFalse();
    $this->actingAs($user)->get(route('dashboard'))->assertForbidden();
});

test('deactivating a division blocks its kepala bagian', function () {
    $division = Division::factory()->create();
    $user = User::factory()->create(['division_id' => $division->id])->assignRole('kepala_bagian');
    $division->update(['is_active' => false]);

    expect($user->canAccessApplication())->toBeFalse();
    $this->actingAs($user)->get(route('dashboard'))->assertForbidden();
});

test('super admin can assign and remove the division-bound role transactionally', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $subject = User::factory()->create()->assignRole('mahasiswa');
    $division = Division::factory()->create();
    $action = app(AssignUserRoleAction::class);

    $subject = $action->handle($admin, $subject, 'kepala_bagian', $division->id);
    expect($subject->getRoleNames()->all())->toBe(['kepala_bagian'])
        ->and($subject->division_id)->toBe($division->id);

    $subject = $action->handle($admin, $subject, 'mahasiswa');
    expect($subject->getRoleNames()->all())->toBe(['mahasiswa'])->and($subject->division_id)->toBeNull();
});

test('role action rejects missing or inactive divisions without changing the user', function (bool $inactive) {
    $admin = User::factory()->create()->assignRole('super_admin');
    $subject = User::factory()->create()->assignRole('mahasiswa');
    $divisionId = $inactive ? Division::factory()->create(['is_active' => false])->id : null;

    expect(fn () => app(AssignUserRoleAction::class)->handle($admin, $subject, 'kepala_bagian', $divisionId))
        ->toThrow(ValidationException::class);
    expect($subject->fresh()->getRoleNames()->all())->toBe(['mahasiswa']);
})->with([false, true]);

test('role action rejects unsupported division-specific roles', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $subject = User::factory()->create();

    expect(fn () => app(AssignUserRoleAction::class)->handle($admin, $subject, 'kepala_penalaran'))
        ->toThrow(ValidationException::class);
});

test('non administrators cannot invoke role assignment', function () {
    $student = User::factory()->create()->assignRole('mahasiswa');
    $student->givePermissionTo('manage-users');

    expect(fn () => app(AssignUserRoleAction::class)->handle($student, $student, 'super_admin'))
        ->toThrow(AuthorizationException::class);
    expect($student->fresh()->getRoleNames()->all())->toBe(['mahasiswa']);
});

test('development admin seeding preserves credentials on subsequent runs', function () {
    $this->seed(DatabaseSeeder::class);
    $admin = User::where('email', 'super-admin@lpka.test')->firstOrFail();
    $passwordHash = $admin->password;
    $this->seed(DatabaseSeeder::class);

    expect(User::where('email', 'super-admin@lpka.test')->count())->toBe(1)
        ->and($admin->fresh()->password)->toBe($passwordHash)
        ->and($admin->hasRole('super_admin'))->toBeTrue()
        ->and($admin->hasVerifiedEmail())->toBeTrue();
});

test('development credentials are not seeded in production', function () {
    app()->detectEnvironment(fn () => 'production');
    $this->artisan('db:seed', ['--class' => DevelopmentSuperAdminSeeder::class])
        ->expectsConfirmation('Are you sure you want to run this command?', 'yes')
        ->assertExitCode(0);
    expect(User::where('email', 'super-admin@lpka.test')->exists())->toBeFalse();
});
