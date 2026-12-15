<?php

namespace Tests\Feature;

use App\Services\DataBackupService;
use App\Support\DataMaintenanceSettings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PharData;
use Tests\Concerns\CreatesAttendanceData;
use Tests\TestCase;

class DataBackupTest extends TestCase
{
    use CreatesAttendanceData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
        Carbon::setTestNow('2026-12-15 18:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_manual_backup_includes_database_rows_private_and_public_files(): void
    {
        $admin = $this->makeEmployee('super_admin');
        $employee = $this->makeEmployee('karyawan', ['nama_lengkap' => 'Pegawai Backup']);
        $this->makeAttendance($employee, '2026-12-15', '08:40:00');
        Storage::disk('local')->put('karyawan/dokumen/backup-test.txt', 'private-document');
        Storage::disk('public')->put('profile/backup-test.jpg', 'public-photo');
        DataMaintenanceSettings::save(['automatic_backup_enabled' => false]);

        $this->actingAs($admin->user)
            ->post(route('settings.data-maintenance.run'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $paths = Storage::disk('local')->files('backups');
        $this->assertCount(1, $paths);
        $this->assertStringEndsWith('.tar.gz', $paths[0]);
        $archive = new PharData(Storage::disk('local')->path($paths[0]));

        $this->assertTrue($archive->offsetExists('manifest.json'));
        $this->assertTrue($archive->offsetExists('database.jsonl'));
        $this->assertTrue($archive->offsetExists('files/private/karyawan/dokumen/backup-test.txt'));
        $this->assertTrue($archive->offsetExists('files/public/profile/backup-test.jpg'));

        $manifest = json_decode($archive['manifest.json']->getContent(), true, flags: JSON_THROW_ON_ERROR);
        $this->assertGreaterThan(0, $manifest['row_count']);
        $this->assertContains('tbl_karyawan', array_column($manifest['tables'], 'name'));
        $this->assertStringContainsString('Pegawai Backup', $archive['database.jsonl']->getContent());
        $this->assertNotNull(DataMaintenanceSettings::settings()['last_backup_at']);
    }

    public function test_automatic_backup_waits_for_configured_interval(): void
    {
        DataMaintenanceSettings::save([
            'automatic_backup_enabled' => true,
            'backup_interval_months' => 2,
            'last_backup_at' => CarbonImmutable::now()->subMonth()->toIso8601String(),
        ]);

        $this->artisan('app:backup-data')->expectsOutputToContain('belum jatuh tempo')->assertSuccessful();

        $this->assertSame([], Storage::disk('local')->files('backups'));
    }

    public function test_backup_retention_removes_only_expired_application_archives(): void
    {
        $expired = 'backups/payroll-full-backup-20261015-100000-aabbccdd.tar.gz';
        $recent = 'backups/payroll-full-backup-20261215-100000-aabbccdd.tar.gz';
        $unrelated = 'backups/manual-copy.tar.gz';
        Storage::disk('local')->put($expired, 'old');
        Storage::disk('local')->put($recent, 'new');
        Storage::disk('local')->put($unrelated, 'keep');

        $deleted = app(DataBackupService::class)->deleteExpired(1);

        $this->assertSame(1, $deleted);
        Storage::disk('local')->assertMissing($expired);
        Storage::disk('local')->assertExists($recent);
        Storage::disk('local')->assertExists($unrelated);
    }

    public function test_backup_skips_database_views(): void
    {
        DB::statement('CREATE VIEW kawin_silang AS SELECT 1 AS id');
        $this->assertContains('kawin_silang', array_column(Schema::getViews(), 'name'));

        $backup = app(DataBackupService::class)->create();
        $archive = new PharData(Storage::disk('local')->path($backup['path']));
        $manifest = json_decode($archive['manifest.json']->getContent(), true, flags: JSON_THROW_ON_ERROR);

        $this->assertNotContains('kawin_silang', array_column($manifest['tables'], 'name'));
        $this->assertStringNotContainsString('"table":"kawin_silang"', $archive['database.jsonl']->getContent());
    }

    public function test_data_maintenance_settings_can_be_configured_by_super_admin(): void
    {
        $admin = $this->makeEmployee('super_admin');

        $this->actingAs($admin->user)->get(route('settings.data-maintenance'))
            ->assertOk()->assertSee('Backup & Penghapusan Data')->assertSee('Buat Backup Sekarang');

        $this->put(route('settings.data-maintenance.update'), [
            'automatic_backup_enabled' => 1,
            'backup_interval_months' => 3,
            'backup_retention_months' => 6,
            'auto_cleanup_enabled' => 0,
            'attendance_retention_months' => 2,
        ])->assertSessionHas('success');

        $settings = DataMaintenanceSettings::settings();
        $this->assertSame(3, $settings['backup_interval_months']);
        $this->assertSame(6, $settings['backup_retention_months']);
        $this->assertFalse($settings['auto_cleanup_enabled']);
        $this->assertSame(2, $settings['attendance_retention_months']);
    }
}
