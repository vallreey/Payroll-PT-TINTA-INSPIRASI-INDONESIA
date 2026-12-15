<?php

namespace App\Http\Requests;

use App\Models\Employee;
use App\Models\User;
use App\Models\UserRole;
use App\Support\EmployeeDocumentTypes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

/** Validasi form tambah/ubah karyawan. Route tanpa {employee} = tambah; dengan {employee} = ubah. */
class EmployeeRequest extends FormRequest
{
    // Karyawan yang sedang diubah (null saat menambah)
    private function target(): ?Employee
    {
        return $this->route('employee');
    }

    public function authorize(): bool
    {
        $target = $this->target();

        return $target
            ? Gate::allows('update', $target)
            : Gate::allows('create', Employee::class);
    }

    protected function prepareForValidation(): void
    {
        if ($this->boolean('payroll_components_present') && ! $this->has('payroll_components')) {
            $this->merge(['payroll_components' => []]);
        }

        $components = $this->input('payroll_components');
        if (! is_array($components)) {
            return;
        }

        foreach ($components as &$component) {
            if (is_array($component) && is_array($component['rules'] ?? null)) {
                usort($component['rules'], fn ($a, $b) => (int) (is_array($a) ? ($a['count'] ?? 0) : 0)
                    <=> (int) (is_array($b) ? ($b['count'] ?? 0) : 0));
            }
        }
        unset($component);

        $this->merge(['payroll_components' => $components]);
    }

