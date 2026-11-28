<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tbl_pengaturan_izin_cuti', function (Blueprint $table) {
            $table->json('kuota_berdasarkan_role')->nullable()->after('kuota_tahunan_default');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tbl_pengaturan_izin_cuti', function (Blueprint $table) {
            $table->dropColumn('kuota_berdasarkan_role');
        });
    }
};
