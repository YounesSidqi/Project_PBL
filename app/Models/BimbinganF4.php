<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BimbinganF4 extends Model
{
    use HasFactory;

    protected $table = 'form_f4_bimbingan';

    public const STATUS_PENGAJUAN = 'pengajuan';

    public const STATUS_REVISI = 'revisi';

    public const STATUS_PENDING = 'pending';

    public const STATUS_BERJALAN = 'berjalan';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_ACC = 'acc';

    /**
     * Daftar slot jam bimbingan yang tersedia.
     *
     * @var array<string, string>
     */
    public const JAM_SLOTS = [
        '09:00 - 10:00' => '09:00 - 10:00 WIB',
        '10:00 - 11:00' => '10:00 - 11:00 WIB',
        '13:00 - 14:00' => '13:00 - 14:00 WIB',
        '15:00 - 16:00' => '15:00 - 16:00 WIB',
    ];

    protected $fillable = [
        'pengajuan_magang_id',
        'mahasiswa_id',
        'dosen_id',
        'sesi_ke',
        'tanggal_bimbingan',
        'jam_bimbingan',
        'deskripsi_jadwal',
        'materi_bimbingan',
        'catatan_pertemuan',
        'foto_pertemuan',
        'progres_laporan',
        'catatan_dosen',
        'catatan_revisi_jadwal',
        'status',
        'mulai_at',
        'selesai_at',
    ];

    /**
     * Daftar nilai slot jam bimbingan yang valid untuk validasi.
     *
     * @return list<string>
     */
    public static function jamSlotValues(): array
    {
        return array_keys(self::JAM_SLOTS);
    }

    /**
     * Daftar status yang dihitung sebagai sesi bimbingan selesai.
     *
     * @return list<string>
     */
    public static function completedStatuses(): array
    {
        return [self::STATUS_SELESAI, self::STATUS_ACC];
    }

    /**
     * Apakah sesi bimbingan sudah selesai.
     */
    public function isCompleted(): bool
    {
        return in_array($this->status, self::completedStatuses(), true);
    }

    /**
     * Apakah pengajuan masih boleh diubah atau dibatalkan oleh mahasiswa.
     */
    public function isEditableByMahasiswa(): bool
    {
        return in_array($this->status, [self::STATUS_PENGAJUAN, self::STATUS_REVISI], true);
    }

    protected function casts(): array
    {
        return [
            'tanggal_bimbingan' => 'date',
            'sesi_ke' => 'integer',
            'mulai_at' => 'datetime',
            'selesai_at' => 'datetime',
        ];
    }

    public function pengajuanMagang()
    {
        return $this->belongsTo(PengajuanMagang::class, 'pengajuan_magang_id');
    }

    public function mahasiswa()
    {
        return $this->belongsTo(User::class, 'mahasiswa_id');
    }

    public function dosen()
    {
        return $this->belongsTo(User::class, 'dosen_id');
    }
}
