<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\PengaturanAplikasi;
use App\Models\UserRole;
use App\Services\PayrollService;
use App\Support\EmployeeDocumentTypes;
use App\Support\DataMaintenanceSettings;
use App\Support\WorkCalendar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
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
        $payroll = PayrollService::settings();

        return view('settings.work', compact('work', 'payroll'));
    }

    public function updateWork(Request $request)
    {
        $this->superAdminOnly();

        $data = $request->validate([
            'work_start' => ['nullable', 'required_without:daily_schedules', 'date_format:H:i'],
            'work_end' => ['nullable', 'required_without:daily_schedules', 'date_format:H:i'],
            'daily_schedules' => ['sometimes', 'array', 'size:7'],
            'daily_schedules.*.work_start' => ['required', 'date_format:H:i'],
            'daily_schedules.*.work_end' => ['required', 'date_format:H:i'],
            'work_days' => ['required', 'array', 'min:1'],
            'work_days.*' => ['required', 'integer', 'between:1,7'],
            'early_minutes' => ['required', 'integer', 'min:0', 'max:180'],
            'late_tolerance_minutes' => ['sometimes', 'required', 'integer', 'min:0', 'max:180'],
            'auto_approve_on_time' => ['sometimes', 'boolean'],
            'cutoff_day' => ['sometimes', 'required', 'integer', 'between:1,28'],
            'leave_workdays' => ['sometimes', 'required', 'integer', 'between:1,31'],
        ]);

        $work = WorkCalendar::settings();
        $data['work_days'] = array_values(array_unique(array_map('intval', $data['work_days'])));
        if (isset($data['daily_schedules'])) {
            foreach ($data['daily_schedules'] as $day => $times) {
                if (! in_array((int) $day, range(1, 7), true)) {
                    return back()->withErrors(['daily_schedules' => 'Hari pada jadwal tidak valid.'])->withInput();
                }
                if ($times['work_start'] >= $times['work_end']) {
                    return back()
                        ->withErrors(["daily_schedules.$day.work_end" => 'Jam pulang harus setelah jam masuk.'])
                        ->withInput();
                }
            }
            foreach (range(1, 7) as $day) {
                if (! isset($data['daily_schedules'][$day])) {
                    return back()->withErrors(['daily_schedules' => 'Lengkapi jam masuk dan pulang setiap hari.'])->withInput();
                }
            }
            $data['daily_schedules'] = array_map(
                fn (array $times) => [
                    'work_start' => $times['work_start'],
                    'work_end' => $times['work_end'],
                ],
                $data['daily_schedules'],
            );
            $defaultDay = $data['work_days'][0];
            $data['work_start'] = $data['daily_schedules'][$defaultDay]['work_start'];
            $data['work_end'] = $data['daily_schedules'][$defaultDay]['work_end'];
        } else {
            $workStart = $data['work_start'] ?? $work['work_start'];
            $workEnd = $data['work_end'] ?? $work['work_end'];
            if ($workStart >= $workEnd) {
                return back()->withErrors(['work_end' => 'Jam pulang harus setelah jam masuk.'])->withInput();
            }
            if (array_key_exists('work_start', $data) || array_key_exists('work_end', $data)) {
                foreach (range(1, 7) as $day) {
                    $work['daily_schedules'][$day] = [
                        'work_start' => $workStart,
                        'work_end' => $workEnd,
                    ];
                }
            }
            $data['daily_schedules'] = $work['daily_schedules'];
            $data['work_start'] = $workStart;
            $data['work_end'] = $workEnd;
        }
        $data['late_tolerance_minutes'] = (int) ($data['late_tolerance_minutes'] ?? $work['late_tolerance_minutes']);
        $data['auto_approve_on_time'] = (bool) ($data['auto_approve_on_time'] ?? $work['auto_approve_on_time']);
        $payrollSettings = array_replace(PayrollService::settings(), array_filter([
            'cutoff_day' => isset($data['cutoff_day']) ? (int) $data['cutoff_day'] : null,
            'leave_workdays' => isset($data['leave_workdays']) ? (int) $data['leave_workdays'] : null,
        ], fn ($value) => $value !== null));
        unset($data['cutoff_day'], $data['leave_workdays']);

        $legacyRetention = DataMaintenanceSettings::settings()['attendance_retention_months'];
        DataMaintenanceSettings::save(['attendance_retention_months' => $legacyRetention]);
        PengaturanAplikasi::setValue('work_schedule', array_replace(WorkCalendar::settings(), $data));
        PengaturanAplikasi::setValue('payroll_settings', array_replace(PayrollService::settings(), $payrollSettings));

        return back()->with('success', 'Pengaturan jam kerja berhasil disimpan.');
    }

    public function dataMaintenance()
    {
        $this->superAdminOnly();

        return view('settings.data-maintenance', [
            'dataSettings' => DataMaintenanceSettings::settings(),
        ]);
    }

    public function updateDataMaintenance(Request $request): RedirectResponse
    {
        $this->superAdminOnly();

        $data = $request->validate([
            'automatic_backup_enabled' => ['sometimes', 'boolean'],
            'backup_interval_months' => ['required', 'integer', 'between:1,60'],
            'backup_retention_months' => ['required', 'integer', 'between:1,60'],
            'auto_cleanup_enabled' => ['sometimes', 'boolean'],
            'attendance_retention_months' => ['required', 'integer', 'between:1,60'],
        ]);
        $current = DataMaintenanceSettings::settings();
        $data['automatic_backup_enabled'] = (bool) ($data['automatic_backup_enabled'] ?? $current['automatic_backup_enabled']);
        $data['auto_cleanup_enabled'] = (bool) ($data['auto_cleanup_enabled'] ?? $current['auto_cleanup_enabled']);

        DataMaintenanceSettings::save($data);

        return back()->with('success', 'Pengaturan backup dan pembersihan data berhasil disimpan.');
    }

    public function runBackup(): RedirectResponse
    {
        $this->superAdminOnly();

        $exitCode = Artisan::call('app:backup-data', ['--force' => true]);
        $output = trim(Artisan::output());

        if ($exitCode !== 0) {
            return back()->with('error', $output !== '' ? $output : 'Backup gagal dijalankan.');
        }

        return back()->with('success', $output !== '' ? $output : 'Backup berhasil dibuat.');
    }

    public function payroll()
    {
        $this->superAdminOnly();
        $payroll = PayrollService::settings();
        $components = [];
        if ($payroll['attendance_bonus_enabled']) {
            $components[] = [
                'key' => 'premi_kehadiran',
                'name' => $payroll['attendance_bonus_name'],
                'category' => 'earning',
                'amount' => $payroll['attendance_bonus_amount'],
                'attendance_metric' => 'both',
                'late_rules' => $payroll['late_premium'],
                'absence_rules' => $payroll['absence_premium'],
            ];
        }
        if ($payroll['late_deduction_enabled']) {
            $components[] = [
                'key' => 'potongan_keterlambatan',
                'name' => $payroll['late_deduction_name'],
                'category' => 'deduction',
                'amount' => 0,
                'attendance_metric' => 'late',
                'late_rules' => $payroll['late_deduction'],
                'absence_rules' => [],
            ];
        }
        $payroll['components'] = array_merge($components, $payroll['components']);

        return view('settings.payroll', compact('payroll'));
    }

    public function updatePayroll(Request $request): RedirectResponse
    {
        $this->superAdminOnly();

        $data = $request->validate([
            'cutoff_day' => ['required', 'integer', 'between:1,28'],
            'leave_workdays' => ['required', 'integer', 'between:1,31'],
            'meal_daily_amount' => ['required', 'integer', 'min:0', 'max:999999999'],
            'meal_late_deduction' => ['required', 'integer', 'min:0', 'max:999999999'],
            'meal_missing_punch_deduction' => ['required', 'integer', 'min:0', 'max:999999999'],
            'meal_half_day_deduction' => ['required', 'integer', 'min:0', 'max:999999999'],
            'meal_leave_deduction' => ['required', 'integer', 'min:0', 'max:999999999'],
            'components' => ['nullable', 'array', 'max:30'],
            'components.*.key' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9_-]+$/', 'distinct', 'not_in:uang_makan'],
            'components.*.name' => ['required', 'string', 'max:80'],
            'components.*.category' => ['required', 'in:earning,deduction'],
            'components.*.amount' => ['required', 'integer', 'min:0', 'max:999999999'],
            'components.*.attendance_metric' => ['sometimes', 'required', 'in:fixed,late,absence,both'],
            'components.*.late_rules' => ['nullable', 'array', 'max:30'],
            'components.*.late_rules.*.count' => ['required', 'integer', 'between:1,365'],
            'components.*.late_rules.*.amount' => ['required', 'integer', 'min:0', 'max:999999999'],
            'components.*.absence_rules' => ['nullable', 'array', 'max:30'],
            'components.*.absence_rules.*.count' => ['required', 'integer', 'between:1,365'],
            'components.*.absence_rules.*.amount' => ['required', 'integer', 'min:0', 'max:999999999'],
        ]);

        foreach ($data['components'] ?? [] as $index => $component) {
            foreach (['late_rules', 'absence_rules'] as $ruleName) {
                $counts = array_map('intval', array_column($component[$ruleName] ?? [], 'count'));
                if (count($counts) !== count(array_unique($counts))) {
                    return back()
                        ->withErrors(["components.$index.$ruleName" => 'Jumlah hari pada ambang tidak boleh duplikat dalam satu komponen.'])
                        ->withInput();
                }
            }
        }

        $components = array_values(array_map(function (array $component): array {
            $attendanceMetric = $component['attendance_metric'] ?? (
                ! empty($component['absence_rules']) ? 'absence' : (! empty($component['late_rules']) ? 'late' : 'fixed')
            );
            $lateRules = in_array($attendanceMetric, ['late', 'both'], true)
                ? array_values(array_map(fn (array $rule) => [
                    'count' => (int) $rule['count'],
                    'amount' => (int) $rule['amount'],
                ], $component['late_rules'] ?? []))
                : [];
            $absenceRules = array_values(array_map(fn (array $rule) => [
                'count' => (int) $rule['count'],
                'amount' => (int) $rule['amount'],
            ], in_array($attendanceMetric, ['absence', 'both'], true) ? ($component['absence_rules'] ?? []) : []));
            usort($lateRules, fn (array $a, array $b) => $a['count'] <=> $b['count']);
            usort($absenceRules, fn (array $a, array $b) => $a['count'] <=> $b['count']);

            return [
                'key' => $component['key'],
                'name' => trim($component['name']),
                'category' => $component['category'],
                'amount' => (int) $component['amount'],
                'attendance_metric' => $attendanceMetric,
                'late_rules' => $lateRules,
                'absence_rules' => $absenceRules,
            ];
        }, $data['components'] ?? []));

        $settings = array_replace(PayrollService::settings(), $data);
        $settings['attendance_bonus_enabled'] = false;
        $settings['late_deduction_enabled'] = false;
        $settings['components'] = [];
        foreach ($components as $component) {
            if ($component['key'] === 'premi_kehadiran') {
                $settings['attendance_bonus_enabled'] = true;
                $settings['attendance_bonus_name'] = $component['name'];
                $settings['attendance_bonus_amount'] = $component['amount'];
                $settings['late_premium'] = $component['late_rules'] ?: [
                    ['count' => 1, 'amount' => $component['amount']],
                ];
                $settings['absence_premium'] = $component['absence_rules'] ?: [
                    ['count' => 1, 'amount' => $component['amount']],
                ];

                continue;
            }
            if ($component['key'] === 'potongan_keterlambatan') {
                $settings['late_deduction_enabled'] = true;
                $settings['late_deduction_name'] = $component['name'];
                $settings['late_deduction'] = $component['late_rules'] ?: [
                    ['count' => 1, 'amount' => 0],
                ];

                continue;
            }
            $settings['components'][] = $component;
        }

        PengaturanAplikasi::setValue('payroll_settings', $settings);

        return back()->with('success', 'Aturan dan komponen penggajian berhasil disimpan.');
    }

    public function employeeDocuments()
    {
        $this->superAdminOnly();

        $documents = EmployeeDocumentTypes::settings();

        return view('settings.employee-documents', compact('documents'));
    }

    public function updateEmployeeDocuments(Request $request): RedirectResponse
    {
        $this->superAdminOnly();

        if ($request->has('documents')) {
            $data = $request->validate([
                'documents' => ['required', 'array', 'min:1', 'max:30'],
                'documents.*.label' => ['required', 'string', 'max:80'],
                'documents.*.enabled' => ['nullable', 'boolean'],
                'documents.*.max_mb' => ['required', 'integer', 'min:1', 'max:50'],
            ]);

            $documents = [];
            foreach ($data['documents'] as $key => $setting) {
                if (! is_string($key) || ! preg_match('/^[a-z0-9][a-z0-9_-]{0,39}$/', $key)) {
                    return back()->withErrors(['documents' => 'Kode jenis dokumen tidak valid.'])->withInput();
                }
                if (! array_key_exists($key, EmployeeDocumentTypes::DEFAULTS) && EmployeeDocumentTypes::isReservedKey($key)) {
                    return back()->withErrors(['documents' => 'Kode jenis dokumen tidak boleh memakai nama kolom karyawan.'])->withInput();
                }

                if ($key === 'ktp' && trim($setting['label']) !== EmployeeDocumentTypes::DEFAULTS['ktp']['label']) {
                    return back()->withErrors(['documents.ktp.label' => 'Label KTP tidak dapat diubah.'])->withInput();
                }

                $documents[$key] = [
                    'label' => trim($setting['label']),
                    'enabled' => $request->boolean("documents.$key.enabled"),
                    'max_mb' => (int) $setting['max_mb'],
                ];
            }

            if (! isset($documents['ktp'])) {
                return back()->withErrors(['documents.ktp' => 'Jenis dokumen KTP wajib dipertahankan.'])->withInput();
            }
        } else {
            // Continue accepting the original keyed settings form during upgrades and API integrations.
            $current = EmployeeDocumentTypes::settings();
            $rules = [];
            foreach (EmployeeDocumentTypes::DEFAULTS as $key => $setting) {
                $rules[$key.'.enabled'] = ['nullable', 'boolean'];
                $rules[$key.'.max_mb'] = ['required', 'integer', 'min:1', 'max:50'];
            }
            $data = $request->validate($rules);
            $documents = [];
            foreach ($current as $key => $setting) {
                $documents[$key] = [
                    'label' => $setting['label'],
                    'enabled' => array_key_exists($key, EmployeeDocumentTypes::DEFAULTS) ? $request->boolean($key.'.enabled') : $setting['enabled'],
                    'max_mb' => isset($data[$key]['max_mb']) ? (int) $data[$key]['max_mb'] : $setting['max_mb'],
                ];
            }
        }

        PengaturanAplikasi::setValue('employee_document_settings', $documents);

        return back()->with('success', 'Pengaturan dokumen karyawan berhasil disimpan.');
    }

    public function updateAttendance(Request $request): RedirectResponse
    {
        $this->superAdminOnly();

        $work = WorkCalendar::settings();
        $data = $request->validate([
            'work_start' => ['sometimes', 'required', 'date_format:H:i'],
            'late_tolerance_minutes' => ['required', 'integer', 'min:0', 'max:180'],
            'auto_approve_on_time' => ['sometimes', 'boolean'],
        ]);

        if (isset($data['work_start'])) {
            foreach ($work['work_days'] as $day) {
                if ($data['work_start'] >= $work['daily_schedules'][$day]['work_end']) {
                    return back()
                        ->withErrors(['work_start' => 'Jam masuk harus sebelum jam pulang pada setiap hari kerja.'])
                        ->withInput();
                }
                $work['daily_schedules'][$day]['work_start'] = $data['work_start'];
            }
            $work['work_start'] = $data['work_start'];
        }

        $data['late_tolerance_minutes'] = (int) $data['late_tolerance_minutes'];
        if (array_key_exists('auto_approve_on_time', $data)) {
            $data['auto_approve_on_time'] = (bool) $data['auto_approve_on_time'];
        }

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
