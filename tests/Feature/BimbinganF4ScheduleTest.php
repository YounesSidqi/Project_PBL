<?php

namespace Tests\Feature;

use App\Models\BimbinganF4;
use App\Models\Industri;
use App\Models\PengajuanMagang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            'dosen_id' => $this->dosen->id,
        ]);

        $this->otherMahasiswa = User::factory()->create([
            'name' => 'Budi Santoso',
            'identifier' => '2107411005',
            'role' => 'mahasiswa',
            'jurusan' => 'TI',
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
            'status_dosen' => 'acc_kps',
            'status_surat_pengantar' => 'diterbitkan',
        ]);
    }

    public function test_mahasiswa_sees_all_four_time_slots_on_f4_page(): void
    {
        $response = $this->actingAs($this->mahasiswa)->get(route('form.f4.mahasiswa'));

        $response->assertOk();
        $response->assertSee('Ajukan Bimbingan');
        $response->assertSee('09:00 - 10:00 WIB');
        $response->assertSee('10:00 - 11:00 WIB');
        $response->assertSee('13:00 - 14:00 WIB');
        $response->assertSee('15:00 - 16:00 WIB');
    }

    public function test_mahasiswa_can_propose_bimbingan_with_date_and_allowed_time_slot(): void
    {
        $response = $this->actingAs($this->mahasiswa)->post(route('bimbingan_f4.store', $this->pengajuan), [
            'tanggal_bimbingan' => '2026-12-10',
            'jam_bimbingan' => '09:00 - 10:00',
            'materi_bimbingan' => 'Asistensi Bab III Metodologi',
            'progres_laporan' => 'Draft Bab III selesai 65%',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('form_f4_bimbingan', [
            'pengajuan_magang_id' => $this->pengajuan->id,
            'mahasiswa_id' => $this->mahasiswa->id,
            'dosen_id' => $this->dosen->id,
            'sesi_ke' => 1,
            'jam_bimbingan' => '09:00 - 10:00',
            'materi_bimbingan' => 'Asistensi Bab III Metodologi',
            'status' => BimbinganF4::STATUS_PENGAJUAN,
        ]);
    }

    public function test_mahasiswa_cannot_propose_bimbingan_with_invalid_or_missing_time_slot(): void
    {
        $invalidSlotResponse = $this->actingAs($this->mahasiswa)->post(route('bimbingan_f4.store', $this->pengajuan), [
            'tanggal_bimbingan' => '2026-12-10',
            'jam_bimbingan' => '11:00 - 12:00',
            'materi_bimbingan' => 'Asistensi Bab II',
        ]);

        $invalidSlotResponse->assertSessionHasErrors('jam_bimbingan');

        $missingSlotResponse = $this->actingAs($this->mahasiswa)->post(route('bimbingan_f4.store', $this->pengajuan), [
            'tanggal_bimbingan' => '2026-12-10',
            'materi_bimbingan' => 'Asistensi Bab II',
        ]);

        $missingSlotResponse->assertSessionHasErrors('jam_bimbingan');
        $this->assertDatabaseCount('form_f4_bimbingan', 0);
    }

    public function test_full_bimbingan_lifecycle_pengajuan_revisi_pending_berjalan_selesai(): void
    {
        // 1. Mahasiswa mengajukan jadwal bimbingan -> status: pengajuan
        $this->actingAs($this->mahasiswa)->post(route('bimbingan_f4.store', $this->pengajuan), [
            'tanggal_bimbingan' => '2026-12-10',
            'jam_bimbingan' => '10:00 - 11:00',
            'materi_bimbingan' => 'Review Diagram Arsitektur',
            'progres_laporan' => 'Diagram sistem selesai',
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

        // 3. Dosen meminta revisi tanggal & jam dengan keterangan waktu tersedia -> status: revisi
        $availabilityNote = 'Maaf saya ada rapat jurusan jam 10-11. Saya bisa hari Jumat tanggal 11 Des jam 13:00 - 14:00 atau 15:00 - 16:00.';
        $this->actingAs($this->dosen)
            ->post(route('bimbingan_f4.revisi_jadwal', $bimbingan), [
                'catatan_revisi_jadwal' => $availabilityNote,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $bimbingan->refresh();
        $this->assertSame(BimbinganF4::STATUS_REVISI, $bimbingan->status);
        $this->assertSame($availabilityNote, $bimbingan->catatan_revisi_jadwal);

        // 4. Mahasiswa melihat catatan revisi jadwal dari dosen di halaman Form F4
        $studentRevisiView = $this->actingAs($this->mahasiswa)->get(route('form.f4.mahasiswa'));
        $studentRevisiView->assertOk();
        $studentRevisiView->assertSee('Revisi Jadwal');
        $studentRevisiView->assertSee($availabilityNote);
        $studentRevisiView->assertSee('Revisi Tanggal &amp; Jam', false);

        // 5. Mahasiswa mengubah tanggal & jam bimbingan -> status kembali: pengajuan
        $this->actingAs($this->mahasiswa)
            ->put(route('bimbingan_f4.update', $bimbingan), [
                'tanggal_bimbingan' => '2026-12-11',
                'jam_bimbingan' => '15:00 - 16:00',
                'materi_bimbingan' => 'Review Diagram Arsitektur',
                'progres_laporan' => 'Diagram sistem dan ERD selesai',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $bimbingan->refresh();
        $this->assertSame(BimbinganF4::STATUS_PENGAJUAN, $bimbingan->status);
        $this->assertSame('2026-12-11', $bimbingan->tanggal_bimbingan->format('Y-m-d'));
        $this->assertSame('15:00 - 16:00', $bimbingan->jam_bimbingan);
        $this->assertNull($bimbingan->catatan_revisi_jadwal);

        // 6. Dosen ACC waktu dan mengirim deskripsi berisi link Zoom -> status: pending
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

        // Mahasiswa melihat status Pending & link Zoom yang bisa diklik, serta tidak boleh ubah/hapus lagi
        $studentPendingView = $this->actingAs($this->mahasiswa)->get(route('form.f4.mahasiswa'));
        $studentPendingView->assertOk();
        $studentPendingView->assertSee('Pending');
        $studentPendingView->assertSee('https://zoom.us/j/987654321');

        $this->actingAs($this->mahasiswa)
            ->put(route('bimbingan_f4.update', $bimbingan), [
                'tanggal_bimbingan' => '2026-12-12',
                'jam_bimbingan' => '13:00 - 14:00',
                'materi_bimbingan' => 'Coba ubah saat pending',
            ])
            ->assertSessionHas('error');

        $this->actingAs($this->mahasiswa)
            ->delete(route('bimbingan_f4.destroy', $bimbingan))
            ->assertSessionHas('error');

        // Dosen melihat tombol Mulai Bimbingan saat status Pending
        $dosenPendingView = $this->actingAs($this->dosen)->get(route('form.f4.dosen', ['pengajuan_id' => $this->pengajuan->id]));
        $dosenPendingView->assertOk();
        $dosenPendingView->assertSee('Mulai Bimbingan');

        // Tidak boleh langsung selesai sebelum dimulai
        $this->actingAs($this->dosen)->post(route('bimbingan_f4.selesai', $bimbingan))->assertSessionHas('error');

        // 7. Dosen klik Mulai Bimbingan -> status: berjalan
        $this->actingAs($this->dosen)
            ->post(route('bimbingan_f4.mulai', $bimbingan))
            ->assertRedirect()
            ->assertSessionHas('success');

        $bimbingan->refresh();
        $this->assertSame(BimbinganF4::STATUS_BERJALAN, $bimbingan->status);
        $this->assertNotNull($bimbingan->mulai_at);

        // Dosen melihat tombol Selesai Bimbingan saat status Berjalan
        $dosenBerjalanView = $this->actingAs($this->dosen)->get(route('form.f4.dosen', ['pengajuan_id' => $this->pengajuan->id]));
        $dosenBerjalanView->assertOk();
        $dosenBerjalanView->assertSee('Berjalan');
        $dosenBerjalanView->assertSee('Selesai Bimbingan');

        // 8. Dosen klik Selesai Bimbingan -> status: selesai
        $this->actingAs($this->dosen)
            ->post(route('bimbingan_f4.selesai', $bimbingan), [
                'progres_laporan' => 'Bab III dan ERD sudah direvisi sesuai arahan',
                'catatan_dosen' => 'Lanjutkan ke implementasi Bab IV.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $bimbingan->refresh();
        $this->assertSame(BimbinganF4::STATUS_SELESAI, $bimbingan->status);
        $this->assertSame('Lanjutkan ke implementasi Bab IV.', $bimbingan->catatan_dosen);
        $this->assertSame('Bab III dan ERD sudah direvisi sesuai arahan', $bimbingan->progres_laporan);
        $this->assertNotNull($bimbingan->selesai_at);
        $this->assertTrue($bimbingan->isCompleted());

        // PDF F4 hanya menampilkan sesi yang sudah selesai
        $pdfView = $this->actingAs($this->mahasiswa)->get(route('dokumen.f4', $this->pengajuan));
        $pdfView->assertOk();
        $pdfView->assertSee('Review Diagram Arsitektur');
        $pdfView->assertSee('15:00 - 16:00 WIB');
    }

    public function test_unauthorized_users_cannot_manage_others_bimbingan_schedules(): void
    {
        $bimbingan = BimbinganF4::create([
            'pengajuan_magang_id' => $this->pengajuan->id,
            'mahasiswa_id' => $this->mahasiswa->id,
            'dosen_id' => $this->dosen->id,
            'sesi_ke' => 1,
            'tanggal_bimbingan' => '2026-12-10',
            'jam_bimbingan' => '13:00 - 14:00',
            'materi_bimbingan' => 'Konsultasi Awal',
            'status' => BimbinganF4::STATUS_PENGAJUAN,
        ]);

        // Mahasiswa lain tidak boleh membuat / mengubah bimbingan milik mahasiswa ini
        $this->actingAs($this->otherMahasiswa)->post(route('bimbingan_f4.store', $this->pengajuan), [
            'tanggal_bimbingan' => '2026-12-10',
            'jam_bimbingan' => '09:00 - 10:00',
            'materi_bimbingan' => 'Unauthorized',
        ])->assertForbidden();

        $this->actingAs($this->otherMahasiswa)->put(route('bimbingan_f4.update', $bimbingan), [
            'tanggal_bimbingan' => '2026-12-11',
            'jam_bimbingan' => '10:00 - 11:00',
            'materi_bimbingan' => 'Unauthorized',
        ])->assertForbidden();

        // Dosen lain tidak boleh meminta revisi jadwal, ACC, memulai, atau menyelesaikan bimbingan mahasiswa ini
        $this->actingAs($this->otherDosen)->post(route('bimbingan_f4.revisi_jadwal', $bimbingan), [
            'catatan_revisi_jadwal' => 'Bukan dosen pembimbingnya.',
        ])->assertForbidden();

        $this->actingAs($this->otherDosen)->post(route('bimbingan_f4.approve', $bimbingan))
            ->assertForbidden();

        $this->actingAs($this->otherDosen)->post(route('bimbingan_f4.mulai', $bimbingan))
            ->assertForbidden();

        $this->actingAs($this->otherDosen)->post(route('bimbingan_f4.selesai', $bimbingan))
            ->assertForbidden();
    }
}
