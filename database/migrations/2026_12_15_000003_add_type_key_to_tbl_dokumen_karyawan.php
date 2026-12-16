<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_dokumen_karyawan', function (Blueprint $table) {
            $table->string('type_key', 40)->nullable()->after('jenis_dokumen');
            $table->index(['id_karyawan', 'type_key']);
        });

        foreach ([
            'lamaran' => 'Lamaran Kerja',
            'jaminan_bpkb' => 'Jaminan BPKB',
            'jaminan_ijazah' => 'Jaminan Ijazah',
            'kk' => 'Kartu Keluarga',
        ] as $key => $label) {
            DB::table('tbl_dokumen_karyawan')
                ->where('jenis_dokumen', $label)
                ->whereNull('type_key')
                ->update(['type_key' => $key]);
        }
    }

    public function down(): void
    {
        Schema::table('tbl_dokumen_karyawan', function (Blueprint $table) {
            $table->dropIndex(['id_karyawan', 'type_key']);
            $table->dropColumn('type_key');
        });
    }
};
