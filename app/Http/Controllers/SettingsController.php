<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\PengaturanAplikasi;
use App\Models\UserRole;
use App\Support\WorkCalendar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SettingsController extends Controller
{
    private function superAdminOnly(): void
    {
        abort_unless(auth()->user()->role === 'super_admin', 403);
    }

    public function index()
    {
        return view('settings.index');
    }

    // INFORMASI PERUSAHAAN
    public function company()
    {
        $this->superAdminOnly();

        $company = PengaturanAplikasi::getValue('company_information', [
            'nama_perusahaan' => 'PT. Tinta Inspirasi Indonesia',
            'alamat' => '',
            'email' => '',
            'telepon' => '',
            'website' => '',
        ]);

        return view('settings.company', compact('company'));
    }

    public function updateCompany(Request $request)
    {
        $this->superAdminOnly();

        $data = $request->validate([
            'nama_perusahaan' => ['required', 'string', 'max:150'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'email' => ['nullable', 'email', 'max:150'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'website' => ['nullable', 'string', 'max:150'],
        ]);

        PengaturanAplikasi::setValue('company_information', $data);

        return back()->with('success', 'Informasi perusahaan berhasil diperbarui.');
    }

    // PENGATURAN JAM KERJA
    public function work()
    {
        $this->superAdminOnly();

        $work = WorkCalendar::settings();
        $payroll = PengaturanAplikasi::getValue('payroll_settings', [
            'cutoff_day' => 25,
            'leave_workdays' => 23,
        ]);

        return view('settings.work', compact('work', 'payroll'));
    }

    public function updateWork(Request $request)
    {
        $this->superAdminOnly();

        $data = $request->validate([
            'work_start' => ['required', 'date_format:H:i'],
            'work_end' => ['required', 'date_format:H:i', 'after:work_start'],
            'work_days' => ['required', 'array', 'min:1'],
            'work_days.*' => ['required', 'integer', 'between:1,7'],
            'early_minutes' => ['required', 'integer', 'min:0', 'max:180'],
            'late_tolerance_minutes' => ['sometimes', 'required', 'integer', 'min:0', 'max:180'],
            'cutoff_day' => ['required', 'integer', 'between:1,28'],
            'leave_workdays' => ['required', 'integer', 'between:1,31'],
        ]);

        $data['work_days'] = array_map('intval', $data['work_days']);
        $data['late_tolerance_minutes'] = (int) ($data['late_tolerance_minutes'] ?? WorkCalendar::settings()['late_tolerance_minutes']);
        $payrollSettings = [
            'cutoff_day' => (int) $data['cutoff_day'],
            'leave_workdays' => (int) $data['leave_workdays'],
        ];
        unset($data['cutoff_day'], $data['leave_workdays']);

        PengaturanAplikasi::setValue('work_schedule', array_replace(WorkCalendar::settings(), $data));
        PengaturanAplikasi::setValue('payroll_settings', $payrollSettings);

        return back()->with('success', 'Pengaturan jam kerja berhasil disimpan.');
    }

    public function employeeDocuments()
    {
        $this->superAdminOnly();

        $defaults = $this->employeeDocumentDefaults();
        $documents = PengaturanAplikasi::getValue('employee_document_settings', $defaults);
        $documents = array_replace($defaults, (array) $documents);

        foreach ($defaults as $key => $setting) {
            $documents[$key] = [
                'enabled' => (bool) ($documents[$key]['enabled'] ?? $setting['enabled']),
                'max_mb' => max(1, min(50, (int) ($documents[$key]['max_mb'] ?? $setting['max_mb']))),
            ];
        }

        return view('settings.employee-documents', compact('documents'));
    }

    public function updateEmployeeDocuments(Request $request): RedirectResponse
    {
        $this->superAdminOnly();

        $defaults = $this->employeeDocumentDefaults();
        $rules = [];
        foreach ($defaults as $key => $setting) {
            $rules[$key.'.enabled'] = ['nullable', 'boolean'];
            $rules[$key.'.max_mb'] = ['required', 'integer', 'min:1', 'max:50'];
        }

        $data = $request->validate($rules);
        $documents = [];
        foreach ($defaults as $key => $setting) {
            $documents[$key] = [
                'enabled' => $request->boolean($key.'.enabled'),
                'max_mb' => (int) ($data[$key]['max_mb'] ?? $setting['max_mb']),
            ];
        }

        PengaturanAplikasi::setValue('employee_document_settings', $documents);

        return back()->with('success', 'Pengaturan dokumen karyawan berhasil disimpan.');
    }

    private function employeeDocumentDefaults(): array
    {
        return [
            'ktp' => ['enabled' => true, 'max_mb' => 4],
            'lamaran' => ['enabled' => true, 'max_mb' => 4],
            'jaminan_bpkb' => ['enabled' => true, 'max_mb' => 4],
            'jaminan_ijazah' => ['enabled' => true, 'max_mb' => 4],
            'kk' => ['enabled' => true, 'max_mb' => 4],
        ];
    }

    public function updateAttendance(Request $request): RedirectResponse
    {
        $this->superAdminOnly();

        $work = WorkCalendar::settings();
        $data = $request->validate([
            'work_start' => ['required', 'date_format:H:i'],
            'late_tolerance_minutes' => ['required', 'integer', 'min:0', 'max:180'],
        ]);

        if ($data['work_start'] >= $work['work_end']) {
            return back()
                ->withErrors(['work_start' => 'Jam masuk harus sebelum jam pulang.'])
                ->withInput();
        }

        $data['late_tolerance_minutes'] = (int) $data['late_tolerance_minutes'];

        PengaturanAplikasi::setValue('work_schedule', array_replace($work, $data));

        return back()->with('success', 'Pengaturan absensi berhasil disimpan.');
    }

    public function attendanceSpecial()
    {
        $this->superAdminOnly();

        $roles = UserRole::query()
            ->orderByDesc('is_builtin')
            ->orderBy('nama_role')
            ->get();
        $departments = Department::query()->orderBy('nama_departemen')->get();
        $departmentIds = PengaturanAplikasi::getValue('attendance_special_department_ids', []);
        $departmentIds = is_array($departmentIds) ? array_map('intval', $departmentIds) : [];
        $office = PengaturanAplikasi::getValue('office_attendance_location', [
            'latitude' => null,
            'longitude' => null,
            'radius_meters' => 100,
            'role_ids' => [],
            'department_ids' => [],
        ]);
        $office['role_ids'] = array_map('intval', (array) ($office['role_ids'] ?? []));
        $office['department_ids'] = array_map('intval', (array) ($office['department_ids'] ?? []));

        return view('settings.attendance-special', compact('roles', 'departments', 'departmentIds', 'office'));
    }

    public function updateAttendanceSpecial(Request $request): RedirectResponse
    {
        $this->superAdminOnly();

        $data = $request->validate([
            'role_ids' => ['nullable', 'array'],
            'role_ids.*' => ['integer', 'exists:user_roles,id_role'],
            'department_ids' => ['nullable', 'array'],
            'department_ids.*' => ['integer', 'exists:tbl_departemen,id_departemen'],
            'office_role_ids' => ['nullable', 'array'],
            'office_role_ids.*' => ['integer', 'exists:user_roles,id_role'],
            'office_department_ids' => ['nullable', 'array'],
            'office_department_ids.*' => ['integer', 'exists:tbl_departemen,id_departemen'],
            'office_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'office_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'office_radius_meters' => ['nullable', 'integer', 'min:10', 'max:10000'],
        ]);

        $selectedRoleIds = array_map('intval', $data['role_ids'] ?? []);
        $selectedDepartmentIds = array_map('intval', $data['department_ids'] ?? []);

        UserRole::query()->update(['attendance_special' => false]);
        if ($selectedRoleIds !== []) {
            UserRole::query()
                ->whereIn('id_role', $selectedRoleIds)
                ->update(['attendance_special' => true]);
        }
        PengaturanAplikasi::setValue('attendance_special_department_ids', array_values(array_unique($selectedDepartmentIds)));
        PengaturanAplikasi::setValue('office_attendance_location', [
            'latitude' => isset($data['office_latitude']) && $data['office_latitude'] !== '' ? (float) $data['office_latitude'] : null,
            'longitude' => isset($data['office_longitude']) && $data['office_longitude'] !== '' ? (float) $data['office_longitude'] : null,
            'radius_meters' => (int) ($data['office_radius_meters'] ?? 100),
            'role_ids' => array_map('intval', $data['office_role_ids'] ?? []),
            'department_ids' => array_map('intval', $data['office_department_ids'] ?? []),
        ]);

        return back()->with('success', 'Pengaturan absensi khusus berhasil disimpan.');
    }

    // PENGATURAN NOTIFIKASI
    public function notifications()
    {
        $key = 'notifications_user_'.auth()->id();

        $notifications = PengaturanAplikasi::getValue($key, [
            'attendance' => true,
            'leave' => true,
            'payroll' => true,
            'system' => true,
        ]);

        return view('settings.notifications', compact('notifications'));
    }

    public function updateNotifications(Request $request)
    {
        $data = $request->validate([
            'attendance' => ['nullable', 'boolean'],
            'leave' => ['nullable', 'boolean'],
            'payroll' => ['nullable', 'boolean'],
            'system' => ['nullable', 'boolean'],
        ]);

        $settings = [
            'attendance' => $request->boolean('attendance'),
            'leave' => $request->boolean('leave'),
            'payroll' => $request->boolean('payroll'),
            'system' => $request->boolean('system'),
        ];

        PengaturanAplikasi::setValue(
            'notifications_user_'.auth()->id(),
            $settings
        );

        return back()->with('success', 'Pengaturan notifikasi berhasil disimpan.');
    }

    // PREFERENSI APLIKASI
    public function preferences()
    {
        $key = 'preferences_user_'.auth()->id();

        $preferences = PengaturanAplikasi::getValue($key, [
            'language' => 'id',
            'items_per_page' => 10,
        ]);

        return view('settings.preferences', compact('preferences'));
    }

    public function updatePreferences(Request $request)
    {
        $data = $request->validate([
            'language' => ['required', 'in:id,en'],
            'items_per_page' => ['required', 'integer', 'in:10,25,50'],
        ]);

        PengaturanAplikasi::setValue(
            'preferences_user_'.auth()->id(),
            $data
        );

        return back()->with('success', 'Preferensi aplikasi berhasil disimpan.');
    }

    // KALENDER HARI LIBUR
    public function holidays()
    {
        $this->superAdminOnly();

        $holidays = PengaturanAplikasi::getValue(
            'holiday_dates',
            config('payroll.holidays', [])
        );

        return view('settings.holidays', compact('holidays'));
    }

    public function updateHolidays(Request $request)
    {
        $this->superAdminOnly();

        $request->validate([
            'dates' => ['nullable', 'string', 'max:10000'],
        ]);

        $dates = preg_split('/\r\n|\r|\n/', $request->input('dates', ''));
        $holidays = [];

        foreach ($dates as $date) {
            $date = trim($date);

            if ($date === '') {
                continue;
            }

            $validator = Validator::make(
                ['date' => $date],
                ['date' => ['required', 'date_format:Y-m-d']]
            );

            if ($validator->fails()) {
                return back()
                    ->withErrors(['dates' => "Format tanggal '{$date}' tidak valid. Gunakan YYYY-MM-DD."])
                    ->withInput();
            }

            $holidays[] = $date;
        }

        $holidays = array_values(array_unique($holidays));
        sort($holidays);

        PengaturanAplikasi::setValue('holiday_dates', $holidays);

        return back()->with('success', 'Kalender hari libur berhasil diperbarui.');
    }

    // KEAMANAN AKUN
    public function security()
    {
        return view('settings.security');
    }
}
