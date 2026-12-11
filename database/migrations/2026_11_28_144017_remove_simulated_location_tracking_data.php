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
        DB::table('tbl_tracking_lokasi')->where('is_simulated', true)->delete();

        Schema::table('tbl_tracking_lokasi', function (Blueprint $table) {
            $table->dropColumn('is_simulated');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tbl_tracking_lokasi', function (Blueprint $table) {
            $table->boolean('is_simulated')->default(false)->after('keterangan');
        });
    }
};
