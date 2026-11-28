<?php

namespace Tests\Feature;

use App\Models\LeaveCategory;
use App\Models\LeaveRequest;
use App\Models\LeaveSetting;
use App\Models\LeaveType;
use App\Models\User;
use App\Services\EmployeeService;
use App\Services\LeaveQuotaService;
use App\Services\LeaveService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesAttendanceData;
use Tests\TestCase;

class LeaveSettingsTest extends TestCase
{
    use CreatesAttendanceData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-06-22 10:00:00');
        config(['payroll.holidays' => []]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_only_hrd_and_super_admin_can_manage_leave_settings(): void
    {
        $hrd = $this->makeEmployee('hrd');
        $staff = $this->makeEmployee('karyawan');
        $admin = User::factory()->approved()->create(['role' => 'super_admin']);

        $this->actingAs($hrd->user)->get(route('settings.leaves.index'))
            ->assertOk()
            ->assertSee('Pengaturan Izin');
        $this->actingAs($admin)->get(route('settings.leaves.index'))->assertOk();

        $this->actingAs($staff->user)->get(route('settings.leaves.index'))->assertForbidden();
        $this->actingAs($hrd->user)->get(route('leaves.index'))
            ->assertOk()
            ->assertSee(route('settings.leaves.index'));
        $this->actingAs($staff->user)->get(route('leaves.index'))
            ->assertOk()
            ->assertDontSee(route('settings.leaves.index'));
    }

    public function test_special_quotas_can_be_added_and_removed_for_roles_and_employees(): void
    {
        $hrd = $this->makeEmployee('hrd');
        $staff = $this->makeEmployee('karyawan');

        $this->actingAs($hrd->user)->get(route('settings.leaves.index'))
            ->assertOk()
            ->assertDontSee('Role ·')
            ->assertDontSee('Karyawan ·');

        $this->actingAs($hrd->user)->post(route('settings.leaves.quotas.roles.store'), [
            'role' => 'karyawan',
            'kuota' => 19,
        ])->assertSessionHas('status');
        $this->actingAs($hrd->user)->post(route('settings.leaves.quotas.employees.store'), [
            'employee_id' => $staff->id_karyawan,
            'kuota' => 23,
        ])->assertSessionHas('status');

        $this->assertSame(19, LeaveSetting::current()->annualQuotaForRole('karyawan'));
        $this->assertSame(23, $staff->fresh()->kuota_cuti_tahunan);
        $this->actingAs($hrd->user)->get(route('settings.leaves.index'))
            ->assertSee('Role · 19 hari per tahun')
            ->assertSee('Karyawan · '.$staff->nik.' · 23 hari per tahun');

        $this->actingAs($hrd->user)->delete(route('settings.leaves.quotas.roles.destroy', 'karyawan'))
            ->assertSessionHas('status');
        $this->actingAs($hrd->user)->delete(route('settings.leaves.quotas.employees.destroy', $staff))
            ->assertSessionHas('status');

        $this->assertSame(12, LeaveSetting::current()->annualQuotaForRole('karyawan'));
        $this->assertNull($staff->fresh()->kuota_cuti_tahunan);
    }

    public function test_custom_type_and_category_can_be_used_and_deduct_quota(): void
    {
        $hrd = $this->makeEmployee('hrd');
        $staff = $this->makeEmployee('karyawan', ['sisa_cuti' => 5]);

        $this->actingAs($hrd->user)->post(route('settings.leaves.types.store'), ['nama' => 'Izin Dinas'])
            ->assertSessionHas('status');
        $type = LeaveType::query()->where('kode', 'izin_dinas')->firstOrFail();

        $this->actingAs($hrd->user)->post(route('settings.leaves.categories.store', $type), [
            'nama' => 'Perjalanan Kerja',
            'potong_kuota' => '1',
        ])->assertSessionHas('status');
        $category = LeaveCategory::query()->where('id_jenis', $type->id_jenis)->firstOrFail();

        $this->actingAs($hrd->user)->patch(route('settings.leaves.types.update', $type), [
            'nama' => $type->nama,
            'kategori_wajib' => '1',
            'aktif' => '1',
        ])->assertSessionHas('status');

        $this->actingAs($staff->user)->post(route('leaves.store'), [
            'jenis' => $type->kode,
            'sub_jenis' => $category->nama,
            'tanggal_mulai' => '2026-06-24',
            'tanggal_selesai' => '2026-06-25',
            'alasan' => 'Perjalanan dinas kantor',
        ])->assertSessionHas('status');

        $leave = LeaveRequest::query()->where('jenis', 'izin_dinas')->firstOrFail();
        $this->assertSame($category->id_kategori, $leave->id_kategori);
        $this->assertSame('Izin Dinas - Perjalanan Kerja', LeaveService::jenisLabel($leave));

        $this->actingAs($hrd->user)->delete(route('settings.leaves.types.destroy', $type))
            ->assertSessionHasErrors('jenis');
        $this->assertDatabaseHas('tbl_jenis_izin_cuti', ['id_jenis' => $type->id_jenis]);
        $this->actingAs($hrd->user)->get(route('settings.leaves.index'))
            ->assertSee('Sudah digunakan; nonaktifkan untuk menyimpan riwayat.');

        $this->actingAs($hrd->user)->patch(route('leaves.approve', $leave))->assertSessionHas('status');
        $this->assertSame(3, $staff->fresh()->sisa_cuti);

        $this->actingAs($hrd->user)->patch(route('settings.leaves.types.update', $type), [
            'nama' => $type->nama,
            'kategori_wajib' => '1',
            'aktif' => '0',
        ])->assertSessionHas('status');
        $this->actingAs($hrd->user)->get(route('settings.leaves.index'))
            ->assertSee('Riwayat jenis nonaktif (1)')
            ->assertSee('Izin Dinas');
    }

    public function test_unused_leave_type_can_be_deleted_with_its_categories(): void
    {
        $hrd = $this->makeEmployee('hrd');
        $this->actingAs($hrd->user)->post(route('settings.leaves.types.store'), ['nama' => 'Izin Sementara'])
            ->assertSessionHas('status');

        $type = LeaveType::query()->where('kode', 'izin_sementara')->firstOrFail();
        $this->actingAs($hrd->user)->post(route('settings.leaves.categories.store', $type), [
            'nama' => 'Keperluan Sementara',
            'potong_kuota' => '0',
        ])->assertSessionHas('status');
        $category = LeaveCategory::query()->where('id_jenis', $type->id_jenis)->firstOrFail();

        $this->actingAs($hrd->user)->get(route('settings.leaves.index'))
            ->assertSee('Hapus jenis');
        $this->actingAs($hrd->user)->delete(route('settings.leaves.types.destroy', $type))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('tbl_jenis_izin_cuti', ['id_jenis' => $type->id_jenis]);
        $this->assertDatabaseMissing('tbl_kategori_izin_cuti', ['id_kategori' => $category->id_kategori]);
    }

    public function test_category_changes_and_new_category_can_be_saved_together(): void
    {
        $hrd = $this->makeEmployee('hrd');
        $this->actingAs($hrd->user)->post(route('settings.leaves.types.store'), ['nama' => 'Jenis Banyak Kategori'])
            ->assertSessionHas('status');
        $type = LeaveType::query()->where('kode', 'jenis_banyak_kategori')->firstOrFail();

        foreach (['Kategori Satu', 'Kategori Dua'] as $name) {
            $this->actingAs($hrd->user)->post(route('settings.leaves.categories.store', $type), [
                'nama' => $name,
                'potong_kuota' => '0',
            ])->assertSessionHas('status');
        }

        $categories = $type->categories()->orderBy('id_kategori')->get();
        $this->actingAs($hrd->user)->put(route('settings.leaves.categories.batch', $type), [
            'categories' => [
                $categories[0]->id_kategori => [
                    'nama' => 'Kategori Satu Diperbarui',
                    'potong_kuota' => '1',
                    'wajib_dokumen_setelah_hari' => null,
                    'aktif' => '1',
                ],
                $categories[1]->id_kategori => [
                    'nama' => 'Kategori Dua Diperbarui',
                    'potong_kuota' => '0',
                    'wajib_dokumen_setelah_hari' => '3',
                    'aktif' => '0',
                ],
            ],
            'new_category' => [
                'nama' => 'Kategori Tiga',
                'potong_kuota' => '1',
                'wajib_dokumen_setelah_hari' => '5',
            ],
        ])->assertSessionHas('status');

        $this->assertDatabaseHas('tbl_kategori_izin_cuti', [
            'id_kategori' => $categories[0]->id_kategori,
            'nama' => 'Kategori Satu Diperbarui',
            'potong_kuota' => true,
        ]);
        $this->assertDatabaseHas('tbl_kategori_izin_cuti', [
            'id_kategori' => $categories[1]->id_kategori,
            'nama' => 'Kategori Dua Diperbarui',
            'aktif' => false,
        ]);
        $this->assertDatabaseHas('tbl_kategori_izin_cuti', [
            'id_jenis' => $type->id_jenis,
            'nama' => 'Kategori Tiga',
            'potong_kuota' => true,
        ]);
    }

    public function test_annual_quota_reset_is_idempotent_and_respects_employee_override(): void
    {
        $hrd = $this->makeEmployee('hrd');
        $defaultEmployee = $this->makeEmployee('karyawan', [
            'sisa_cuti' => 2,
            'tahun_kuota_cuti' => 2025,
        ]);
        $customEmployee = $this->makeEmployee('karyawan', [
            'sisa_cuti' => 1,
            'kuota_cuti_tahunan' => 20,
            'tahun_kuota_cuti' => 2025,
        ]);

        $this->actingAs($hrd->user)->put(route('settings.leaves.update'), [
            'kuota_tahunan_default' => 15,
            'kuota_berdasarkan_role' => ['karyawan' => 17],
            'batas_hari_mundur' => 7,
            'batas_rentang_hari' => 90,
            'ukuran_dokumen_maks_kb' => 4096,
        ])->assertSessionHas('status');

        $quotas = app(LeaveQuotaService::class);
        $this->artisan('leave:reset-annual-quotas')
            ->expectsOutput('Kuota cuti tahunan diperbarui untuk 3 karyawan.')
            ->assertExitCode(0);
        $this->assertSame(15, $hrd->fresh()->sisa_cuti);
        $this->assertSame(17, $defaultEmployee->fresh()->sisa_cuti);
        $this->assertSame(20, $customEmployee->fresh()->sisa_cuti);
        $this->assertSame(2026, $customEmployee->fresh()->tahun_kuota_cuti);
        $this->assertSame(0, $quotas->resetForYear(2026));
    }

    public function test_new_employee_uses_the_configured_role_quota_and_individual_override(): void
    {
        $hrd = $this->makeEmployee('hrd');
        LeaveSetting::current()->update([
            'kuota_tahunan_default' => 18,
            'kuota_berdasarkan_role' => ['karyawan' => 16],
        ]);

        $employee = app(EmployeeService::class)->create($hrd->user, [
            'email' => 'new.employee@example.test',
            'password' => 'Password123',
            'role' => 'karyawan',
            'nik' => 'NEW-EMPLOYEE',
            'nama_lengkap' => 'Karyawan Baru',
            'status_kepegawaian' => 'tetap',
        ]);

        $this->assertSame(16, $employee->sisa_cuti);
        $this->assertSame(2026, $employee->tahun_kuota_cuti);

        $employeeWithOverride = app(EmployeeService::class)->create($hrd->user, [
            'email' => 'custom.employee@example.test',
            'password' => 'Password123',
            'role' => 'karyawan',
            'nik' => 'CUSTOM-EMPLOYEE',
            'nama_lengkap' => 'Karyawan Khusus',
            'status_kepegawaian' => 'tetap',
            'kuota_cuti_tahunan' => 22,
        ]);

        $this->assertSame(22, $employeeWithOverride->sisa_cuti);
    }

    public function test_role_quota_configuration_rejects_unknown_roles(): void
    {
        $hrd = $this->makeEmployee('hrd');

        $this->actingAs($hrd->user)->put(route('settings.leaves.update'), [
            'kuota_tahunan_default' => 12,
            'kuota_berdasarkan_role' => ['unknown-role' => 20],
            'batas_hari_mundur' => 7,
            'batas_rentang_hari' => 90,
            'ukuran_dokumen_maks_kb' => 4096,
        ])->assertSessionHasErrors('kuota_berdasarkan_role');
    }

    public function test_settings_values_control_submission_limits(): void
    {
        $hrd = $this->makeEmployee('hrd');
        $staff = $this->makeEmployee('karyawan');

        $this->actingAs($hrd->user)->put(route('settings.leaves.update'), [
            'kuota_tahunan_default' => 12,
            'batas_hari_mundur' => 0,
            'batas_rentang_hari' => 1,
            'ukuran_dokumen_maks_kb' => 1024,
        ])->assertSessionHas('status');

        $this->actingAs($staff->user)->post(route('leaves.store'), [
            'jenis' => 'izin',
            'sub_jenis' => 'Izin Lainnya',
            'tanggal_mulai' => '2026-06-21',
            'tanggal_selesai' => '2026-06-21',
            'alasan' => 'Ada keperluan keluarga',
        ])->assertSessionHas('error');

        $this->actingAs($staff->user)->post(route('leaves.store'), [
            'jenis' => 'izin',
            'sub_jenis' => 'Izin Lainnya',
            'tanggal_mulai' => '2026-06-23',
            'tanggal_selesai' => '2026-06-24',
            'alasan' => 'Ada keperluan keluarga',
        ])->assertSessionHas('error');

        $sickCategory = LeaveCategory::query()
            ->whereHas('type', fn ($query) => $query->where('kode', 'sakit'))
            ->firstOrFail();
        $this->actingAs($hrd->user)->patch(route('settings.leaves.categories.update', $sickCategory), [
            'nama' => $sickCategory->nama,
            'potong_kuota' => '0',
            'wajib_dokumen_setelah_hari' => 0,
            'aktif' => '1',
        ])->assertSessionHas('status');

        $this->actingAs($staff->user)->post(route('leaves.store'), [
            'jenis' => 'sakit',
            'sub_jenis' => 'Sakit',
            'tanggal_mulai' => '2026-06-22',
            'tanggal_selesai' => '2026-06-22',
            'alasan' => 'Sedang sakit',
        ])->assertSessionHas('error');

        $this->assertSame(0, LeaveRequest::query()->count());
        $this->assertSame(0, LeaveSetting::current()->batas_hari_mundur);
    }
}