    public function rules(): array
    {
        $target = $this->target();
        $documentSettings = EmployeeDocumentTypes::settings();

        $rules = [
            'nik' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9.\-\/]+$/',
                Rule::unique('tbl_karyawan', 'nik')->ignore($target?->id_karyawan, 'id_karyawan')],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'jenis_kelamin' => ['nullable', Rule::in(array_keys(Employee::GENDER))],
            'tanggal_lahir' => ['nullable', 'date', 'before:today'],
            'no_telepon' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'id_departemen' => ['nullable', 'integer', 'exists:tbl_departemen,id_departemen'],
            'id_atasan' => ['nullable', 'integer', Rule::exists('tbl_karyawan', 'id_karyawan')->where('status', 'aktif')],
            'tanggal_masuk' => ['nullable', 'date'],
            'status_kepegawaian' => ['required', Rule::in(array_keys(Employee::STATUS_KEPEGAWAIAN))],
            'sisa_cuti' => ['nullable', 'integer', 'min:0', 'max:365'],
            'kuota_cuti_tahunan' => ['nullable', 'integer', 'min:0', 'max:365'],
            'gaji_pokok' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'payroll_components_present' => ['sometimes', 'accepted'],
            'payroll_components' => ['sometimes', 'array', 'max:30'],
            'payroll_components.*.key' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9_-]+$/', 'distinct'],
            'payroll_components.*.name' => ['required', 'string', 'max:80'],
            'payroll_components.*.category' => ['required', Rule::in(['earning', 'deduction'])],
            'payroll_components.*.type' => ['required', Rule::in(['monthly', 'per_period', 'attendance'])],
            'payroll_components.*.amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'payroll_components.*.period' => ['nullable', 'date_format:Y-m'],
            'payroll_components.*.attendance_metric' => ['nullable', Rule::in(['late', 'absence'])],
            'payroll_components.*.rules' => ['nullable', 'array', 'max:30'],
            'payroll_components.*.rules.*.count' => ['required', 'integer', 'between:1,365', 'distinct'],
            'payroll_components.*.rules.*.amount' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'nama_bank' => ['nullable', 'string', 'max:100'],
            'no_rekening' => ['nullable', 'string', 'max:50', 'regex:/^[0-9\-\s]+$/'],
            'nama_pemilik_rekening' => ['nullable', 'string', 'max:150'],
        ];
        $documentFields = ['dokumen_ktp' => 'ktp'];
        foreach (array_keys($documentSettings) as $key) {
            if ($key !== 'ktp') {
                $documentFields[$key] = $key;
            }
        }
        foreach ($documentFields as $field => $settingKey) {
            $setting = $documentSettings[$settingKey];
            if ($setting['enabled']) {
                $rules[$field] = ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:'.($setting['max_mb'] * 1024)];
            }
        }

        // Akun login hanya dibuat saat menambah karyawan baru
        if (! $target) {
            $rules['email'] = ['required', 'email:rfc', 'max:150', Rule::unique('tbl_pengguna', 'email')];
            $rules['password'] = ['required', 'string', 'max:72', Password::min(8)->letters()->numbers()];

            // Peran hanya dibaca bila pengguna berhak memilihnya (Super Admin); selain itu diabaikan
            if (Gate::allows('chooseRole', Employee::class)) {
                $builtInRoles = array_filter(array_keys(User::ROLES), fn (string $role) => $role !== 'super_admin');
                $rules['role'] = ['nullable', Rule::in(array_merge($builtInRoles, UserRole::query()->where('is_builtin', false)->pluck('slug')->all()))];
            }
        }

        if ($target && Gate::allows('chooseRole', Employee::class) && ! $target->user?->isSuperAdmin()) {
            $builtInRoles = array_filter(array_keys(User::ROLES), fn (string $role) => $role !== 'super_admin');
            $rules['role'] = ['sometimes', 'required', Rule::in(array_merge($builtInRoles, UserRole::query()->where('is_builtin', false)->pluck('slug')->all()))];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'nik.unique' => 'Employee ID (NIK) sudah dipakai karyawan lain.',
            'nik.regex' => 'Employee ID hanya boleh berisi huruf, angka, titik, strip, dan garis miring.',
            'email.unique' => 'Email sudah terdaftar.',
            'no_telepon.regex' => 'Nomor telepon hanya boleh berisi angka dan tanda + - ( ).',
            'no_rekening.regex' => 'Nomor rekening hanya boleh berisi angka dan strip.',
            'tanggal_lahir.before' => 'Tanggal lahir harus sebelum hari ini.',
            'dokumen_ktp.mimes' => 'Scan KTP harus berformat JPG, PNG, atau PDF.',
            'dokumen_ktp.max' => 'Ukuran scan KTP melebihi batas yang dikonfigurasi.',
            'lamaran.mimes' => 'Lamaran kerja harus berformat JPG, PNG, atau PDF.',
            'lamaran.max' => 'Ukuran lamaran kerja melebihi batas yang dikonfigurasi.',
            'jaminan_bpkb.mimes' => 'Jaminan BPKB harus berformat JPG, PNG, atau PDF.',
            'jaminan_bpkb.max' => 'Ukuran jaminan BPKB melebihi batas yang dikonfigurasi.',
            'jaminan_ijazah.mimes' => 'Jaminan ijazah harus berformat JPG, PNG, atau PDF.',
            'jaminan_ijazah.max' => 'Ukuran jaminan ijazah melebihi batas yang dikonfigurasi.',
            'kk.mimes' => 'Kartu Keluarga harus berformat JPG, PNG, atau PDF.',
            'kk.max' => 'Ukuran Kartu Keluarga melebihi batas yang dikonfigurasi.',
        ];
    }

    // Mencegah atasan melingkar (A atasan B, B atasan A) dan menjadi atasan diri sendiri
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $target = $this->target();
                $bossId = (int) $this->input('id_atasan');
                $documentSettings = EmployeeDocumentTypes::settings();

                if (! Gate::allows('viewSensitive', Employee::class)) {
                    $sensitiveFields = ['gaji_pokok', 'payroll_components', 'payroll_components_present', 'nama_bank', 'no_rekening', 'nama_pemilik_rekening'];
                    foreach ($sensitiveFields as $field) {
                        if ($this->exists($field)) {
                            $validator->errors()->add($field, 'Anda tidak memiliki izin untuk mengubah data sensitif.');
                        }
                    }

                    if ($this->hasFile('dokumen_ktp')) {
                        $validator->errors()->add('dokumen_ktp', 'Anda tidak memiliki izin untuk mengubah dokumen sensitif.');
                    }
                    foreach (array_keys($documentSettings) as $documentField) {
                        if ($documentField === 'ktp') {
                            continue;
                        }
                        if ($this->hasFile($documentField)) {
                            $validator->errors()->add($documentField, 'Anda tidak memiliki izin untuk mengubah dokumen sensitif.');
                        }
                    }
                }

                foreach ((array) $this->input('payroll_components', []) as $index => $component) {
                    if (! is_array($component)) {
                        continue;
                    }

                    $type = $component['type'] ?? null;
                    if (in_array($type, ['monthly', 'per_period'], true) && ! is_numeric($component['amount'] ?? null)) {
                        $validator->errors()->add("payroll_components.$index.amount", 'Isi nominal untuk komponen ini.');
                    }
                    if ($type === 'per_period' && empty($component['period'])) {
                        $validator->errors()->add("payroll_components.$index.period", 'Pilih periode berlakunya nominal ini.');
                    }
                    if ($type === 'attendance') {
                        if (! in_array($component['attendance_metric'] ?? null, ['late', 'absence'], true)) {
                            $validator->errors()->add("payroll_components.$index.attendance_metric", 'Pilih dasar ambang kehadiran.');
                        }
                        if (empty($component['rules']) || ! is_array($component['rules'])) {
                            $validator->errors()->add("payroll_components.$index.rules", 'Tambahkan minimal satu ambang kehadiran.');
                        }
                    }
                }

                if (! $bossId) {
                    return;
                }

                $supervisor = Employee::query()->with('user')->find($bossId);
                if (! $supervisor?->user?->isActive() || ! $supervisor->user->isApproved()) {
                    $validator->errors()->add('id_atasan', 'Atasan harus merupakan karyawan dengan akun aktif dan disetujui.');

                    return;
                }

                if (! $target) {
                    return;
                }

                if ($target->wouldCreateSupervisorCycle($supervisor)) {
                    $validator->errors()->add('id_atasan', 'Atasan yang dipilih berada di bawah karyawan ini (rantai atasan melingkar).');
                }
            },
        ];
    }
}
