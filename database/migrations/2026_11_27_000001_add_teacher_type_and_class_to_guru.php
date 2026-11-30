<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guru', function (Blueprint $table) {
            $table->string('jenis_guru', 20)->default('guru_mapel')->after('no_hp');
            $table->foreignId('id_kelas')->nullable()->unique()
                ->after('jenis_guru')
                ->constrained('kelas', 'id_kelas')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('guru', function (Blueprint $table) {
            $table->dropForeign(['id_kelas']);
            $table->dropUnique(['id_kelas']);
            $table->dropColumn(['id_kelas', 'jenis_guru']);
        });
    }
};
