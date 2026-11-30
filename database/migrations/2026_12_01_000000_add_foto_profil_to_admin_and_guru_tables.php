<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admin', function (Blueprint $table) {
            $table->string('foto_profil')->nullable();
        });

        Schema::table('guru', function (Blueprint $table) {
            $table->string('foto_profil')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('guru', function (Blueprint $table) {
            $table->dropColumn('foto_profil');
        });

        Schema::table('admin', function (Blueprint $table) {
            $table->dropColumn('foto_profil');
        });
    }
};
