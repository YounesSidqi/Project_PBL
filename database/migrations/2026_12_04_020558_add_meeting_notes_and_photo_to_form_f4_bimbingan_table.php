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
        Schema::table('form_f4_bimbingan', function (Blueprint $table) {
            $table->text('catatan_pertemuan')->nullable()->after('materi_bimbingan');
            $table->string('foto_pertemuan')->nullable()->after('catatan_pertemuan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('form_f4_bimbingan', function (Blueprint $table) {
            $table->dropColumn(['catatan_pertemuan', 'foto_pertemuan']);
        });
    }
};
