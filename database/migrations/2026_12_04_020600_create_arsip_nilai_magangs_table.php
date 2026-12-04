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
        Schema::create('arsip_nilai_magangs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_magang_id')->nullable()->constrained('pengajuan_magangs')->nullOnDelete();
            $table->foreignId('mahasiswa_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('dosen_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('industri_id')->nullable()->constrained('industris')->nullOnDelete();
            $table->string('nim', 50)->index();
            $table->string('nama_mahasiswa');
            $table->string('jurusan', 20)->nullable()->index();
            $table->string('prodi', 120)->nullable();
            $table->string('kelas', 30)->nullable()->index();
            $table->string('angkatan', 10)->nullable()->index();
            $table->string('periode_magang', 50)->index();
            $table->string('nama_perusahaan')->nullable();
            $table->string('nama_dosen')->nullable();
            $table->float('skor_f5_softskill')->default(0);
            $table->float('skor_f5_hardskill')->default(0);
            $table->float('total_f5')->default(0);
            $table->json('rincian_f5')->nullable();
            $table->float('skor_f6_pelaporan')->default(0);
            $table->float('skor_f6_presentasi')->default(0);
            $table->float('skor_f6_bimbingan')->default(0);
            $table->float('total_f6')->default(0);
            $table->json('rincian_f6')->nullable();
            $table->string('nilai_akhir_fuzzy', 30);
            $table->float('fuzzy_score_num');
            $table->float('fuzzy_percentage');
            $table->string('grade_akhir', 5)->index();
            $table->integer('jumlah_bimbingan_selesai')->default(0);
            $table->string('metode_perhitungan', 60)->default('Fuzzy Sugeno Orde-1');
            $table->timestamp('diarsipkan_pada')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('arsip_nilai_magangs');
    }
};
