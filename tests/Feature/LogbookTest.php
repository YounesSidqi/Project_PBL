<?php

namespace Tests\Feature;

use App\Models\Logbook;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogbookTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_create_logbook(): void
    {
        $dosen = User::create([
            'name' => 'Dr. Bambang Sutrisno, M.T.',
            'identifier' => '198503152010121002',
            'email' => 'bambang@pnj.ac.id',
            'password' => bcrypt('password123'),
            'role' => 'dosen',
        ]);

        $student = User::create([
            'name' => 'Ahmad Fauzi',
            'identifier' => '2107411002',
            'email' => 'ahmad@stu.pnj.ac.id',
            'password' => bcrypt('password123'),
            'role' => 'mahasiswa',
            'dosen_id' => $dosen->id,
            'prodi' => 'Teknik Informatika (D4)',
        ]);

        $response = $this->actingAs($student)->post(route('logbooks.store'), [
            'subject' => 'Automated Feature Test Entry',
            'tanggal' => now()->format('Y-m-d'),
            'content' => 'Hari ini saya melakukan pengujian automated testing untuk fitur logbook harian mahasiswa magang di perusahaan.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('form_f3_logbook', [
            'user_id' => $student->id,
            'subject' => 'Automated Feature Test Entry',
            'status' => 'pending',
        ]);
    }

    public function test_student_can_update_their_logbook(): void
    {
        $dosen = User::create([
            'name' => 'Dr. Bambang Sutrisno, M.T.',
            'identifier' => '198503152010121002',
            'email' => 'bambang@pnj.ac.id',
            'password' => bcrypt('password123'),
            'role' => 'dosen',
        ]);

        $student = User::create([
            'name' => 'Ahmad Fauzi',
            'identifier' => '2107411002',
            'email' => 'ahmad@stu.pnj.ac.id',
            'password' => bcrypt('password123'),
            'role' => 'mahasiswa',
            'dosen_id' => $dosen->id,
            'prodi' => 'Teknik Informatika (D4)',
        ]);

        $logbook = Logbook::create([
            'user_id' => $student->id,
            'dosen_id' => $student->dosen_id,
            'subject' => 'Original Subject',
            'tanggal' => now(),
            'content' => 'Deskripsi lama yang akan diperbarui dalam test.',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($student)->put(route('logbooks.update', $logbook), [
            'subject' => 'Updated Subject Test',
            'tanggal' => now()->format('Y-m-d'),
            'content' => 'Hari ini saya memperbarui deskripsi kegiatan harian secara lengkap bersama pembimbing lapangan di divisi backend.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('form_f3_logbook', [
            'id' => $logbook->id,
            'subject' => 'Updated Subject Test',
        ]);
    }

    public function test_dosen_can_request_revision_and_approve_logbook(): void
    {
        $dosen = User::create([
            'name' => 'Dr. Bambang Sutrisno, M.T.',
            'identifier' => '198503152010121002',
            'email' => 'bambang@pnj.ac.id',
            'password' => bcrypt('password123'),
            'role' => 'dosen',
        ]);

        $student = User::create([
            'name' => 'Ahmad Fauzi',
            'identifier' => '2107411002',
            'email' => 'ahmad@stu.pnj.ac.id',
            'password' => bcrypt('password123'),
            'role' => 'mahasiswa',
            'dosen_id' => $dosen->id,
            'prodi' => 'Teknik Informatika (D4)',
        ]);

        $logbook = Logbook::create([
            'user_id' => $student->id,
            'dosen_id' => $dosen->id,
            'subject' => 'Test Subject Review',
            'tanggal' => now(),
            'content' => 'Uraian aktivitas magang untuk diverifikasi dosen.',
            'status' => 'pending',
        ]);

        // Dosen requests revision
        $revResponse = $this->actingAs($dosen)->post(route('logbooks.updateStatus', $logbook), [
            'status' => 'revision',
            'feedback' => 'Tolong lengkapi hasil benchmarking.',
        ]);

        $revResponse->assertRedirect();
        $this->assertEquals('revision', $logbook->fresh()->status);
        $this->assertEquals('Tolong lengkapi hasil benchmarking.', $logbook->fresh()->feedback);

        // Student updates and resubmits
        $this->actingAs($student)->put(route('logbooks.update', $logbook), [
            'subject' => 'Test Subject Review (Revisi Selesai)',
            'tanggal' => now()->format('Y-m-d'),
            'content' => 'Uraian aktivitas magang hari ini sudah ditambahkan hasil lengkap pengujian benchmarking performa server secara menyeluruh.',
        ]);

        $this->assertEquals('pending', $logbook->fresh()->status);

        // Dosen approves
        $appResponse = $this->actingAs($dosen)->post(route('logbooks.updateStatus', $logbook), [
            'status' => 'approved',
            'feedback' => 'Sangat bagus, logbook disetujui.',
        ]);

        $appResponse->assertRedirect();
        $this->assertEquals('approved', $logbook->fresh()->status);
    }

    public function test_logbook_f3_rejects_content_below_10_words_and_preserves_old_input_and_error_message(): void
    {
        $student = User::create([
            'name' => 'Rina Kartika',
            'identifier' => '2107411088',
            'email' => 'rina@stu.pnj.ac.id',
            'password' => bcrypt('password123'),
            'role' => 'mahasiswa',
            'prodi' => 'Teknik Informatika (D4)',
        ]);

        // Panjang karakter > 10 (35 karakter), tetapi hanya 4 kata -> harus DITOLAK
        $shortContent = 'Implementasi pengujian modul login.';

        $storeResponse = $this->actingAs($student)
            ->from(route('logbook.mahasiswa'))
            ->followingRedirects()
            ->post(route('logbooks.store'), [
                'form_mode' => 'create',
                'subject' => 'Pengujian Modul Login',
                'tanggal' => now()->format('Y-m-d'),
                'content' => $shortContent,
            ]);

        $storeResponse->assertOk()
            ->assertSee('Uraian aktivitas minimal 10 kata (saat ini baru 4 kata).')
            ->assertSee('Pengujian Modul Login')
            ->assertSee($shortContent)
            ->assertSee('add-content-word-counter');

        $this->assertDatabaseMissing('form_f3_logbook', [
            'user_id' => $student->id,
            'subject' => 'Pengujian Modul Login',
        ]);

        // Validasi kata juga berlaku pada update()
        $logbook = Logbook::create([
            'user_id' => $student->id,
            'subject' => 'Logbook Valid Awal',
            'tanggal' => now(),
            'content' => 'Hari ini saya menyelesaikan integrasi modul autentikasi pengguna pada aplikasi backend perusahaan mitra.',
            'status' => 'pending',
        ]);

        $this->actingAs($student)
            ->from(route('logbook.mahasiswa'))
            ->put(route('logbooks.update', $logbook), [
                'form_mode' => 'edit',
                'edit_logbook_id' => $logbook->id,
                'subject' => 'Edit Terlalu Singkat',
                'tanggal' => now()->format('Y-m-d'),
                'content' => 'Terlalu pendek hanya lima kata.',
            ])
            ->assertRedirect(route('logbook.mahasiswa'))
            ->assertSessionHasErrors('content');
    }
}
