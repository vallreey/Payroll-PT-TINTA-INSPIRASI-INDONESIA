<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceRecordController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredEmployeeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\LeaveSettingsController;
use App\Http\Controllers\LocationTrackingController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\Admin\UserStructureController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureAccountIsActive;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});
// ---------- Guest routes (belum login) ----------
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredEmployeeController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredEmployeeController::class, 'store']);

    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    // Placeholder sementara — belum diimplementasikan.
    // Supaya link "Lupa Password?" di halaman login/register tidak error 404.
    Route::get('/forgot-password', function () {
        return redirect()->route('login')->with('status', 'Fitur reset password belum tersedia.');
    })->name('password.request');

    // Placeholder sementara untuk tombol "Register dengan Google".
    // Nanti diganti Laravel Socialite kalau fitur ini mau benar-benar dibangun.
    Route::get('/auth/google', function () {
        return redirect()->route('register')->with('status', 'Login dengan Google belum tersedia.');
    })->name('auth.google');
});

// ---------- Authenticated routes (sudah login & approved) ----------
Route::middleware(['auth', EnsureAccountIsActive::class])->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // Dashboard — tampilan menyesuaikan role (lihat DashboardController)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/notifications', [NotificationController::class, 'index'])
        ->middleware('throttle:60,1')->name('notifications.index');
    Route::get('/notifications/{notification}/open', [NotificationController::class, 'open'])
        ->whereNumber('notification')->name('notifications.open');

    // ---------- Absensi ----------
    // Pemantauan & persetujuan (web). URL lama /attendance tetap hidup sebagai alamat yang sama.
    Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::get('/attendance/export/xlsx', [AttendanceController::class, 'exportExcel'])->name('attendance.export.xlsx');
    Route::get('/attendance/export/print', [AttendanceController::class, 'exportPrint'])->name('attendance.export.print');
    Route::get('/attendance/{attendance}/foto/{jenis}', [AttendanceController::class, 'photo'])
        ->whereIn('jenis', ['masuk', 'keluar'])->name('attendance.photo');
    Route::patch('/attendance/{attendance}/setujui', [AttendanceController::class, 'approve'])->name('attendance.approve');
    Route::patch('/attendance/{attendance}/tolak', [AttendanceController::class, 'reject'])->name('attendance.reject');

    // Pencatatan (dipakai dari ponsel): check-in / check-out dengan foto + GPS
    Route::get('/attendance/catat', [AttendanceRecordController::class, 'create'])->name('attendance.record');
    Route::post('/attendance/masuk', [AttendanceRecordController::class, 'checkIn'])->middleware('throttle:10,1')->name('attendance.check-in');
    Route::post('/attendance/keluar', [AttendanceRecordController::class, 'checkOut'])->middleware('throttle:10,1')->name('attendance.check-out');

    // ---------- Karyawan ----------
    // Daftar, ekspor, tambah, detail, ubah, aktif/nonaktif, dan scan KTP (hak akses: EmployeePolicy)
    Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
    Route::get('/employees/export/xlsx', [EmployeeController::class, 'exportExcel'])->name('employees.export.xlsx');
    Route::get('/employees/export/print', [EmployeeController::class, 'exportPrint'])->name('employees.export.print');
    Route::get('/employees/create', [EmployeeController::class, 'create'])->name('employees.create');
    Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
    Route::get('/employees/{employee}', [EmployeeController::class, 'show'])->name('employees.show');
    Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
    Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
    Route::patch('/employees/{employee}/status', [EmployeeController::class, 'updateStatus'])->name('employees.status');
    Route::get('/employees/{employee}/ktp', [EmployeeController::class, 'ktp'])->name('employees.ktp');

    // ---------- Tracking lokasi ----------
    Route::get('/tracking-lokasi', [LocationTrackingController::class, 'index'])->name('tracking.index');
    Route::get('/tracking-lokasi/data', [LocationTrackingController::class, 'data'])->name('tracking.data');
    Route::get('/tracking-lokasi/karyawan/{employee}/history', [LocationTrackingController::class, 'history'])
        ->whereNumber('employee')->name('tracking.history');
    Route::post('/tracking-lokasi/position', [LocationTrackingController::class, 'storePosition'])
        ->middleware('throttle:12,1')->name('tracking.position');
    Route::post('/tracking-lokasi/assignment', [LocationTrackingController::class, 'assign'])->name('tracking.assignment');
    Route::put('/tracking-lokasi/assignment/{assignment}', [LocationTrackingController::class, 'updateAssignment'])
        ->whereNumber('assignment')->name('tracking.assignment.update');
    Route::delete('/tracking-lokasi/assignment/{assignment}', [LocationTrackingController::class, 'deleteAssignment'])
        ->whereNumber('assignment')->name('tracking.assignment.delete');
    Route::post('/tracking-lokasi/places', [LocationTrackingController::class, 'storePlace'])->name('tracking.places.store');
    Route::delete('/tracking-lokasi/places/{place}', [LocationTrackingController::class, 'deletePlace'])
        ->whereNumber('place')->name('tracking.places.destroy');
    Route::get('/tracking-lokasi/search', [LocationTrackingController::class, 'search'])
        ->middleware('throttle:60,1')->name('tracking.search');
    Route::get('/tracking-lokasi/reverse', [LocationTrackingController::class, 'reverse'])
        ->middleware('throttle:10,1')->name('tracking.reverse');
    Route::get('/tracking-lokasi/route', [LocationTrackingController::class, 'route'])
        ->middleware('throttle:10,1')->name('tracking.route');
    // ---------- Manajemen Pengguna (khusus Super Admin; hak akses: UserPolicy) ----------
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::put('/users/{user}/password', [UserController::class, 'password'])->name('users.password');
    Route::patch('/users/{user}/status', [UserController::class, 'status'])->name('users.status');
    Route::patch('/users/{user}/setujui', [UserController::class, 'approve'])->name('users.approve');
    Route::patch('/users/{user}/tolak', [UserController::class, 'reject'])->name('users.reject');
    Route::get('/users/struktur', [UserStructureController::class, 'index'])->name('users.structure.index');
    Route::patch('/users/struktur/{employee}', [UserStructureController::class, 'update'])->name('users.structure.update');

    // Profil Saya
    Route::get('/profile', [ProfileController::class, 'edit'])
    ->name('profile.edit');

    Route::put('/profile', [ProfileController::class, 'update'])
    ->name('profile.update');

    // Halaman utama Settings
    Route::get('/settings', [SettingsController::class, 'index'])
    ->name('settings.index');

    // Informasi Perusahaan
    Route::get('/settings/perusahaan', [SettingsController::class, 'company'])
    ->name('settings.company');

    Route::put('/settings/perusahaan', [SettingsController::class, 'updateCompany'])
    ->name('settings.company.update');

    // Pengaturan Jam Kerja
    Route::get('/settings/jam-kerja', [SettingsController::class, 'work'])
    ->name('settings.work');

    Route::put('/settings/jam-kerja', [SettingsController::class, 'updateWork'])
    ->name('settings.work.update');

    // Pengaturan Notifikasi
    Route::get('/settings/notifikasi', [SettingsController::class, 'notifications'])
    ->name('settings.notifications');

    Route::put('/settings/notifikasi', [SettingsController::class, 'updateNotifications'])
    ->name('settings.notifications.update');

    // Preferensi Aplikasi
    Route::get('/settings/preferensi', [SettingsController::class, 'preferences'])
    ->name('settings.preferences');

    Route::put('/settings/preferensi', [SettingsController::class, 'updatePreferences'])
    ->name('settings.preferences.update');

    // Keamanan Akun
    Route::get('/settings/keamanan-akun', [SettingsController::class, 'security'])
    ->name('settings.security');

    Route::put('/settings/keamanan-akun/password', [ProfileController::class, 'updatePassword'])
    ->name('settings.security.password');

    Route::get('/settings/kalender-libur', [SettingsController::class, 'holidays'])
    ->name('settings.holidays');

    Route::put('/settings/kalender-libur', [SettingsController::class, 'updateHolidays'])
        ->name('settings.holidays.update');

    // ---------- Pengaturan Izin & Cuti (Super Admin/HRD) ----------
    Route::middleware('role:super_admin,hrd')->prefix('/settings/izin-cuti')->name('settings.leaves.')->group(function () {
        Route::get('/', [LeaveSettingsController::class, 'index'])->name('index');
        Route::put('/', [LeaveSettingsController::class, 'update'])->name('update');
        Route::post('/quotas/roles', [LeaveSettingsController::class, 'storeRoleQuota'])->name('quotas.roles.store');
        Route::delete('/quotas/roles/{role}', [LeaveSettingsController::class, 'deleteRoleQuota'])->name('quotas.roles.destroy');
        Route::post('/quotas/employees', [LeaveSettingsController::class, 'storeEmployeeQuota'])->name('quotas.employees.store');
        Route::delete('/quotas/employees/{employee}', [LeaveSettingsController::class, 'deleteEmployeeQuota'])->name('quotas.employees.destroy');
        Route::post('/types', [LeaveSettingsController::class, 'storeType'])->name('types.store');
        Route::patch('/types/{type}', [LeaveSettingsController::class, 'updateType'])->name('types.update');
        Route::delete('/types/{type}', [LeaveSettingsController::class, 'deleteType'])->name('types.destroy');
        Route::put('/types/{type}/categories', [LeaveSettingsController::class, 'updateCategories'])->name('categories.batch');
        Route::post('/types/{type}/categories', [LeaveSettingsController::class, 'storeCategory'])->name('categories.store');
        Route::patch('/categories/{category}', [LeaveSettingsController::class, 'updateCategory'])->name('categories.update');
    });

    // ---------- Izin & Cuti ----------
    // Karyawan mengajukan; atasan/HRD/Direktur/Super Admin menyetujui atau menolak (LeaveService).
    Route::get('/leaves', [LeaveController::class, 'index'])->name('leaves.index');
    Route::get('/leaves/export/xlsx', [LeaveController::class, 'exportExcel'])->name('leaves.export.xlsx');
    Route::get('/leaves/export/print', [LeaveController::class, 'exportPrint'])->name('leaves.export.print');
    Route::get('/leaves/ajukan', [LeaveController::class, 'create'])->name('leaves.create');
    Route::post('/leaves', [LeaveController::class, 'store'])->middleware('throttle:20,1')->name('leaves.store');
    Route::get('/leaves/{leave}/dokumen', [LeaveController::class, 'document'])->name('leaves.document');
    Route::patch('/leaves/{leave}/setujui', [LeaveController::class, 'approve'])->name('leaves.approve');
    Route::patch('/leaves/{leave}/tolak', [LeaveController::class, 'reject'])->name('leaves.reject');

    // ---------- Penggajian ----------
    // draft (HRD/Super Admin) -> klaim karyawan -> persetujuan atasan -> ditandai dibayar (PayrollService).
    Route::get('/payroll', [PayrollController::class, 'index'])->name('payroll.index');
    Route::get('/payroll/riwayat', [PayrollController::class, 'history'])->name('payroll.history');
    Route::post('/payroll/generate', [PayrollController::class, 'generate'])->middleware('throttle:10,1')->name('payroll.generate');
    Route::get('/payroll/{payroll}', [PayrollController::class, 'show'])->name('payroll.show');
    Route::post('/payroll/{payroll}/ambil', [PayrollController::class, 'claim'])->middleware('throttle:10,1')->name('payroll.claim');
    Route::patch('/payroll/{payroll}/setujui', [PayrollController::class, 'approve'])->name('payroll.approve');
    Route::patch('/payroll/{payroll}/tolak', [PayrollController::class, 'reject'])->name('payroll.reject');
    Route::patch('/payroll/{payroll}/bayar', [PayrollController::class, 'pay'])->name('payroll.pay');
});
