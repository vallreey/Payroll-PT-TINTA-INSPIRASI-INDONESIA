<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_pengumuman', function (Blueprint $table): void {
            $table->id('id_pengumuman');
            $table->string('judul', 150);
            $table->text('isi');
            $table->string('target', 20);
            $table->foreignId('id_departemen')->nullable()->constrained('tbl_departemen', 'id_departemen')->nullOnDelete();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('tbl_pengguna', 'id_pengguna')->nullOnDelete();
            $table->timestamps();

            $table->index(['target', 'id_departemen', 'created_at'], 'idx_pengumuman_audience');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_pengumuman');
    }
};
