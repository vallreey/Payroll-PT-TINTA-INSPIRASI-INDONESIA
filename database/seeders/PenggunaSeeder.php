<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PenggunaSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('tbl_pengguna')->updateOrInsert(
            ['email' => 'superadmin@tintainspirasi.co.id'],
            [
                'username' => 'superadmin',
                'password' => Hash::make('12345'),
                'role' => 'super_admin',
                'status' => 'aktif',
                'status_persetujuan' => 'approved',
                'approved_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }
}