<?php

namespace Tests\Feature;

use App\Models\BimbinganF4;
use App\Models\Industri;
use App\Models\PengajuanMagang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BimbinganF4ScheduleTest extends TestCase
{
    use RefreshDatabase;

    private User $dosen;

    private User $otherDosen;

    private User $mahasiswa;

    private User $otherMahasiswa;

    private PengajuanMagang $pengajuan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dosen = User::factory()->create([
            'name' => 'Dr. Bambang Sutrisno, M.T.',
            'identifier' => '198503152010121002',
            'role' => 'dosen',
            'jurusan' => 'TI',
        ]);

        $this->otherDosen = User::factory()->create([
            'name' => 'Dr. Hendra Wijaya, M.Kom.',
            'identifier' => '198201012008121001',
            'role' => 'dosen',
            'jurusan' => 'TI',
        ]);

        $this->mahasiswa = User::factory()->create([
            'name' => 'Ahmad Fauzi',
            'identifier' => '2107411002',
            'role' => 'mahasiswa',
            'jurusan' => 'TI',
            'kelas' => 'TI-6A',
            'angkatan' => '2023',
            'dosen_id' => $this->dosen->id,
        ]);

        $this->otherMahasiswa = User::factory()->create([
            'name' => 'Budi Santoso',
            'identifier' => '2107411005',
            'role' => 'mahasiswa',
            'jurusan' => 'TI',
            'kelas' => 'TI-6B',
            'angkatan' => '2023',
            'dosen_id' => $this->otherDosen->id,
        ]);

        $industri = Industri::create([
            'nama_perusahaan' => 'PT Teknologi Nusantara',
            'bidang_usaha' => 'Software Engineering',
            'alamat' => 'Jakarta Selatan',
            'kota' => 'Jakarta Selatan',
            'status_verifikasi' => 'acc',
        ]);

        $this->pengajuan = PengajuanMagang::create([
            'mahasiswa_id' => $this->mahasiswa->id,
            'industri_id' => $industri->id,
            'dosen_id' => $this->dosen->id,
            'periode_magang' => '2025/2026 Genap',
            'status_dosen' => 'acc_kps',
            'status_surat_pengantar' => 'diterbitkan',
        ]);
    }

    public function test_f4_initial_proposal_has_no_photo_upload_or_jam_bimbingan_input(): void
    {
        $response = $this->actingAs($this->mahasiswa)->get(route('form.f4.mahasiswa'));

        $response->assertOk();
        $response->assertSee('Ajukan Bimbingan');
        $response->assertSee('Catatan Pertemuan');
        $response->assertDontSee('name="jam_bimbingan"', false);
        $response->assertDontSee('Pilih Jam Bimbingan');
        $response->assertDontSee('name="foto_pertemuan"', false);
    }

    public function test_mahasiswa_can_propose_bimbingan_without_photo_and_uploads_only_after_selesai(): void
    {
        Storage::fake('public');

        // 1. Mahasiswa mengajukan bimbingan tanpa foto dokumentasi
        $response = $this->actingAs($this->mahasiswa)->post(route('bimbingan_f4.store', $this->pengajuan), [
            'tanggal_bimbingan' => '2026-12-10',
            'materi_bimbingan' => 'Asistensi Bab III Metodologi',
            'catatan_pertemuan' => 'Membahas diagram arsitektur dan alur integrasi database.',
            'progres_laporan' => 'Draft Bab III selesai 65%',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $bimbingan = BimbinganF4::firstOrFail();
        $this->assertSame(BimbinganF4::STATUS_PENGAJUAN, $bimbingan->status);
        $this->assertNull($bimbingan->jam_bimbingan);
        $this->assertNull($bimbingan->foto_pertemuan);

        // 2. Upload dokumentasi ditolak jika dosen belum menandai Bimbingan Selesai
        $photo = UploadedFile::fake()->image('pertemuan_1.jpg', 800, 600);
        $this->actingAs($this->mahasiswa)
            ->post(route('bimbingan_f4.upload_dokumentasi', $bimbingan), [
                'foto_pertemuan' => $photo,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertNull($bimbingan->fresh()->foto_pertemuan);

        // 3. Dosen ACC -> Mulai -> Bimbingan Selesai
        $this->actingAs($this->dosen)->post(route('bimbingan_f4.approve', $bimbingan), [
            'deskripsi_jadwal' => 'Silakan bergabung Zoom jam 10:00.',
        ])->assertRedirect();

        $this->actingAs($this->dosen)->post(route('bimbingan_f4.mulai', $bimbingan))->assertRedirect();

        $this->actingAs($this->dosen)->post(route('bimbingan_f4.selesai', $bimbingan), [
            'catatan_pertemuan' => 'Sesi berjalan lancar.',
            'progres_laporan' => 'Bab III siap lanjut',
            'catatan_dosen' => 'Lanjutkan ke implementasi.',
        ])->assertRedirect();

        // 4. Setelah selesai, halaman mahasiswa menampilkan form upload dokumentasi dengan tombol Submit disabled awal
        $afterDoneView = $this->actingAs($this->mahasiswa)->get(route('form.f4.mahasiswa'));
        $afterDoneView->assertOk()
            ->assertSee('Upload Foto Dokumentasi Pertemuan')
            ->assertSee('Submit Dokumentasi')
            ->assertSee('name="foto_pertemuan"', false);

        // 5. Submit tanpa file ditolak validasi
        $this->actingAs($this->mahasiswa)
            ->post(route('bimbingan_f4.upload_dokumentasi', $bimbingan), [])
            ->assertSessionHasErrors('foto_pertemuan');

        // 6. Mahasiswa mengunggah foto dokumentasi setelah selesai
        $this->actingAs($this->mahasiswa)
            ->post(route('bimbingan_f4.upload_dokumentasi', $bimbingan), [
                'foto_pertemuan' => UploadedFile::fake()->image('dokumentasi_selesai.jpg', 800, 600),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $bimbingan->refresh();
        $this->assertNotNull($bimbingan->foto_pertemuan);
        Storage::disk('public')->assertExists($bimbingan->foto_pertemuan);

        // Foto dapat diakses mahasiswa & dosen pembimbing, ditolak untuk mahasiswa lain
        $this->actingAs($this->mahasiswa)->get(route('bimbingan_f4.foto', $bimbingan))->assertOk();
        $this->actingAs($this->dosen)->get(route('bimbingan_f4.foto', $bimbingan))->assertOk();
        $this->actingAs($this->otherMahasiswa)->get(route('bimbingan_f4.foto', $bimbingan))->assertForbidden();
    }

    public function test_bimbingan_form_enforces_required_catatan_and_progres(): void
    {
        $response = $this->actingAs($this->mahasiswa)->post(route('bimbingan_f4.store', $this->pengajuan), [
            'tanggal_bimbingan' => '2026-12-10',
            'materi_bimbingan' => 'Asistensi Bab II',
        ]);

        $response->assertSessionHasErrors(['catatan_pertemuan', 'progres_laporan']);
        $this->assertDatabaseCount('form_f4_bimbingan', 0);
    }

    public function test_dosen_can_accept_all_pending_f4_proposals_at_once(): void
    {
        $b1 = BimbinganF4::create([
            'pengajuan_magang_id' => $this->pengajuan->id,
            'mahasiswa_id' => $this->mahasiswa->id,
            'dosen_id' => $this->dosen->id,
            'sesi_ke' => 1,
            'tanggal_bimbingan' => '2026-12-10',
            'materi_bimbingan' => 'Sesi 1',
            'catatan_pertemuan' => 'Catatan 1',
            'progres_laporan' => 'Bab I',
            'status' => BimbinganF4::STATUS_PENGAJUAN,
        ]);

        $b2 = BimbinganF4::create([
            'pengajuan_magang_id' => $this->pengajuan->id,
            'mahasiswa_id' => $this->mahasiswa->id,
            'dosen_id' => $this->dosen->id,
            'sesi_ke' => 2,
            'tanggal_bimbingan' => '2026-12-12',
            'materi_bimbingan' => 'Sesi 2',
            'catatan_pertemuan' => 'Catatan 2',
            'progres_laporan' => 'Bab II',
            'status' => BimbinganF4::STATUS_PENGAJUAN,
        ]);

        // Halaman F4 Dosen menampilkan tombol Accept All
        $this->actingAs($this->dosen)
            ->get(route('form.f4.dosen', ['pengajuan_id' => $this->pengajuan->id]))
            ->assertOk()
            ->assertSee('Accept All (2)');

        // Mahasiswa dilarang memanggil Accept All
        $this->actingAs($this->mahasiswa)
            ->post(route('bimbingan_f4.accept_all'), [
                'pengajuan_magang_id' => $this->pengajuan->id,
            ])
            ->assertForbidden();

        // Dosen mengeksekusi Accept All
        $this->actingAs($this->dosen)
            ->post(route('bimbingan_f4.accept_all'), [
                'pengajuan_magang_id' => $this->pengajuan->id,
                'deskripsi_jadwal' => 'Disetujui serentak, link Zoom menyusul di grup.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(BimbinganF4::STATUS_PENDING, $b1->fresh()->status);
        $this->assertSame(BimbinganF4::STATUS_PENDING, $b2->fresh()->status);
        $this->assertSame('Disetujui serentak, link Zoom menyusul di grup.', $b1->fresh()->deskripsi_jadwal);
    }

    public function test_full_bimbingan_lifecycle_pengajuan_revisi_pending_berjalan_selesai(): void
    {
        Storage::fake('public');

        // 1. Mahasiswa mengajukan bimbingan -> status: pengajuan
        $this->actingAs($this->mahasiswa)->post(route('bimbingan_f4.store', $this->pengajuan), [
            'tanggal_bimbingan' => '2026-12-10',
            'materi_bimbingan' => 'Review Diagram Arsitektur',
            'catatan_pertemuan' => 'Presentasi awal arsitektur dan struktur tabel.',
            'progres_laporan' => 'Diagram sistem selesai',
        ])->assertRedirect();

        $bimbingan = BimbinganF4::firstOrFail();
        $this->assertSame(BimbinganF4::STATUS_PENGAJUAN, $bimbingan->status);

        // Tidak boleh langsung mulai atau selesai saat masih pengajuan
        $this->actingAs($this->dosen)->post(route('bimbingan_f4.mulai', $bimbingan))->assertSessionHas('error');
        $this->actingAs($this->dosen)->post(route('bimbingan_f4.selesai', $bimbingan))->assertSessionHas('error');

        // 2. Dosen meminta revisi tanggal pertemuan -> status: revisi
        $availabilityNote = 'Maaf saya ada rapat prodi tanggal 10 Des. Silakan ajukan ulang tanggal 11 Des.';
        $this->actingAs($this->dosen)
            ->post(route('bimbingan_f4.revisi_jadwal', $bimbingan), [
                'catatan_revisi_jadwal' => $availabilityNote,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $bimbingan->refresh();
        $this->assertSame(BimbinganF4::STATUS_REVISI, $bimbingan->status);

        // 3. Mahasiswa melihat catatan revisi dan mengajukan ulang tanggal
        $studentRevisiView = $this->actingAs($this->mahasiswa)->get(route('form.f4.mahasiswa'));
        $studentRevisiView->assertOk()
            ->assertSee('Revisi Jadwal')
            ->assertSee($availabilityNote)
            ->assertSee('Presentasi awal arsitektur dan struktur tabel.');

        $this->actingAs($this->mahasiswa)
            ->put(route('bimbingan_f4.update', $bimbingan), [
                'tanggal_bimbingan' => '2026-12-11',
                'materi_bimbingan' => 'Review Diagram Arsitektur',
                'catatan_pertemuan' => 'Pembaruan diagram ERD dan relasi antar tabel.',
                'progres_laporan' => 'Diagram sistem dan ERD selesai',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $bimbingan->refresh();
        $this->assertSame(BimbinganF4::STATUS_PENGAJUAN, $bimbingan->status);

        // 4. Dosen ACC tanggal -> status: pending
        $zoomMessage = 'Jadwal ACC. Silakan gabung Zoom: https://zoom.us/j/987654321 Passcode: 12345';
        $this->actingAs($this->dosen)
            ->post(route('bimbingan_f4.approve', $bimbingan), [
                'deskripsi_jadwal' => $zoomMessage,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $bimbingan->refresh();
        $this->assertSame(BimbinganF4::STATUS_PENDING, $bimbingan->status);

        $studentPendingView = $this->actingAs($this->mahasiswa)->get(route('form.f4.mahasiswa'));
        $studentPendingView->assertOk()
            ->assertSee('Pending')
            ->assertSee('https://zoom.us/j/987654321');

        // 5. Dosen klik Mulai Bimbingan -> status: berjalan
        $this->actingAs($this->dosen)
            ->post(route('bimbingan_f4.mulai', $bimbingan))
            ->assertRedirect()
            ->assertSessionHas('success');

        $bimbingan->refresh();
        $this->assertSame(BimbinganF4::STATUS_BERJALAN, $bimbingan->status);

        // 6. Dosen klik Bimbingan Selesai -> status: selesai
        $this->actingAs($this->dosen)
            ->post(route('bimbingan_f4.selesai', $bimbingan), [
                'catatan_pertemuan' => 'Diskusi selesai dan disetujui lanjut ke Bab IV.',
                'progres_laporan' => 'Bab III dan ERD sudah direvisi sesuai arahan',
                'catatan_dosen' => 'Lanjutkan ke implementasi Bab IV.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $bimbingan->refresh();
        $this->assertSame(BimbinganF4::STATUS_SELESAI, $bimbingan->status);
        $this->assertTrue($bimbingan->isCompleted());

        // PDF F4 menampilkan catatan pertemuan yang sudah selesai
        $pdfView = $this->actingAs($this->mahasiswa)->get(route('dokumen.f4', $this->pengajuan));
        $pdfView->assertOk()
            ->assertSee('Review Diagram Arsitektur')
            ->assertSee('Diskusi selesai dan disetujui lanjut ke Bab IV.');
    }

    public function test_unauthorized_users_cannot_manage_others_bimbingan_schedules(): void
    {
        $bimbingan = BimbinganF4::create([
            'pengajuan_magang_id' => $this->pengajuan->id,
            'mahasiswa_id' => $this->mahasiswa->id,
            'dosen_id' => $this->dosen->id,
            'sesi_ke' => 1,
            'tanggal_bimbingan' => '2026-12-10',
            'materi_bimbingan' => 'Konsultasi Awal',
            'catatan_pertemuan' => 'Catatan awal',
            'progres_laporan' => 'Bab I',
            'status' => BimbinganF4::STATUS_PENGAJUAN,
        ]);

        $this->actingAs($this->otherMahasiswa)->post(route('bimbingan_f4.store', $this->pengajuan), [
            'tanggal_bimbingan' => '2026-12-10',
            'materi_bimbingan' => 'Unauthorized',
            'catatan_pertemuan' => 'Unauthorized',
            'progres_laporan' => 'Unauthorized',
        ])->assertForbidden();

        $this->actingAs($this->otherMahasiswa)->put(route('bimbingan_f4.update', $bimbingan), [
            'tanggal_bimbingan' => '2026-12-11',
            'materi_bimbingan' => 'Unauthorized',
            'catatan_pertemuan' => 'Unauthorized',
            'progres_laporan' => 'Unauthorized',
        ])->assertForbidden();

        $this->actingAs($this->otherDosen)->post(route('bimbingan_f4.revisi_jadwal', $bimbingan), [
            'catatan_revisi_jadwal' => 'Bukan dosen pembimbingnya.',
        ])->assertForbidden();

        $this->actingAs($this->otherDosen)->post(route('bimbingan_f4.approve', $bimbingan), [
            'deskripsi_jadwal' => 'Link zoom',
        ])->assertForbidden();

        $this->actingAs($this->otherDosen)->post(route('bimbingan_f4.mulai', $bimbingan))
            ->assertForbidden();

        $this->actingAs($this->otherDosen)->post(route('bimbingan_f4.selesai', $bimbingan), [
            'progres_laporan' => 'Bab I',
            'catatan_dosen' => 'Ok',
        ])->assertForbidden();
    }
}
