<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_pengaturan_aplikasi', function (Blueprint $table) {
            $table->id('id_pengaturan');
            $table->string('kunci', 150)->unique();
            $table->json('nilai')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_pengaturan_aplikasi');
    }
};
