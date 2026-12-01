<?php

namespace App\Policies;

use App\Models\Employee;
use App\Models\User;

/** Hak akses data karyawan. Ditemukan otomatis oleh Laravel (nama Employee -> EmployeePolicy). */
class EmployeePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('employees.view');
    }

    // Boleh melihat bila peran sesuai dan karyawan ada dalam cakupan organisasi pengguna.
    public function view(User $user, Employee $employee): bool
    {
        return $this->viewAny($user)
            && Employee::query()->visibleTo($user)->whereKey($employee->getKey())->exists();
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('employees.create');
    }

    public function update(User $user, Employee $employee): bool
    {
        return $user->hasPermission('employees.update')
            && Employee::query()->visibleTo($user)->whereKey($employee->getKey())->exists();
    }

    // Aktif/nonaktifkan: hanya pengelola, dan tidak boleh untuk akun sendiri
    public function toggleStatus(User $user, Employee $employee): bool
    {
        return $this->update($user, $employee) && $employee->id_pengguna !== $user->id_pengguna;
    }

    public function viewSensitive(User $user): bool
    {
        return $user->hasPermission('employees.sensitive');
    }

    // Hanya Super Admin yang boleh menentukan peran akun saat membuat karyawan baru
    public function chooseRole(User $user): bool
    {
        return $user->isSuperAdmin();
    }
}
