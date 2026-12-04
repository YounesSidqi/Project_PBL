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

    public function test_f4_page_has_catatan_and_foto_inputs_without_jam_bimbingan_field(): void
    {
        $response = $this->actingAs($this->mahasiswa)->get(route('form.f4.mahasiswa'));

        $response->assertOk();
        $response->assertSee('Ajukan Bimbingan');
        $response->assertSee('Catatan Pertemuan');
        $response->assertSee('Foto Dokumentasi Pertemuan');
        $response->assertDontSee('name="jam_bimbingan"', false);
        $response->assertDontSee('Pilih Jam Bimbingan');
    }

    public function test_mahasiswa_can_propose_bimbingan_with_catatan_and_foto_pertemuan(): void
    {
        Storage::fake('public');

        $photo = UploadedFile::fake()->image('pertemuan_1.jpg', 800, 600);

        $response = $this->actingAs($this->mahasiswa)->post(route('bimbingan_f4.store', $this->pengajuan), [
            'tanggal_bimbingan' => '2026-12-10',
            'materi_bimbingan' => 'Asistensi Bab III Metodologi',
            'catatan_pertemuan' => 'Membahas diagram arsitektur dan alur integrasi database.',
            'progres_laporan' => 'Draft Bab III selesai 65%',
            'foto_pertemuan' => $photo,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $bimbingan = BimbinganF4::firstOrFail();
        $this->assertSame(BimbinganF4::STATUS_PENGAJUAN, $bimbingan->status);
        $this->assertSame('Membahas diagram arsitektur dan alur integrasi database.', $bimbingan->catatan_pertemuan);
        $this->assertNull($bimbingan->jam_bimbingan);
        $this->assertNotNull($bimbingan->foto_pertemuan);
        Storage::disk('public')->assertExists($bimbingan->foto_pertemuan);

        // Foto dapat diakses & ditampilkan untuk mahasiswa dan dosen pembimbing
        $this->actingAs($this->mahasiswa)->get(route('bimbingan_f4.foto', $bimbingan))->assertOk();
        $this->actingAs($this->dosen)->get(route('bimbingan_f4.foto', $bimbingan))->assertOk();
        $this->actingAs($this->otherMahasiswa)->get(route('bimbingan_f4.foto', $bimbingan))->assertForbidden();
    }

    public function test_bimbingan_form_enforces_required_catatan_progres_and_foto(): void
    {
        $response = $this->actingAs($this->mahasiswa)->post(route('bimbingan_f4.store', $this->pengajuan), [
            'tanggal_bimbingan' => '2026-12-10',
            'materi_bimbingan' => 'Asistensi Bab II',
        ]);

        $response->assertSessionHasErrors(['catatan_pertemuan', 'progres_laporan', 'foto_pertemuan']);
        $this->assertDatabaseCount('form_f4_bimbingan', 0);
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
            'foto_pertemuan' => UploadedFile::fake()->image('sesi1.png', 640, 480),
        ])->assertRedirect();

        $bimbingan = BimbinganF4::firstOrFail();
        $this->assertSame(BimbinganF4::STATUS_PENGAJUAN, $bimbingan->status);

        // Tidak boleh langsung mulai atau selesai saat masih pengajuan
        $this->actingAs($this->dosen)->post(route('bimbingan_f4.mulai', $bimbingan))->assertSessionHas('error');
        $this->actingAs($this->dosen)->post(route('bimbingan_f4.selesai', $bimbingan))->assertSessionHas('error');

        // 2. Dosen tidak bisa mengirim revisi tanpa mengisi catatan ketersediaan
        $this->actingAs($this->dosen)
            ->post(route('bimbingan_f4.revisi_jadwal', $bimbingan), [
                'catatan_revisi_jadwal' => '',
            ])
            ->assertSessionHasErrors('catatan_revisi_jadwal');

        // 3. Dosen meminta revisi tanggal pertemuan -> status: revisi
        $availabilityNote = 'Maaf saya ada rapat jurusan tanggal 10 Des. Silakan ajukan ulang tanggal 11 Des.';
        $this->actingAs($this->dosen)
            ->post(route('bimbingan_f4.revisi_jadwal', $bimbingan), [
                'catatan_revisi_jadwal' => $availabilityNote,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $bimbingan->refresh();
        $this->assertSame(BimbinganF4::STATUS_REVISI, $bimbingan->status);
        $this->assertSame($availabilityNote, $bimbingan->catatan_revisi_jadwal);

        // 4. Mahasiswa melihat catatan revisi, catatan pertemuan, & foto di halaman Form F4
        $studentRevisiView = $this->actingAs($this->mahasiswa)->get(route('form.f4.mahasiswa'));
        $studentRevisiView->assertOk();
        $studentRevisiView->assertSee('Revisi Jadwal');
        $studentRevisiView->assertSee($availabilityNote);
        $studentRevisiView->assertSee('Presentasi awal arsitektur dan struktur tabel.');
        $studentRevisiView->assertSee('Foto Dokumentasi Pertemuan');

        // 5. Mahasiswa mengubah tanggal & catatan pertemuan -> status kembali: pengajuan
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
        $this->assertSame('2026-12-11', $bimbingan->tanggal_bimbingan->format('Y-m-d'));
        $this->assertNull($bimbingan->catatan_revisi_jadwal);

        // 6. Dosen ACC tanggal & wajib mengisi deskripsi pesan/link Zoom -> status: pending
        $this->actingAs($this->dosen)
            ->post(route('bimbingan_f4.approve', $bimbingan), ['deskripsi_jadwal' => ''])
            ->assertSessionHasErrors('deskripsi_jadwal');

        $zoomMessage = 'Jadwal ACC. Silakan gabung Zoom: https://zoom.us/j/987654321 Passcode: 12345';
        $this->actingAs($this->dosen)
            ->post(route('bimbingan_f4.approve', $bimbingan), [
                'deskripsi_jadwal' => $zoomMessage,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $bimbingan->refresh();
        $this->assertSame(BimbinganF4::STATUS_PENDING, $bimbingan->status);
        $this->assertSame($zoomMessage, $bimbingan->deskripsi_jadwal);

        // Mahasiswa melihat status Pending & link Zoom serta tidak boleh ubah/hapus lagi
        $studentPendingView = $this->actingAs($this->mahasiswa)->get(route('form.f4.mahasiswa'));
        $studentPendingView->assertOk();
        $studentPendingView->assertSee('Pending');
        $studentPendingView->assertSee('https://zoom.us/j/987654321');

        $this->actingAs($this->mahasiswa)
            ->put(route('bimbingan_f4.update', $bimbingan), [
                'tanggal_bimbingan' => '2026-12-12',
                'materi_bimbingan' => 'Coba ubah saat pending',
                'catatan_pertemuan' => 'Coba ubah',
                'progres_laporan' => 'Coba ubah',
            ])
            ->assertSessionHas('error');

        $this->actingAs($this->mahasiswa)
            ->delete(route('bimbingan_f4.destroy', $bimbingan))
            ->assertSessionHas('error');

        // 7. Dosen klik Mulai Bimbingan -> status: berjalan
        $this->actingAs($this->dosen)
            ->post(route('bimbingan_f4.mulai', $bimbingan))
            ->assertRedirect()
            ->assertSessionHas('success');

        $bimbingan->refresh();
        $this->assertSame(BimbinganF4::STATUS_BERJALAN, $bimbingan->status);
        $this->assertNotNull($bimbingan->mulai_at);

        // 8. Dosen klik Selesai Bimbingan -> status: selesai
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
        $this->assertSame('Lanjutkan ke implementasi Bab IV.', $bimbingan->catatan_dosen);
        $this->assertNotNull($bimbingan->selesai_at);
        $this->assertTrue($bimbingan->isCompleted());

        // PDF F4 menampilkan catatan pertemuan yang sudah selesai
        $pdfView = $this->actingAs($this->mahasiswa)->get(route('dokumen.f4', $this->pengajuan));
        $pdfView->assertOk();
        $pdfView->assertSee('Review Diagram Arsitektur');
        $pdfView->assertSee('Diskusi selesai dan disetujui lanjut ke Bab IV.');
    }

    public function test_unauthorized_users_cannot_manage_others_bimbingan_schedules(): void
    {
        Storage::fake('public');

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
            'foto_pertemuan' => UploadedFile::fake()->image('unauth.jpg'),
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
