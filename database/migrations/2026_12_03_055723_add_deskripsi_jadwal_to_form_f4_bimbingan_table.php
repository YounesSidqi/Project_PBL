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
            $table->text('deskripsi_jadwal')->nullable()->after('jam_bimbingan');
            $table->timestamp('mulai_at')->nullable()->after('status');
            $table->timestamp('selesai_at')->nullable()->after('mulai_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('form_f4_bimbingan', function (Blueprint $table) {
            $table->dropColumn(['deskripsi_jadwal', 'mulai_at', 'selesai_at']);
        });
    }
};
