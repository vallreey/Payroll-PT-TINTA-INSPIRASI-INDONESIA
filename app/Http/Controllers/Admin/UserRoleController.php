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

        return view('users.roles.index', [
            'roles' => UserRole::query()->withCount('users')->orderBy('nama_role')->get(),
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

        return view('users.roles.form', [
            'role' => $role->loadCount('users'),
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

        if ($role->users()->exists()) {
            return back()->with('error', 'Role tidak dapat dihapus selama masih digunakan oleh akun.');
        }

        $role->delete();

        return redirect()->route('users.roles.index')->with('status', 'Role berhasil dihapus.');
    }
}
