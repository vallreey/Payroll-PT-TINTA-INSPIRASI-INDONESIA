<?php

namespace App\Http\Controllers;

use App\Models\PengaturanAplikasi;
use Illuminate\Http\Request;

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

        $work = PengaturanAplikasi::getValue('work_schedule', [
            'work_start' => '09:00',
            'work_end' => '16:00',
            'work_days' => [1, 2, 3, 4, 5],
            'early_minutes' => 30,
        ]);

        return view('settings.work', compact('work'));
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
        ]);

        $data['work_days'] = array_map('intval', $data['work_days']);

        PengaturanAplikasi::setValue('work_schedule', $data);

        return back()->with('success', 'Pengaturan jam kerja berhasil disimpan.');
    }

    // PENGATURAN NOTIFIKASI
    public function notifications()
    {
        $key = 'notifications_user_' . auth()->id();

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
            'notifications_user_' . auth()->id(),
            $settings
        );

        return back()->with('success', 'Pengaturan notifikasi berhasil disimpan.');
    }

    // PREFERENSI APLIKASI
    public function preferences()
    {
        $key = 'preferences_user_' . auth()->id();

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
            'preferences_user_' . auth()->id(),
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

            $validator = \Illuminate\Support\Facades\Validator::make(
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