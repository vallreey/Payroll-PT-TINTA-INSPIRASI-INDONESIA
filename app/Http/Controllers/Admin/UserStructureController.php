<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserStructureRequest;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserStructureController extends Controller
{
    private const PER_PAGE = 20;

    public function index(Request $request): View|JsonResponse
    {
        Gate::authorize('manageStructure', User::class);

        $rawSearch = $request->query('q', '');
        $search = is_string($rawSearch) ? Str::limit(trim($rawSearch), 100, '') : '';

        $eligibleEmployees = Employee::query()
            ->where('tbl_karyawan.status', 'aktif')
            ->whereHas('user', fn (Builder $query) => $query
                ->where('status', 'aktif')
                ->where('status_persetujuan', 'approved'));

        $employees = clone $eligibleEmployees;
        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $employees->where(fn (Builder $query) => $query
                ->where('nama_lengkap', 'like', $like)
                ->orWhere('nik', 'like', $like)
                ->orWhere('jabatan', 'like', $like)
                ->orWhereHas('department', fn (Builder $department) => $department->where('nama_departemen', 'like', $like))
                ->orWhereHas('supervisor', fn (Builder $supervisor) => $supervisor
                    ->where('nama_lengkap', 'like', $like)
                    ->orWhere('nik', 'like', $like)));
        }

        $employees = $employees
            ->with('department')
            ->orderBy('nama_lengkap')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
        $viewData = [
            'employees' => $employees,
            'supervisors' => (clone $eligibleEmployees)
                ->with('department')
                ->orderBy('nama_lengkap')
                ->get(['id_karyawan', 'nama_lengkap', 'jabatan', 'id_departemen']),
            'search' => $search,
        ];

        if ($request->expectsJson()) {
            return response()->json([
                'html' => view('users.partials.structure-results', $viewData)->render(),
                'count' => $employees->total(),
            ]);
        }

        return view('users.structure', $viewData);
    }

    public function update(UserStructureRequest $request, Employee $employee): RedirectResponse
    {
        abort_unless($employee->status === 'aktif' && $employee->user?->isActive() && $employee->user->isApproved(), 404);

        $employee->update(['id_atasan' => $request->validated('id_atasan')]);

        return redirect()->route('users.structure.index', array_filter([
            'q' => $request->validated('q'),
        ], fn (?string $value) => $value !== null && $value !== ''))
            ->with('status', 'Atasan langsung berhasil diperbarui.');
    }
}
