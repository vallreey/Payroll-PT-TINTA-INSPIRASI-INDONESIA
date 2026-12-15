<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_pengumuman_departemen', function (Blueprint $table): void {
            $table->foreignId('id_pengumuman')->constrained('tbl_pengumuman', 'id_pengumuman')->cascadeOnDelete();
            $table->foreignId('id_departemen')->constrained('tbl_departemen', 'id_departemen')->cascadeOnDelete();
            $table->primary(['id_pengumuman', 'id_departemen'], 'pk_pengumuman_departemen');
        });

        foreach (DB::table('tbl_pengumuman')
            ->where('target', 'department')
            ->whereNotNull('id_departemen')
            ->cursor() as $announcement) {
            DB::table('tbl_pengumuman_departemen')->insert([
                'id_pengumuman' => $announcement->id_pengumuman,
                'id_departemen' => $announcement->id_departemen,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_pengumuman_departemen');
    }
};
