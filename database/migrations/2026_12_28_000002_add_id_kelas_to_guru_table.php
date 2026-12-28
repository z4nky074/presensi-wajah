<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guru', function (Blueprint $table) {
            $table->foreignId('id_kelas')->nullable()
                ->constrained('kelas', 'id_kelas')->restrictOnDelete();
            $table->unique('id_kelas');
        });
    }

    public function down(): void
    {
        Schema::table('guru', function (Blueprint $table) {
            $table->dropForeign(['id_kelas']);
            $table->dropUnique(['id_kelas']);
            $table->dropColumn('id_kelas');
        });
    }
};
