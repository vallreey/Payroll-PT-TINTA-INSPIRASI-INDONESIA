<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_jenis_izin_cuti', function (Blueprint $table) {
            $table->id('id_jenis');
            $table->string('kode', 50)->unique();
            $table->string('nama', 100);
            $table->boolean('kategori_wajib')->default(false);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('tbl_kategori_izin_cuti', function (Blueprint $table) {
            $table->id('id_kategori');
            $table->foreignId('id_jenis')->constrained('tbl_jenis_izin_cuti', 'id_jenis')->cascadeOnDelete();
            $table->string('nama', 100);
            $table->boolean('potong_kuota')->default(false);
            $table->unsignedSmallInteger('wajib_dokumen_setelah_hari')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
            $table->unique(['id_jenis', 'nama'], 'uq_leave_category_name');
        });

        Schema::create('tbl_pengaturan_izin_cuti', function (Blueprint $table) {
            $table->id('id_pengaturan');
            $table->unsignedSmallInteger('kuota_tahunan_default')->default(12);
            $table->unsignedSmallInteger('batas_hari_mundur')->default(7);
            $table->unsignedSmallInteger('batas_rentang_hari')->default(90);
            $table->unsignedInteger('ukuran_dokumen_maks_kb')->default(4096);
            $table->timestamps();
        });

        DB::table('tbl_pengaturan_izin_cuti')->insert([
            'kuota_tahunan_default' => 12,
            'batas_hari_mundur' => (int) config('payroll.leave.backdate_days', 7),
            'batas_rentang_hari' => (int) config('payroll.leave.max_span_days', 90),
            'ukuran_dokumen_maks_kb' => (int) config('payroll.leave.document_max_kb', 4096),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $typeIds = [];
        foreach (config('payroll.leave.sub_jenis', []) as $code => $categories) {
            $type = [
                'kode' => $code,
                'nama' => ucfirst($code),
                'kategori_wajib' => $code === 'cuti',
            ];
            $typeIds[$type['kode']] = DB::table('tbl_jenis_izin_cuti')->insertGetId($type + [
                'aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_jenis');

            foreach ($categories as $name) {
                DB::table('tbl_kategori_izin_cuti')->insert([
                    'id_jenis' => $typeIds[$code],
                    'nama' => $name,
                    'potong_kuota' => $code === 'cuti' && in_array($name, config('payroll.leave.potong_kuota', []), true),
                    'wajib_dokumen_setelah_hari' => $code === 'sakit'
                        ? (int) config('payroll.leave.sick_document_after_days', 1)
                        : null,
                    'aktif' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        Schema::table('tbl_izin_cuti', function (Blueprint $table) {
            $table->string('jenis', 50)->change();
            $table->foreignId('id_kategori')->nullable()
                ->after('sub_jenis')
                ->constrained('tbl_kategori_izin_cuti', 'id_kategori')
                ->nullOnDelete();
        });

        foreach (DB::table('tbl_kategori_izin_cuti')->get() as $category) {
            DB::table('tbl_izin_cuti')
                ->where('sub_jenis', $category->nama)
                ->where('jenis', DB::table('tbl_jenis_izin_cuti')->where('id_jenis', $category->id_jenis)->value('kode'))
                ->update(['id_kategori' => $category->id_kategori]);
        }

        Schema::table('tbl_karyawan', function (Blueprint $table) {
            $table->unsignedSmallInteger('kuota_cuti_tahunan')->nullable();
            $table->unsignedSmallInteger('tahun_kuota_cuti')->nullable();
        });

        DB::table('tbl_karyawan')->update(['tahun_kuota_cuti' => (int) date('Y')]);
    }

    public function down(): void
    {
        DB::table('tbl_izin_cuti')
            ->whereNotIn('jenis', ['cuti', 'izin', 'sakit'])
            ->update(['jenis' => 'izin']);

        Schema::table('tbl_izin_cuti', function (Blueprint $table) {
            $table->dropForeign(['id_kategori']);
            $table->dropColumn('id_kategori');
            $table->enum('jenis', ['izin', 'cuti', 'sakit'])->change();
        });

        Schema::table('tbl_karyawan', function (Blueprint $table) {
            $table->dropColumn(['kuota_cuti_tahunan', 'tahun_kuota_cuti']);
        });

        Schema::dropIfExists('tbl_pengaturan_izin_cuti');
        Schema::dropIfExists('tbl_kategori_izin_cuti');
        Schema::dropIfExists('tbl_jenis_izin_cuti');
    }
};
