<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\DepartmentRequest;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function index(): View
    {
        Gate::authorize('manageDepartments', User::class);

        return view('users.departments.index', [
            'departments' => Department::query()
                ->with(['supervisors.user.customRole'])
                ->withCount(['employees', 'supervisors'])
                ->orderBy('nama_departemen')
                ->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('manageDepartments', User::class);

        return view('users.departments.form', [
            'department' => null,
            'supervisors' => $this->eligibleSupervisors(),
        ]);
    }

    public function store(DepartmentRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $supervisorIds = $data['supervisors'];
        unset($data['supervisors']);

        DB::transaction(function () use ($data, $supervisorIds): void {
            $department = Department::query()->create($data);
            $department->supervisors()->sync($supervisorIds);
        });

        return redirect()->route('users.departments.index')->with('status', 'Divisi berhasil ditambahkan.');
    }

    public function edit(Department $department): View
    {
        Gate::authorize('manageDepartments', User::class);

        return view('users.departments.form', [
            'department' => $department->load('supervisors'),
            'supervisors' => $this->eligibleSupervisors(),
        ]);
    }

    public function update(DepartmentRequest $request, Department $department): RedirectResponse
    {
        $data = $request->validated();
        $supervisorIds = $data['supervisors'];
        unset($data['supervisors']);

        DB::transaction(function () use ($department, $data, $supervisorIds): void {
            $department->update($data);
            $department->supervisors()->sync($supervisorIds);
        });

        return redirect()->route('users.departments.index')->with('status', 'Divisi berhasil diperbarui.');
    }

    public function destroy(Request $request, Department $department): RedirectResponse
    {
        Gate::authorize('manageDepartments', User::class);

        $hasEmployees = $department->employees()->exists();
        $data = $request->validate([
            'target_department_id' => [
                $hasEmployees ? 'required' : 'nullable',
                'integer',
                Rule::exists('tbl_departemen', 'id_departemen'),
            ],
        ], [
            'target_department_id.required' => 'Pilih divisi tujuan untuk memindahkan karyawan sebelum menghapus divisi ini.',
        ]);

        if (isset($data['target_department_id']) && (int) $data['target_department_id'] === (int) $department->id_departemen) {
            throw ValidationException::withMessages([
                'target_department_id' => 'Divisi tujuan harus berbeda dari divisi yang akan dihapus.',
            ]);
        }

        $employeesTransferred = DB::transaction(function () use ($department, $data): bool {
            $lockedDepartment = Department::query()
                ->whereKey($department->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $hasEmployees = $lockedDepartment->employees()->exists();
            if ($hasEmployees && ! isset($data['target_department_id'])) {
                throw ValidationException::withMessages([
                    'target_department_id' => 'Pilih divisi tujuan untuk memindahkan karyawan sebelum menghapus divisi ini.',
                ]);
            }

            if ($hasEmployees) {
                $target = Department::query()->findOrFail($data['target_department_id']);
                Employee::query()
                    ->where('id_departemen', $lockedDepartment->id_departemen)
                    ->update(['id_departemen' => $target->id_departemen]);
            }

            $lockedDepartment->delete();

            return $hasEmployees;
        });

        $message = $employeesTransferred
            ? 'Divisi dihapus dan karyawan dipindahkan ke divisi tujuan.'
            : 'Divisi berhasil dihapus.';

        return redirect()->route('users.departments.index')->with('status', $message);
    }

    /**
     * @return Collection<int, Employee>
     */
    private function eligibleSupervisors(): Collection
    {
        return Employee::query()
            ->where('tbl_karyawan.status', 'aktif')
            ->whereHas('user', fn ($query) => $query
                ->where('status', 'aktif')
                ->where('status_persetujuan', 'approved'))
            ->with('user.customRole')
            ->orderBy('nama_lengkap')
            ->get()
            ->filter(fn (Employee $employee) => $employee->user?->hasSupervisorApprovalAccess())
            ->values();
    }
}
