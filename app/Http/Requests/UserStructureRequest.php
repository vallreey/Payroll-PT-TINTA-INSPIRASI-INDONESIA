<?php

namespace App\Http\Requests;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UserStructureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('manageStructure', User::class)
            && $this->route('employee') instanceof Employee;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'id_atasan' => [
                'present',
                'nullable',
                'integer',
                Rule::exists('tbl_karyawan', 'id_karyawan')->where('status', 'aktif'),
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $employee = $this->route('employee');
                $managerId = $this->input('id_atasan');

                if (! $employee instanceof Employee || ! is_numeric($managerId)) {
                    return;
                }

                $manager = Employee::query()->with('user')->find((int) $managerId);
                if (! $manager?->user?->isActive() || ! $manager->user->isApproved()) {
                    $validator->errors()->add('id_atasan', 'Atasan harus merupakan karyawan dengan akun aktif dan disetujui.');

                    return;
                }

                if ($employee->wouldCreateSupervisorCycle($manager)) {
                    $validator->errors()->add('id_atasan', 'Atasan yang dipilih berada di bawah karyawan ini atau membentuk rantai melingkar.');
                }
            },
        ];
    }
}
