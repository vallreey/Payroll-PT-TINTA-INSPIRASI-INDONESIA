<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UserRoleRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'permissions' => $this->input('permissions', []),
        ]);
    }

    public function authorize(): bool
    {
        return Gate::allows('manageRoles', User::class);
    }

    public function rules(): array
    {
        $role = $this->route('role');
        $dataScopes = $role?->slug === 'super_admin' ? ['all'] : array_keys(UserRole::DATA_SCOPES);

        return [
            'nama_role' => [
                'required',
                'string',
                'max:100',
                Rule::unique('user_roles', 'nama_role')->ignore($role?->id_role, 'id_role'),
            ],
            'permissions' => ['present', 'array'],
            'permissions.*' => ['required', 'string', Rule::in(UserRole::permissionKeys())],
            'data_scope' => ['required', Rule::in($dataScopes)],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $role = $this->route('role');
                if ($role) {
                    if ($role->is_builtin && $this->input('nama_role') !== $role->nama_role) {
                        $validator->errors()->add('nama_role', 'Nama role bawaan tidak dapat diubah.');
                    }

                    return;
                }

                $slug = Str::slug((string) $this->input('nama_role'), '_');
                if ($slug === '') {
                    $validator->errors()->add('nama_role', 'Nama role harus menghasilkan kode yang valid.');

                    return;
                }

                if ($slug === 'lainnya' || array_key_exists($slug, User::ROLES) || UserRole::query()->where('slug', $slug)->exists()) {
                    $validator->errors()->add('nama_role', 'Nama role ini sudah digunakan atau berbenturan dengan role bawaan.');
                }
            },
        ];
    }
}
