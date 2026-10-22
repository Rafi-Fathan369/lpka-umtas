<?php

namespace App\Http\Controllers\Users;

use App\Actions\Users\AssignUserRoleAction;
use App\Actions\Users\CreateUserAccountAction;
use App\Actions\Users\DeleteUserAccountAction;
use App\Actions\Users\RequestUserPasswordResetAction;
use App\Actions\Users\SaveRolePermissionsAction;
use App\Actions\Users\SaveUserAccountAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Users\CreateUserAccountRequest;
use App\Http\Requests\Users\DeleteUserAccountRequest;
use App\Http\Requests\Users\ManageUserRequest;
use App\Http\Requests\Users\SaveRolePermissionsRequest;
use App\Http\Requests\Users\UserIndexRequest;
use App\Models\Division;
use App\Models\User;
use App\Services\Users\AdminAccountGuard;
use App\Services\Users\PermissionPresentation;
use App\Services\Users\UserManagementQuery;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;

class UserManagementController extends Controller
{
    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('users.create', ['divisions' => Division::active()->orderBy('name')->get(['id', 'name', 'code']), 'roleNames' => AdminAccountGuard::ROLES]);
    }

    public function store(CreateUserAccountRequest $request, CreateUserAccountAction $action): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $user = $action->execute($actor, $request->validated() + ['password_confirmation' => $request->input('password_confirmation')]);

        return to_route('users.edit', $user)->with('status', 'Akun berhasil dibuat. Email tetap memerlukan verifikasi oleh pemilik akun.');
    }

    public function destroy(DeleteUserAccountRequest $request, User $user, DeleteUserAccountAction $action): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $retained = $action->execute($actor, $user, $request->string('confirm_name')->toString());
        if ($actor->is($user)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return to_route('login');
        }

        return to_route('users.index')->with('status', $retained ? 'Akun dihapus dari akses aktif (soft delete). Riwayat, identitas pemeriksa dan dokumen tetap dipertahankan.' : 'Akun tanpa relasi historis dihapus permanen. Audit tindakan tetap dipertahankan.');
    }

    public function index(UserIndexRequest $request, UserManagementQuery $query): View
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        return view('users.index', ['users' => $query->execute($actor, $request->validated()), 'filters' => $request->validated(),
            'divisions' => Division::orderBy('name')->get(['id', 'name', 'code']), 'roleNames' => AdminAccountGuard::ROLES,
            'roleCounts' => $query->roleCounts($actor)]);
    }

    public function access(): View
    {
        Gate::authorize('viewAny', User::class);

        return view('users.access', ['roles' => Role::where('guard_name', 'web')->whereIn('name', AdminAccountGuard::ROLES)->with('permissions:id,name')->orderBy('id')->get(),
            'groups' => app(PermissionPresentation::class)->groups()]);
    }

    public function permissions(SaveRolePermissionsRequest $request, string $roleName, SaveRolePermissionsAction $action): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $action->execute($actor, $roleName, $request->validated('permissions', []));

        return to_route('users.access')->with('status', 'Hak akses role diperbarui dan dicatat. Batas policy, kepemilikan dan bagian tetap berlaku.');
    }

    public function show(User $user): View
    {
        Gate::authorize('viewAny', User::class);
        $user->load(['roles.permissions', 'permissions', 'division']);

        return view('users.show', ['subject' => $user]);
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);
        $user->load(['roles', 'division']);

        return view('users.edit', ['subject' => $user, 'divisions' => Division::active()->orderBy('name')->get(['id', 'name', 'code']), 'roleNames' => AdminAccountGuard::ROLES]);
    }

    public function update(ManageUserRequest $request, User $user, SaveUserAccountAction $action): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $action->execute($actor, $user, $request->validated());

        return $this->redirect($actor, $user, 'Data akun diperbarui. Perubahan email memerlukan verifikasi kembali.');
    }

    public function role(ManageUserRequest $request, User $user, AssignUserRoleAction $action): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $action->handle($actor, $user, $request->string('role')->toString(), $request->filled('division_id') ? $request->integer('division_id') : null);

        return $this->redirect($actor, $user, 'Role dan bagian diperbarui. Keputusan historis tetap dipertahankan.');
    }

    public function resetPassword(ManageUserRequest $request, User $user, RequestUserPasswordResetAction $action): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $action->execute($actor, $user);

        return $this->redirect($actor, $user, 'Permintaan reset dikirim ke email akun. Pengguna menetapkan password melalui tautan tersebut.');
    }

    private function redirect(User $actor, User $subject, string $message): RedirectResponse
    {
        $freshActor = $actor->fresh();
        if ($freshActor instanceof User && $freshActor->hasVerifiedEmail() && Gate::forUser($freshActor)->allows('viewAny', User::class)) {
            return to_route('users.edit', $subject)->with('status', $message);
        }

        return to_route('dashboard')->with('status', $message);
    }
}
