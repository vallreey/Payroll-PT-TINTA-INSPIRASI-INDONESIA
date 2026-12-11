<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('user_roles', function (Blueprint $table) {
            $table->boolean('is_builtin')->default(false);
        });

        $now = now();
        $roles = [
            [
                'nama_role' => 'Super Admin',
                'slug' => 'super_admin',
                'permissions' => [
                    'employees.view', 'employees.create', 'employees.update', 'employees.sensitive',
                    'attendance.view', 'attendance.approve',
                    'leaves.view', 'leaves.submit', 'leaves.approve', 'leaves.manage',
                    'payroll.view', 'payroll.generate', 'payroll.approve', 'payroll.pay', 'payroll.summary', 'payroll.claim',
                    'tracking.view', 'tracking.manage',
                ],
                'data_scope' => 'all',
            ],
            [
                'nama_role' => 'HRD',
                'slug' => 'hrd',
                'permissions' => [
                    'employees.view', 'employees.create', 'employees.update', 'employees.sensitive',
                    'attendance.view', 'attendance.approve',
                    'leaves.view', 'leaves.submit', 'leaves.approve', 'leaves.manage',
                    'payroll.view', 'payroll.generate', 'payroll.approve', 'payroll.pay', 'payroll.summary', 'payroll.claim',
                    'tracking.view', 'tracking.manage',
                ],
                'data_scope' => 'all',
            ],
            [
                'nama_role' => 'Supervisor',
                'slug' => 'supervisor',
                'permissions' => [
                    'employees.view', 'attendance.view', 'attendance.approve',
                    'leaves.view', 'leaves.submit', 'leaves.approve',
                    'payroll.view', 'payroll.approve', 'payroll.claim',
                    'tracking.view', 'tracking.manage',
                ],
                'data_scope' => 'direct_reports',
            ],
            [
                'nama_role' => 'CEO/Direktur',
                'slug' => 'direktur',
                'permissions' => [
                    'employees.view', 'attendance.view', 'attendance.approve',
                    'leaves.view', 'leaves.submit', 'leaves.approve',
                    'payroll.view', 'payroll.approve', 'payroll.claim',
                    'tracking.view', 'tracking.manage',
                ],
                'data_scope' => 'direct_reports',
            ],
            [
                'nama_role' => 'Karyawan',
                'slug' => 'karyawan',
                'permissions' => [
                    'employees.view', 'attendance.approve', 'leaves.approve', 'payroll.approve', 'tracking.manage',
                    'attendance.view',
                    'leaves.view', 'leaves.submit',
                    'payroll.view', 'payroll.claim',
                    'tracking.view',
                ],
                'data_scope' => 'own',
            ],
        ];

        foreach ($roles as $role) {
            DB::table('user_roles')->insert([
                ...$role,
                'permissions' => json_encode($role['permissions']),
                'is_builtin' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('user_roles')->where('is_builtin', true)->delete();

        Schema::table('user_roles', function (Blueprint $table) {
            $table->dropColumn('is_builtin');
        });
    }
};
