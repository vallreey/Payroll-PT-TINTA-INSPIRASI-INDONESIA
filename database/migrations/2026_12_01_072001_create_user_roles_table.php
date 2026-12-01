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
        Schema::create('user_roles', function (Blueprint $table) {
            $table->id('id_role');
            $table->string('nama_role', 100);
            $table->string('slug', 120)->unique();
            $table->json('permissions');
            $table->string('data_scope', 30)->default('own');
            $table->timestamps();
        });

        Schema::table('tbl_pengguna', function (Blueprint $table) {
            $table->foreignId('id_role')->nullable()->constrained('user_roles', 'id_role')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tbl_pengguna', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_role');
        });

        Schema::dropIfExists('user_roles');
    }
};
