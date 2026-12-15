<?php

use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\UserRoleController;
use App\Http\Controllers\Admin\UserStructureController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceRecordController;
use App\Http\Controllers\AnnouncementController;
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
    Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
    Route::post('/announcements', [AnnouncementController::class, 'store'])
        ->middleware('permission:announcements.manage')->name('announcements.store');
    Route::get('/announcements/{announcement}', [AnnouncementController::class, 'show'])
        ->whereNumber('announcement')->name('announcements.show');
    Route::get('/notifications', [NotificationController::class, 'index'])
        ->middleware('throttle:60,1')->name('notifications.index');
    Route::get('/notifications/{notification}/open', [NotificationController::class, 'open'])
        ->whereNumber('notification')->name('notifications.open');

    // ---------- Absensi ----------
    // Pemantauan & persetujuan (web). URL lama /attendance tetap hidup sebagai alamat yang sama.
    Route::get('/attendance', [AttendanceController::class, 'index'])->middleware('permission:attendance.view')->name('attendance.index');
    Route::get('/attendance/export/xlsx', [AttendanceController::class, 'exportExcel'])->middleware('permission:attendance.view')->name('attendance.export.xlsx');
    Route::get('/attendance/export/print', [AttendanceController::class, 'exportPrint'])->middleware('permission:attendance.view')->name('attendance.export.print');
    Route::get('/attendance/{attendance}/foto/{jenis}', [AttendanceController::class, 'photo'])
        ->whereIn('jenis', ['masuk', 'keluar'])->middleware('permission:attendance.view')->name('attendance.photo');
    Route::post('/attendance/bulk-decision', [AttendanceController::class, 'bulkDecision'])
        ->middleware('permission:attendance.approve')->name('attendance.bulk-decision');
    Route::patch('/attendance/{attendance}/setujui', [AttendanceController::class, 'approve'])->middleware('permission:attendance.approve')->name('attendance.approve');
    Route::patch('/attendance/{attendance}/tolak', [AttendanceController::class, 'reject'])->middleware('permission:attendance.approve')->name('attendance.reject');

    // Pencatatan (dipakai dari ponsel): check-in / check-out dengan foto + GPS
    Route::get('/attendance/catat', [AttendanceRecordController::class, 'create'])->middleware('permission:attendance.view')->name('attendance.record');
    Route::post('/attendance/masuk', [AttendanceRecordController::class, 'checkIn'])->middleware(['permission:attendance.view', 'throttle:10,1'])->name('attendance.check-in');
    Route::post('/attendance/keluar', [AttendanceRecordController::class, 'checkOut'])->middleware(['permission:attendance.view', 'throttle:10,1'])->name('attendance.check-out');

    // ---------- Karyawan ----------
    // Daftar, ekspor, tambah, detail, ubah, aktif/nonaktif, dan scan KTP (hak akses: EmployeePolicy)
    Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
    Route::get('/employees/export/xlsx', [EmployeeController::class, 'exportExcel'])->name('employees.export.xlsx');
    Route::get('/employees/export/print', [EmployeeController::class, 'exportPrint'])->name('employees.export.print');
    Route::get('/employees/create', [EmployeeController::class, 'create'])->name('employees.create');
    Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
    Route::get('/employees/{employee}/photo', [ProfileController::class, 'employeePhoto'])
        ->whereNumber('employee')->name('employees.photo');
    Route::get('/employees/{employee}', [EmployeeController::class, 'show'])->name('employees.show');
    Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
    Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
    Route::patch('/employees/{employee}/status', [EmployeeController::class, 'updateStatus'])->name('employees.status');
    Route::get('/employees/{employee}/ktp', [EmployeeController::class, 'ktp'])->name('employees.ktp');
    Route::get('/employees/{employee}/documents/{document}', [EmployeeController::class, 'document'])->name('employees.document');

    // ---------- Tracking lokasi ----------
    Route::get('/tracking-lokasi', [LocationTrackingController::class, 'index'])->middleware('permission:tracking.view')->name('tracking.index');
    Route::get('/tracking-lokasi/data', [LocationTrackingController::class, 'data'])->middleware('permission:tracking.view')->name('tracking.data');
    Route::get('/tracking-lokasi/karyawan/{employee}/history', [LocationTrackingController::class, 'history'])
        ->whereNumber('employee')->middleware('permission:tracking.view')->name('tracking.history');
    Route::post('/tracking-lokasi/position', [LocationTrackingController::class, 'storePosition'])
        ->middleware(['permission:tracking.view', 'throttle:12,1'])->name('tracking.position');
    Route::post('/tracking-lokasi/assignment', [LocationTrackingController::class, 'assign'])->middleware('permission:tracking.manage')->name('tracking.assignment');
    Route::put('/tracking-lokasi/assignment/{assignment}', [LocationTrackingController::class, 'updateAssignment'])
        ->whereNumber('assignment')->middleware('permission:tracking.manage')->name('tracking.assignment.update');
    Route::delete('/tracking-lokasi/assignment/{assignment}', [LocationTrackingController::class, 'deleteAssignment'])
        ->whereNumber('assignment')->middleware('permission:tracking.manage')->name('tracking.assignment.delete');
    Route::post('/tracking-lokasi/places', [LocationTrackingController::class, 'storePlace'])->middleware('permission:tracking.manage')->name('tracking.places.store');
    Route::delete('/tracking-lokasi/places/{place}', [LocationTrackingController::class, 'deletePlace'])
        ->whereNumber('place')->middleware('permission:tracking.manage')->name('tracking.places.destroy');
    Route::get('/tracking-lokasi/search', [LocationTrackingController::class, 'search'])
        ->middleware(['permission:tracking.view', 'throttle:60,1'])->name('tracking.search');
    Route::get('/tracking-lokasi/reverse', [LocationTrackingController::class, 'reverse'])
        ->middleware(['permission:tracking.view', 'throttle:10,1'])->name('tracking.reverse');
    Route::get('/tracking-lokasi/route', [LocationTrackingController::class, 'route'])
        ->middleware(['permission:tracking.view', 'throttle:10,1'])->name('tracking.route');
    // ---------- Manajemen Pengguna (khusus Super Admin; hak akses: UserPolicy) ----------
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/users/roles', [UserRoleController::class, 'index'])->name('users.roles.index');
    Route::get('/users/roles/create', [UserRoleController::class, 'create'])->name('users.roles.create');
    Route::post('/users/roles', [UserRoleController::class, 'store'])->name('users.roles.store');
    Route::get('/users/roles/{role}/edit', [UserRoleController::class, 'edit'])->name('users.roles.edit');
    Route::put('/users/roles/{role}', [UserRoleController::class, 'update'])->name('users.roles.update');
    Route::delete('/users/roles/{role}', [UserRoleController::class, 'destroy'])->name('users.roles.destroy');
    Route::get('/users/departments', [DepartmentController::class, 'index'])->name('users.departments.index');
    Route::get('/users/departments/create', [DepartmentController::class, 'create'])->name('users.departments.create');
    Route::post('/users/departments', [DepartmentController::class, 'store'])->name('users.departments.store');
    Route::get('/users/departments/{department}/edit', [DepartmentController::class, 'edit'])->name('users.departments.edit');
    Route::put('/users/departments/{department}', [DepartmentController::class, 'update'])->name('users.departments.update');
    Route::delete('/users/departments/{department}', [DepartmentController::class, 'destroy'])->name('users.departments.destroy');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::put('/users/{user}/password', [UserController::class, 'password'])->name('users.password');
    Route::patch('/users/{user}/status', [UserController::class, 'status'])->name('users.status');
    Route::patch('/users/{user}/setujui', [UserController::class, 'approve'])->name('users.approve');
    Route::patch('/users/{user}/tolak', [UserController::class, 'reject'])->name('users.reject');
    Route::get('/users/struktur', [UserStructureController::class, 'index'])->name('users.structure.index');
    Route::patch('/users/struktur/{employee}', [UserStructureController::class, 'update'])->name('users.structure.update');

    // Profil Saya
    Route::get('/profile/photo', [ProfileController::class, 'photo'])
        ->name('profile.photo');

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
    Route::get('/settings/backup-data', [SettingsController::class, 'dataMaintenance'])
        ->name('settings.data-maintenance');
    Route::put('/settings/backup-data', [SettingsController::class, 'updateDataMaintenance'])
        ->name('settings.data-maintenance.update');
    Route::post('/settings/backup-data/run', [SettingsController::class, 'runBackup'])
        ->name('settings.data-maintenance.run');
    Route::get('/settings/penggajian', [SettingsController::class, 'payroll'])
        ->name('settings.payroll');
    Route::put('/settings/penggajian', [SettingsController::class, 'updatePayroll'])
        ->name('settings.payroll.update');

    Route::put('/settings/absensi', [SettingsController::class, 'updateAttendance'])
        ->name('settings.attendance.update');
    Route::get('/settings/dokumen-karyawan', [SettingsController::class, 'employeeDocuments'])
        ->name('settings.employee-documents');
    Route::put('/settings/dokumen-karyawan', [SettingsController::class, 'updateEmployeeDocuments'])
        ->name('settings.employee-documents.update');
    Route::get('/settings/absensi-khusus', [SettingsController::class, 'attendanceSpecial'])
        ->name('settings.attendance-special');
    Route::put('/settings/absensi-khusus', [SettingsController::class, 'updateAttendanceSpecial'])
        ->name('settings.attendance-special.update');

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
    Route::middleware('permission:leaves.manage')->prefix('/settings/izin-cuti')->name('settings.leaves.')->group(function () {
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
    Route::get('/leaves', [LeaveController::class, 'index'])->middleware('permission:leaves.view')->name('leaves.index');
    Route::get('/leaves/export/xlsx', [LeaveController::class, 'exportExcel'])->middleware('permission:leaves.view')->name('leaves.export.xlsx');
    Route::get('/leaves/export/print', [LeaveController::class, 'exportPrint'])->middleware('permission:leaves.view')->name('leaves.export.print');
    Route::get('/leaves/ajukan', [LeaveController::class, 'create'])->middleware('permission:leaves.submit')->name('leaves.create');
    Route::post('/leaves', [LeaveController::class, 'store'])->middleware(['permission:leaves.submit', 'throttle:20,1'])->name('leaves.store');
    Route::get('/leaves/{leave}/dokumen', [LeaveController::class, 'document'])->middleware('permission:leaves.view')->name('leaves.document');
    Route::patch('/leaves/{leave}/setujui', [LeaveController::class, 'approve'])->middleware('permission:leaves.approve')->name('leaves.approve');
    Route::patch('/leaves/{leave}/tolak', [LeaveController::class, 'reject'])->middleware('permission:leaves.approve')->name('leaves.reject');

    // ---------- Penggajian ----------
    // draft (HRD/Super Admin) -> klaim karyawan -> persetujuan atasan -> ditandai dibayar (PayrollService).
    Route::get('/payroll', [PayrollController::class, 'index'])->middleware('permission:payroll.view')->name('payroll.index');
    Route::get('/payroll/export/xlsx', [PayrollController::class, 'exportExcel'])->middleware('permission:payroll.view')->name('payroll.export.xlsx');
    Route::get('/payroll/export/print', [PayrollController::class, 'exportPrint'])->middleware('permission:payroll.view')->name('payroll.export.print');
    Route::get('/payroll/riwayat', [PayrollController::class, 'history'])->middleware('permission:payroll.view')->name('payroll.history');
    Route::post('/payroll/generate', [PayrollController::class, 'generate'])->middleware(['permission:payroll.generate', 'throttle:10,1'])->name('payroll.generate');
    Route::get('/payroll/{payroll}', [PayrollController::class, 'show'])->middleware('permission:payroll.view')->name('payroll.show');
    Route::post('/payroll/{payroll}/ambil', [PayrollController::class, 'claim'])->middleware(['permission:payroll.claim', 'throttle:10,1'])->name('payroll.claim');
    Route::patch('/payroll/{payroll}/setujui', [PayrollController::class, 'approve'])->middleware('permission:payroll.approve')->name('payroll.approve');
    Route::patch('/payroll/{payroll}/tolak', [PayrollController::class, 'reject'])->middleware('permission:payroll.approve')->name('payroll.reject');
    Route::patch('/payroll/{payroll}/bayar', [PayrollController::class, 'pay'])->middleware('permission:payroll.pay')->name('payroll.pay');
});
