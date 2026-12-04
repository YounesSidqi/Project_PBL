<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArsipNilaiMagang extends Model
{
    use HasFactory;

    protected $table = 'arsip_nilai_magangs';

    protected $fillable = [
        'pengajuan_magang_id',
        'mahasiswa_id',
        'dosen_id',
        'industri_id',
        'nim',
        'nama_mahasiswa',
        'jurusan',
        'prodi',
        'kelas',
        'angkatan',
        'periode_magang',
        'nama_perusahaan',
        'nama_dosen',
        'skor_f5_softskill',
        'skor_f5_hardskill',
        'total_f5',
        'rincian_f5',
        'skor_f6_pelaporan',
        'skor_f6_presentasi',
        'skor_f6_bimbingan',
        'total_f6',
        'rincian_f6',
        'nilai_akhir_fuzzy',
        'fuzzy_score_num',
        'fuzzy_percentage',
        'grade_akhir',
        'jumlah_bimbingan_selesai',
        'metode_perhitungan',
        'diarsipkan_pada',
    ];

    protected function casts(): array
    {
        return [
            'skor_f5_softskill' => 'float',
            'skor_f5_hardskill' => 'float',
            'total_f5' => 'float',
            'rincian_f5' => 'array',
            'skor_f6_pelaporan' => 'float',
            'skor_f6_presentasi' => 'float',
            'skor_f6_bimbingan' => 'float',
            'total_f6' => 'float',
            'rincian_f6' => 'array',
            'fuzzy_score_num' => 'float',
            'fuzzy_percentage' => 'float',
            'jumlah_bimbingan_selesai' => 'integer',
            'diarsipkan_pada' => 'datetime',
        ];
    }

    public function pengajuanMagang(): BelongsTo
    {
        return $this->belongsTo(PengajuanMagang::class, 'pengajuan_magang_id');
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mahasiswa_id');
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dosen_id');
    }

    public function industri(): BelongsTo
    {
        return $this->belongsTo(Industri::class, 'industri_id');
    }

    /**
     * Scope isolasi jurusan untuk Admin.
     */
    public function scopeForAdmin(Builder $query, ?User $admin): Builder
    {
        if (! $admin || $admin->role !== 'admin' || ! $admin->effective_jurusan) {
            return $query;
        }

        return $query->where('jurusan', $admin->effective_jurusan);
    }

    /**
     * Apakah nilai arsip memenuhi syarat kelulusan (Grade C ke atas).
     */
    public function isLulus(): bool
    {
        return ! in_array($this->grade_akhir, ['D', 'E'], true);
    }
}
