<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\LeaveCategory;
use App\Models\LeaveSetting;
use App\Models\LeaveType;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LeaveSettingsController extends Controller
{
    public function index(): View
    {
        $employees = Employee::query()
            ->orderBy('nama_lengkap')
            ->get(['id_karyawan', 'nik', 'nama_lengkap', 'kuota_cuti_tahunan']);
        $types = LeaveType::query()->with('categories')->withCount('requests')->orderBy('nama')->get();

        return view('settings.leaves', [
            'settings' => LeaveSetting::current(),
            'types' => $types->where('aktif', true)->values(),
            'inactiveTypes' => $types->where('aktif', false)->values(),
            'roles' => User::ROLES + UserRole::query()->where('is_builtin', false)->orderBy('nama_role')->pluck('nama_role', 'slug')->all(),
            'employees' => $employees,
            'customQuotaEmployees' => $employees->filter(fn (Employee $employee) => $employee->kuota_cuti_tahunan !== null),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kuota_tahunan_default' => ['required', 'integer', 'min:0', 'max:365'],
            'batas_hari_mundur' => ['required', 'integer', 'min:0', 'max:365'],
            'batas_rentang_hari' => ['required', 'integer', 'min:1', 'max:365'],
            'ukuran_dokumen_maks_kb' => ['required', 'integer', 'min:1', 'max:20480'],
            'kuota_berdasarkan_role' => ['sometimes', 'nullable', 'array:'.implode(',', $this->roleKeys())],
            'kuota_berdasarkan_role.*' => ['nullable', 'integer', 'min:0', 'max:365'],
        ]);

        if (array_key_exists('kuota_berdasarkan_role', $data)) {
            $data['kuota_berdasarkan_role'] = collect($data['kuota_berdasarkan_role'] ?? [])
                ->reject(fn ($quota) => $quota === null || $quota === '')
                ->map(fn ($quota) => (int) $quota)
                ->all();
        }

        LeaveSetting::current()->update($data);

        return back()->with('status', 'Pengaturan izin dan cuti disimpan.');
    }

    public function storeRoleQuota(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::in($this->roleKeys())],
            'kuota' => ['required', 'integer', 'min:0', 'max:365'],
        ]);

        $settings = LeaveSetting::current();
        $roleQuotas = $settings->kuota_berdasarkan_role ?? [];
        $roleQuotas[$data['role']] = (int) $data['kuota'];
        $settings->update(['kuota_berdasarkan_role' => $roleQuotas]);

        return back()->with('status', 'Kuota khusus role disimpan.');
    }

    public function deleteRoleQuota(string $role): RedirectResponse
    {
        $settings = LeaveSetting::current();
        $roleQuotas = $settings->kuota_berdasarkan_role ?? [];

        abort_unless(array_key_exists($role, $roleQuotas), 404);

        unset($roleQuotas[$role]);
        $settings->update(['kuota_berdasarkan_role' => $roleQuotas]);

        return back()->with('status', 'Kuota khusus role dihapus.');
    }

    /**
     * @return list<string>
     */
    private function roleKeys(): array
    {
        return array_merge(array_keys(User::ROLES), UserRole::query()->where('is_builtin', false)->pluck('slug')->all());
    }

    public function storeEmployeeQuota(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:tbl_karyawan,id_karyawan'],
            'kuota' => ['required', 'integer', 'min:0', 'max:365'],
        ]);

        Employee::query()->findOrFail($data['employee_id'])->update([
            'kuota_cuti_tahunan' => $data['kuota'],
        ]);

        return back()->with('status', 'Kuota khusus karyawan disimpan.');
    }

    public function deleteEmployeeQuota(Employee $employee): RedirectResponse
    {
        abort_if($employee->kuota_cuti_tahunan === null, 404);

        $employee->update(['kuota_cuti_tahunan' => null]);

        return back()->with('status', 'Kuota khusus karyawan dihapus.');
    }

    public function storeType(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100', Rule::unique('tbl_jenis_izin_cuti', 'nama')],
        ]);

        $code = trim(Str::limit(Str::slug($data['nama'], '_'), 50, ''), '_');
        if ($code === '' || LeaveType::query()->where('kode', $code)->exists()) {
            throw ValidationException::withMessages([
                'nama' => 'Nama jenis ini menghasilkan kode yang sudah digunakan. Pilih nama lain.',
            ]);
        }

        LeaveType::create([
            'kode' => $code,
            'nama' => $data['nama'],
            'kategori_wajib' => false,
            'aktif' => true,
        ]);

        return back()->with('status', 'Jenis pengajuan ditambahkan.');
    }

    public function updateType(Request $request, LeaveType $type): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100', Rule::unique('tbl_jenis_izin_cuti', 'nama')->ignore($type->id_jenis, 'id_jenis')],
            'kategori_wajib' => ['required', 'boolean'],
            'aktif' => ['required', 'boolean'],
        ]);

        if ($data['aktif'] && $data['kategori_wajib'] && ! $type->categories()->where('aktif', true)->exists()) {
            throw ValidationException::withMessages([
                'jenis' => 'Jenis aktif yang mewajibkan kategori harus memiliki minimal satu kategori aktif.',
            ]);
        }
        if (! $data['aktif'] && $type->aktif
            && LeaveType::query()->active()->whereKeyNot($type->id_jenis)->doesntExist()) {
            throw ValidationException::withMessages([
                'jenis' => 'Minimal satu jenis pengajuan harus tetap aktif.',
            ]);
        }

        $type->update($data);

        return back()->with('status', 'Jenis pengajuan diperbarui.');
    }

    public function deleteType(LeaveType $type): RedirectResponse
    {
        if ($type->requests()->exists()) {
            throw ValidationException::withMessages([
                'jenis' => 'Jenis ini sudah digunakan pada riwayat pengajuan. Nonaktifkan jenis tersebut agar riwayat tetap tersimpan.',
            ]);
        }

        $type->delete();

        return back()->with('status', 'Jenis pengajuan dihapus.');
    }

    public function storeCategory(Request $request, LeaveType $type): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100', Rule::unique('tbl_kategori_izin_cuti', 'nama')->where('id_jenis', $type->id_jenis)],
            'potong_kuota' => ['required', 'boolean'],
            'wajib_dokumen_setelah_hari' => ['nullable', 'integer', 'min:0', 'max:365'],
        ]);

        $type->categories()->create($data + ['aktif' => true]);

        return back()->with('status', 'Kategori pengajuan ditambahkan.');
    }

    public function updateCategory(Request $request, LeaveCategory $category): RedirectResponse
    {
        $data = $request->validate([
            'nama' => [
                'required',
                'string',
                'max:100',
                Rule::unique('tbl_kategori_izin_cuti', 'nama')
                    ->where('id_jenis', $category->id_jenis)
                    ->ignore($category->id_kategori, 'id_kategori'),
            ],
            'potong_kuota' => ['required', 'boolean'],
            'wajib_dokumen_setelah_hari' => ['nullable', 'integer', 'min:0', 'max:365'],
            'aktif' => ['required', 'boolean'],
        ]);

        $type = $category->type;
        if (! $data['aktif'] && $type->aktif && $type->kategori_wajib
            && $type->categories()->where('aktif', true)->whereKeyNot($category->id_kategori)->doesntExist()) {
            throw ValidationException::withMessages([
                'kategori' => 'Jenis ini harus tetap memiliki minimal satu kategori aktif.',
            ]);
        }

        DB::transaction(fn () => $category->update($data));

        return back()->with('status', 'Kategori pengajuan diperbarui.');
    }

    public function updateCategories(Request $request, LeaveType $type): RedirectResponse
    {
        $categories = $type->categories()->orderBy('id_kategori')->get();
        $rules = [
            'categories' => ['sometimes', 'array'],
            'new_category' => ['sometimes', 'array'],
            'new_category.nama' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('tbl_kategori_izin_cuti', 'nama')->where('id_jenis', $type->id_jenis),
            ],
            'new_category.potong_kuota' => ['nullable', 'boolean'],
            'new_category.wajib_dokumen_setelah_hari' => ['nullable', 'integer', 'min:0', 'max:365'],
        ];

        foreach ($categories as $category) {
            $prefix = 'categories.'.$category->id_kategori;
            $rules[$prefix.'.nama'] = [
                'required',
                'string',
                'max:100',
                Rule::unique('tbl_kategori_izin_cuti', 'nama')
                    ->where('id_jenis', $type->id_jenis)
                    ->ignore($category->id_kategori, 'id_kategori'),
            ];
            $rules[$prefix.'.potong_kuota'] = ['required', 'boolean'];
            $rules[$prefix.'.wajib_dokumen_setelah_hari'] = ['nullable', 'integer', 'min:0', 'max:365'];
            $rules[$prefix.'.aktif'] = ['required', 'boolean'];
        }

        $data = $request->validate($rules);
        $submittedIds = array_map('intval', array_keys($request->input('categories', [])));
        $existingIds = $categories->modelKeys();
        sort($submittedIds);
        sort($existingIds);

        if ($submittedIds !== $existingIds) {
            throw ValidationException::withMessages([
                'categories' => 'Daftar kategori berubah. Muat ulang halaman, lalu coba simpan kembali.',
            ]);
        }

        DB::transaction(function () use ($categories, $data, $type): void {
            foreach ($categories as $category) {
                $category->update($data['categories'][$category->id_kategori]);
            }

            $newCategoryName = $data['new_category']['nama'] ?? null;
            if ($newCategoryName !== null && $newCategoryName !== '') {
                $type->categories()->create([
                    'nama' => $newCategoryName,
                    'potong_kuota' => $data['new_category']['potong_kuota'] ?? false,
                    'wajib_dokumen_setelah_hari' => $data['new_category']['wajib_dokumen_setelah_hari'] ?? null,
                    'aktif' => true,
                ]);
            }

            if ($type->aktif && $type->kategori_wajib && ! $type->categories()->where('aktif', true)->exists()) {
                throw ValidationException::withMessages([
                    'categories' => 'Jenis aktif yang mewajibkan kategori harus memiliki minimal satu kategori aktif.',
                ]);
            }
        });

        return back()->with('status', 'Semua kategori pengajuan disimpan.');
    }
}
