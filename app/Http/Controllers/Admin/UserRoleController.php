<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRoleRequest;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserRoleController extends Controller
{
    public function index(): View
    {
        Gate::authorize('manageRoles', User::class);

        $roles = UserRole::query()->withCount('users')->orderByDesc('is_builtin')->orderBy('nama_role')->get();
        $builtinUserCounts = User::query()
            ->whereNull('id_role')
            ->whereIn('role', array_keys(User::ROLES))
            ->selectRaw('role, count(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        foreach ($roles->where('is_builtin') as $role) {
            $role->users_count = (int) $builtinUserCounts->get($role->slug, 0);
        }

        return view('users.roles.index', [
            'roles' => $roles->sortBy('nama_role')->values(),
            'scopes' => UserRole::DATA_SCOPES,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('manageRoles', User::class);

        return view('users.roles.form', [
            'role' => null,
            'permissionGroups' => UserRole::PERMISSION_GROUPS,
            'scopes' => UserRole::DATA_SCOPES,
        ]);
    }

    public function store(UserRoleRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = Str::slug($data['nama_role'], '_');

        UserRole::query()->create($data);

        return redirect()->route('users.roles.index')->with('status', 'Role baru berhasil dibuat.');
    }

    public function edit(UserRole $role): View
    {
        Gate::authorize('manageRoles', User::class);

        $role->loadCount('users');
        if ($role->is_builtin) {
            $role->users_count = User::query()->whereNull('id_role')->where('role', $role->slug)->count();
        }

        return view('users.roles.form', [
            'role' => $role,
            'permissionGroups' => UserRole::PERMISSION_GROUPS,
            'scopes' => UserRole::DATA_SCOPES,
        ]);
    }

    public function update(UserRoleRequest $request, UserRole $role): RedirectResponse
    {
        $role->update($request->validated());

        return redirect()->route('users.roles.index')->with('status', 'Pengaturan role berhasil diperbarui.');
    }

    public function destroy(UserRole $role): RedirectResponse
    {
        Gate::authorize('manageRoles', User::class);

        if ($role->is_builtin) {
            return back()->with('error', 'Role bawaan tidak dapat dihapus.');
        }

        if ($role->users()->exists()) {
            return back()->with('error', 'Role tidak dapat dihapus selama masih digunakan oleh akun.');
        }

        $role->delete();

        return redirect()->route('users.roles.index')->with('status', 'Role berhasil dihapus.');
    }
}
