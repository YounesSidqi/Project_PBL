<?php

namespace Tests\Feature;

use App\Models\EvaluasiF5;
use App\Models\Industri;
use App\Models\PengajuanMagang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeatureUpdatesVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_prodi_labels_replace_admin_jurusan_across_admin_views(): void
    {
        $adminTi = User::factory()->create([
            'name' => 'Admin Prodi TI',
            'role' => 'admin',
            'jurusan' => 'TI',
            'prodi' => 'Teknik Informatika (D4)',
            'identifier' => 'ADM-TI-20',
        ]);

        $adminDash = $this->actingAs($adminTi)
            ->get(route('dashboard.admin'))
            ->assertOk()
            ->assertSee('Dashboard Admin Prodi')
            ->assertSee('Admin Prodi TI')
            ->assertDontSee('Admin Jurusan');

        $this->assertDoesNotMatchRegularExpression('/\bJurusan\s+(TI|TMJ|TMD|RKS)\b/', (string) $adminDash->getContent());

        $rekapDash = $this->actingAs($adminTi)
            ->get(route('rekap.nilai.index'))
            ->assertOk()
            ->assertDontSee('Admin Jurusan');

        $this->assertDoesNotMatchRegularExpression('/\bJurusan\s+(TI|TMJ|TMD|RKS)\b/', (string) $rekapDash->getContent());
    }

    public function test_surat_pengantar_hides_student_profile_fields_and_enforces_minimum_six_months(): void
    {
        $mahasiswa = User::factory()->create([
            'name' => 'Siti Aisyah',
            'role' => 'mahasiswa',
            'jurusan' => 'TI',
            'prodi' => 'Teknik Informatika (D4)',
            'kelas' => 'TI-6A',
            'angkatan' => '2023',
            'phone' => '081234567890',
            'identifier' => '2107411020',
        ]);

        // Form Surat Pengantar tidak lagi menampilkan input profil mahasiswa
        $this->actingAs($mahasiswa)
            ->get(route('dashboard.mahasiswa'))
            ->assertOk()
            ->assertSee('form-surat-pengantar')
            ->assertDontSee('name="kelas"', false)
            ->assertDontSee('name="angkatan"', false)
            ->assertDontSee('name="phone"', false);

        // Durasi kurang dari 6 bulan (< 6 bulan) harus ditolak
        $this->actingAs($mahasiswa)
            ->post(route('mahasiswa.request-surat'), [
                'tahap' => 'surat_pengantar',
                'periode_magang' => '2025/2026 Genap',
                'nama_perusahaan' => 'PT Contoh Pendek',
                'alamat_perusahaan' => 'Jl. Sudirman No. 1',
                'posisi_magang' => 'Web Developer Intern',
                'tanggal_mulai' => '2026-03-01',
                'tanggal_selesai' => '2026-06-01',
            ])
            ->assertSessionHasErrors('tanggal_selesai');

        $this->assertDatabaseCount('pengajuan_magangs', 0);

        // Durasi >= 6 bulan tanpa mengirim field profil mahasiswa harus berhasil
        $this->actingAs($mahasiswa)
            ->post(route('mahasiswa.request-surat'), [
                'tahap' => 'surat_pengantar',
                'periode_magang' => '2025/2026 Genap',
                'nama_perusahaan' => 'PT Contoh Enam Bulan',
                'alamat_perusahaan' => 'Jl. Sudirman No. 10',
                'posisi_magang' => 'Web Developer Intern',
                'tanggal_mulai' => '2026-03-01',
                'tanggal_selesai' => '2026-09-01',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pengajuan_magangs', [
            'mahasiswa_id' => $mahasiswa->id,
            'nama_perusahaan_surat' => 'PT Contoh Enam Bulan',
            'status_surat_pengantar' => 'pending',
        ]);
    }

    public function test_form_f3_enforces_maximum_200_words_and_shows_live_counter(): void
    {
        $mahasiswa = User::factory()->create([
            'role' => 'mahasiswa',
            'jurusan' => 'TI',
            'identifier' => '2107411021',
        ]);

        // Halaman F3 menampilkan indikator penghitung maksimal 200 kata
        $this->actingAs($mahasiswa)
            ->get(route('logbook.mahasiswa'))
            ->assertOk()
            ->assertSee('0 / 200 kata');

        // Lebih dari 200 kata (205 kata) harus ditolak backend
        $overLimitText = implode(' ', array_fill(0, 205, 'aktivitas'));
        $this->actingAs($mahasiswa)
            ->post(route('logbooks.store'), [
                'subject' => 'Logbook Terlalu Panjang',
                'tanggal' => now()->format('Y-m-d'),
                'content' => $overLimitText,
            ])
            ->assertSessionHasErrors('content');

        $this->assertDatabaseCount('form_f3_logbook', 0);

        // Tepat 200 kata harus diterima
        $exactLimitText = implode(' ', array_fill(0, 200, 'aktivitas'));
        $this->actingAs($mahasiswa)
            ->post(route('logbooks.store'), [
                'subject' => 'Logbook Tepat 200 Kata',
                'tanggal' => now()->format('Y-m-d'),
                'content' => $exactLimitText,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('form_f3_logbook', [
            'user_id' => $mahasiswa->id,
            'subject' => 'Logbook Tepat 200 Kata',
        ]);
    }

    public function test_dosen_dashboard_shows_student_table_and_f6_is_locked_until_industri_submits_f5(): void
    {
        $dosen = User::factory()->create([
            'name' => 'Dr. Bambang Sutrisno',
            'role' => 'dosen',
            'jurusan' => 'TI',
            'identifier' => '198503152010121022',
        ]);

        $mahasiswa = User::factory()->create([
            'name' => 'Rizky Pratama',
            'role' => 'mahasiswa',
            'jurusan' => 'TI',
            'kelas' => 'TI-6A',
            'dosen_id' => $dosen->id,
            'identifier' => '2107411022',
        ]);

        $industri = Industri::create([
            'nama_perusahaan' => 'PT Digital Mandiri',
            'status_verifikasi' => 'acc',
        ]);

        $pengajuan = PengajuanMagang::create([
            'mahasiswa_id' => $mahasiswa->id,
            'industri_id' => $industri->id,
            'dosen_id' => $dosen->id,
            'periode_magang' => '2025/2026 Genap',
            'status_surat_pengantar' => 'diterbitkan',
            'status_penempatan' => 'acc',
            'status_dosen' => 'acc_kps',
        ]);

        // Dashboard Dosen menampilkan tabel mahasiswa bimbingan lengkap dengan status nilai
        $this->actingAs($dosen)
            ->get(route('dashboard.dosen'))
            ->assertOk()
            ->assertSee('<table', false)
            ->assertSee('Rizky Pratama')
            ->assertSee('PT Digital Mandiri')
            ->assertSee('Menunggu F5 Industri');

        // Sebelum F5 diisi industri, halaman F6 terkunci & submit F6 ditolak backend
        $this->actingAs($dosen)
            ->get(route('form.f6.dosen', ['pengajuan_id' => $pengajuan->id]))
            ->assertOk()
            ->assertSee('Penilaian terkunci — menunggu pihak industri mengisi penilaian terlebih dahulu.')
            ->assertSee('Terkunci (Menunggu Nilai Industri)');

        $f6Payload = [
            'skor_kesesuaian_judul' => 9,
            'skor_tata_bahasa' => 8.5,
            'skor_format_laporan' => 8.5,
            'skor_pengetahuan' => 9,
            'skor_tanya_jawab' => 8.5,
            'skor_etika' => 9,
            'skor_justifikasi' => 8.5,
            'skor_rutinitas_bimbingan' => 14,
            'skor_progres' => 13.5,
            'catatan_dosen' => 'Sangat baik.',
        ];

        $this->actingAs($dosen)
            ->post(route('dosen.evaluasi_f6.store', $pengajuan), $f6Payload)
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseCount('form_f6_evaluasi', 0);

        // Setelah pihak industri mengisi & menyimpan F5, akses F6 dosen terbuka otomatis
        EvaluasiF5::create([
            'pengajuan_magang_id' => $pengajuan->id,
            'skor_komunikasi' => 8.5,
            'skor_berpikir_kritis' => 8.5,
            'skor_kerjasama' => 9.0,
            'skor_inisiatif' => 8.5,
            'skor_literasi' => 8.5,
            'skor_deskripsi_produk' => 8.5,
            'skor_spesifikasi' => 8.5,
            'skor_desain' => 9.0,
            'skor_implementasi' => 9.0,
            'skor_pengujian' => 8.5,
            'rata_rata_f5' => 86.5,
            'saran_industri' => 'Performa sangat baik.',
        ]);

        $this->actingAs($dosen)
            ->get(route('form.f6.dosen', ['pengajuan_id' => $pengajuan->id]))
            ->assertOk()
            ->assertDontSee('Penilaian terkunci — menunggu pihak industri mengisi penilaian terlebih dahulu.')
            ->assertSee('Simpan Nilai F6');

        $this->actingAs($dosen)
            ->post(route('dosen.evaluasi_f6.store', $pengajuan), $f6Payload)
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('form_f6_evaluasi', [
            'pengajuan_magang_id' => $pengajuan->id,
            'rata_rata_f6' => 88.5,
        ]);
    }
}
