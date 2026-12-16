<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_karyawan', function (Blueprint $table) {
            $table->json('payroll_components')->nullable()->after('gaji_pokok');
        });
    }

    public function down(): void
    {
        Schema::table('tbl_karyawan', function (Blueprint $table) {
            $table->dropColumn('payroll_components');
        });
    }
};
