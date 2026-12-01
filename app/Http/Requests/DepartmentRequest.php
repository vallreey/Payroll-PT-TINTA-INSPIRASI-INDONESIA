<?php

namespace App\Http\Requests;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class DepartmentRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['supervisors' => $this->input('supervisors', [])]);
    }

    public function authorize(): bool
    {
        return Gate::allows('manageDepartments', User::class);
    }

    public function rules(): array
    {
        $department = $this->route('department');

        return [
            'nama_departemen' => [
                'required',
                'string',
                'max:100',
                Rule::unique('tbl_departemen', 'nama_departemen')->ignore($department?->id_departemen, 'id_departemen'),
            ],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'supervisors' => ['present', 'array'],
            'supervisors.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('tbl_karyawan', 'id_karyawan')->where('status', 'aktif'),
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $supervisorIds = $this->input('supervisors', []);
                if (! is_array($supervisorIds)) {
                    return;
                }

                $validIds = [];
                foreach ($supervisorIds as $index => $supervisorId) {
                    if (is_int($supervisorId) || (is_string($supervisorId) && filter_var($supervisorId, FILTER_VALIDATE_INT) !== false)) {
                        $validIds[$index] = (int) $supervisorId;
                    }
                }

                $employees = Employee::query()
                    ->with('user.customRole')
                    ->whereIn('id_karyawan', array_values($validIds))
                    ->get()
                    ->keyBy('id_karyawan');

                foreach ($validIds as $index => $supervisorId) {
                    $supervisor = $employees->get($supervisorId);
                    $user = $supervisor?->user;

                    if (! $user?->isActive() || ! $user->isApproved()) {
                        $validator->errors()->add("supervisors.{$index}", 'Supervisor harus memiliki akun aktif dan disetujui.');

                        continue;
                    }

                    if (! $user->hasSupervisorApprovalAccess()) {
                        $validator->errors()->add("supervisors.{$index}", 'Pilih akun yang memiliki izin melihat dan menyetujui minimal satu jenis pengajuan.');
                    }
                }
            },
        ];
    }
}
