<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserStructureRequest;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserStructureController extends Controller
{
    private const PER_PAGE = 20;

    public function index(): View
    {
        Gate::authorize('manageStructure', User::class);

        $activeEmployees = Employee::query()
            ->where('tbl_karyawan.status', 'aktif')
            ->whereHas('user', fn (Builder $query) => $query
                ->where('status', 'aktif')
                ->where('status_persetujuan', 'approved'));

        return view('users.structure', [
            'employees' => (clone $activeEmployees)
                ->with('department')
                ->orderBy('nama_lengkap')
                ->paginate(self::PER_PAGE)
                ->withQueryString(),
            'supervisors' => (clone $activeEmployees)
                ->with('department')
                ->orderBy('nama_lengkap')
                ->get(['id_karyawan', 'nama_lengkap', 'jabatan', 'id_departemen']),
        ]);
    }

    public function update(UserStructureRequest $request, Employee $employee): RedirectResponse
    {
        abort_unless($employee->status === 'aktif' && $employee->user?->isActive() && $employee->user->isApproved(), 404);

        $employee->update(['id_atasan' => $request->validated('id_atasan')]);

        return redirect()->route('users.structure.index')->with('status', 'Atasan langsung berhasil diperbarui.');
    }
}
