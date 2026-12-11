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
        Schema::table('tbl_absensi', function (Blueprint $table) {
            if (! Schema::hasColumn('tbl_absensi', 'id_tujuan')) {
                $table->foreignId('id_tujuan')
                    ->nullable()
                    ->after('id_karyawan')
                    ->constrained('tbl_penugasan_lokasi_tujuan', 'id_tujuan')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('tbl_absensi', 'nama_lokasi')) {
                $table->string('nama_lokasi', 120)->nullable()->after('id_tujuan');
            }
        });

        if (DB::getDriverName() !== 'mysql') {
            try {
                Schema::table('tbl_absensi', function (Blueprint $table) {
                    $table->dropUnique('idx_absensi_tgl');
                });
            } catch (Throwable) {
                // The unique index may already have been removed by a partial migration.
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('tbl_absensi')
            ->orderBy('id_absensi')
            ->get(['id_absensi', 'id_karyawan', 'tanggal'])
            ->groupBy(fn ($row) => $row->id_karyawan.'|'.$row->tanggal)
            ->each(function ($rows): void {
                $rows->skip(1)->each(fn ($row) => DB::table('tbl_absensi')->where('id_absensi', $row->id_absensi)->delete());
            });

        Schema::table('tbl_absensi', function (Blueprint $table) {
            $table->dropForeign(['id_tujuan']);
            $table->dropColumn(['id_tujuan', 'nama_lokasi']);
            $table->dropForeign(['id_karyawan']);
        });

        Schema::table('tbl_absensi', function (Blueprint $table) {
            $table->unique(['id_karyawan', 'tanggal'], 'idx_absensi_tgl');
            $table->foreign('id_karyawan')
                ->references('id_karyawan')
                ->on('tbl_karyawan')
                ->cascadeOnDelete();
        });
    }
};
