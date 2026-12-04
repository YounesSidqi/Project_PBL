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
        Schema::table('users', function (Blueprint $table) {
            $table->string('kelas', 30)->nullable()->after('jurusan')->index();
            $table->string('angkatan', 10)->nullable()->after('kelas')->index();
        });

        Schema::table('pengajuan_magangs', function (Blueprint $table) {
            $table->string('periode_magang', 50)->nullable()->after('posisi_magang')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengajuan_magangs', function (Blueprint $table) {
            $table->dropColumn('periode_magang');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['kelas', 'angkatan']);
        });
    }
};
