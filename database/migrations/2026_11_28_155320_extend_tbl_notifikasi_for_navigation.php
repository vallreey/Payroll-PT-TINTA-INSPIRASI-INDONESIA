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
        Schema::table('tbl_notifikasi', function (Blueprint $table): void {
            $table->string('tipe', 20)->change();
            $table->string('url', 2048)->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('tbl_notifikasi')->where('tipe', 'tracking')->exists()) {
            throw new RuntimeException('Hapus atau arsipkan notifikasi tracking sebelum membatalkan migrasi.');
        }

        Schema::table('tbl_notifikasi', function (Blueprint $table): void {
            $table->dropColumn('url');
            $table->enum('tipe', ['izin', 'cuti', 'absensi', 'gaji'])->change();
        });
    }
};
