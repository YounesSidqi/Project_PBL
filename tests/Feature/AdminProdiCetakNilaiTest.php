<?php

namespace Tests\Feature;

use App\Models\EvaluasiF5;
use App\Models\EvaluasiF6;
use App\Models\Industri;
use App\Models\PengajuanMagang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProdiCetakNilaiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_per_prodi_can_print_and_export_pdf_only_their_own_prodi_students_with_scores_and_grades(): void
    {
        $adminTi = User::factory()->create([
            'name' => 'Admin Prodi TI',
            'role' => 'admin',
            'jurusan' => 'TI',
            'prodi' => 'Teknik Informatika (D4)',
            'identifier' => '198001012005011001',
        ]);

        $adminTmj = User::factory()->create([
            'name' => 'Admin Prodi TMJ',
            'role' => 'admin',
            'jurusan' => 'TMJ',
            'prodi' => 'Teknik Multimedia dan Jaringan (D4)',
            'identifier' => '198001012005011002',
        ]);

        $dosenTi = User::factory()->create([
            'name' => 'Dr. Bambang Sutrisno',
            'role' => 'dosen',
            'jurusan' => 'TI',
            'identifier' => '198503152010121002',
        ]);

        $dosenTmj = User::factory()->create([
            'name' => 'Ir. Hendra Wijaya',
            'role' => 'dosen',
            'jurusan' => 'TMJ',
            'identifier' => '198503152010121003',
        ]);

        $mhsTiGraded = User::factory()->create([
            'name' => 'Ahmad Fauzi TI',
            'role' => 'mahasiswa',
            'jurusan' => 'TI',
            'prodi' => 'Teknik Informatika (D4)',
            'kelas' => 'TI-6A',
            'angkatan' => '2023',
            'dosen_id' => $dosenTi->id,
            'identifier' => '2107411001',
        ]);

        $mhsTiUngraded = User::factory()->create([
            'name' => 'Siti Rahma TI',
            'role' => 'mahasiswa',
            'jurusan' => 'TI',
            'prodi' => 'Teknik Informatika (D4)',
            'kelas' => 'TI-6B',
            'angkatan' => '2023',
            'dosen_id' => $dosenTi->id,
            'identifier' => '2107411002',
        ]);

        $mhsTmjGraded = User::factory()->create([
            'name' => 'Budi Santoso TMJ',
            'role' => 'mahasiswa',
            'jurusan' => 'TMJ',
            'prodi' => 'Teknik Multimedia dan Jaringan (D4)',
            'kelas' => 'TMJ-6A',
            'angkatan' => '2023',
            'dosen_id' => $dosenTmj->id,
            'identifier' => '2107421001',
        ]);

        $industri = Industri::create([
            'nama_perusahaan' => 'PT Telekomunikasi Seluler',
            'status_verifikasi' => 'acc',
        ]);

        $pengajuanTi = PengajuanMagang::create([
            'mahasiswa_id' => $mhsTiGraded->id,
            'industri_id' => $industri->id,
            'dosen_id' => $dosenTi->id,
            'periode_magang' => '2025/2026 Genap',
            'posisi_magang' => 'Backend Engineer Intern',
            'status_surat_pengantar' => 'diterbitkan',
            'status_penempatan' => 'acc',
            'status_dosen' => 'acc_kps',
            'nilai_akhir_fuzzy' => '87.4 (A - Sangat Memuaskan)',
            'fuzzy_score_num' => 87.4,
            'fuzzy_percentage' => 87.4,
            'grade_akhir' => 'A',
        ]);

        EvaluasiF5::create([
            'pengajuan_magang_id' => $pengajuanTi->id,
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
            'saran_industri' => 'Sangat baik.',
        ]);

        EvaluasiF6::create([
            'pengajuan_magang_id' => $pengajuanTi->id,
            'skor_kesesuaian_judul' => 8.5,
            'skor_tata_bahasa' => 8.5,
            'skor_format_laporan' => 8.5,
            'skor_pengetahuan' => 9.0,
            'skor_tanya_jawab' => 8.5,
            'skor_etika' => 9.0,
            'skor_justifikasi' => 8.5,
            'skor_rutinitas_bimbingan' => 14.0,
            'skor_progres' => 13.5,
            'rata_rata_f6' => 88.0,
            'catatan_dosen' => 'Laporan rapi.',
        ]);

        $pengajuanTmj = PengajuanMagang::create([
            'mahasiswa_id' => $mhsTmjGraded->id,
            'industri_id' => $industri->id,
            'dosen_id' => $dosenTmj->id,
            'periode_magang' => '2025/2026 Genap',
            'posisi_magang' => 'Network Engineer Intern',
            'status_surat_pengantar' => 'diterbitkan',
            'status_penempatan' => 'acc',
            'status_dosen' => 'acc_kps',
            'nilai_akhir_fuzzy' => '73.5 (B+ - Baik Sekali)',
            'fuzzy_score_num' => 73.5,
            'fuzzy_percentage' => 73.5,
            'grade_akhir' => 'B+',
        ]);

        EvaluasiF5::create([
            'pengajuan_magang_id' => $pengajuanTmj->id,
            'skor_komunikasi' => 7.0,
            'skor_berpikir_kritis' => 7.0,
            'skor_kerjasama' => 7.5,
            'skor_inisiatif' => 7.0,
            'skor_literasi' => 7.5,
            'skor_deskripsi_produk' => 7.0,
            'skor_spesifikasi' => 7.0,
            'skor_desain' => 7.5,
            'skor_implementasi' => 7.5,
            'skor_pengujian' => 7.0,
            'rata_rata_f5' => 72.0,
            'saran_industri' => 'Baik.',
        ]);

        EvaluasiF6::create([
            'pengajuan_magang_id' => $pengajuanTmj->id,
            'skor_kesesuaian_judul' => 7.5,
            'skor_tata_bahasa' => 7.5,
            'skor_format_laporan' => 7.5,
            'skor_pengetahuan' => 7.5,
            'skor_tanya_jawab' => 7.5,
            'skor_etika' => 7.5,
            'skor_justifikasi' => 7.5,
            'skor_rutinitas_bimbingan' => 11.0,
            'skor_progres' => 11.0,
            'rata_rata_f6' => 74.5,
            'catatan_dosen' => 'Cukup baik.',
        ]);

        // Admin TI mencoba mengakses dengan parameter ?prodi=TMJ tetap terkunci ke TI
        $this->actingAs($adminTi)
            ->get(route('admin.mahasiswa.cetak-nilai', ['prodi' => 'TMJ']))
            ->assertOk()
            ->assertSee('TEKNIK INFORMATIKA (D4)')
            ->assertSee('Ahmad Fauzi TI')
            ->assertSee('86.5')
            ->assertSee('88.0')
            ->assertSee('87.4')
            ->assertSee('Siti Rahma TI')
            ->assertSee('Belum Dinilai')
            ->assertDontSee('Budi Santoso TMJ');

        // Admin TMJ hanya melihat mahasiswa TMJ
        $this->actingAs($adminTmj)
            ->get(route('admin.mahasiswa.cetak-nilai', ['prodi' => 'TI']))
            ->assertOk()
            ->assertSee('TEKNIK MULTIMEDIA DAN JARINGAN (D4)')
            ->assertSee('Budi Santoso TMJ')
            ->assertSee('73.5')
            ->assertSee('B+')
            ->assertDontSee('Ahmad Fauzi TI')
            ->assertDontSee('Siti Rahma TI');
    }

    public function test_admin_prodi_pdf_report_supports_filters_and_dashboard_shows_grades_and_export_button(): void
    {
        $adminTi = User::factory()->create([
            'name' => 'Admin Prodi TI',
            'role' => 'admin',
            'jurusan' => 'TI',
            'identifier' => 'ADM-TI-02',
        ]);

        $mhsGraded = User::factory()->create([
            'name' => 'Mahasiswa Dinilai',
            'role' => 'mahasiswa',
            'jurusan' => 'TI',
            'kelas' => 'TI-6A',
            'angkatan' => '2023',
            'identifier' => '2107411011',
        ]);

        $mhsUngraded = User::factory()->create([
            'name' => 'Mahasiswa Belum Dinilai',
            'role' => 'mahasiswa',
            'jurusan' => 'TI',
            'kelas' => 'TI-6B',
            'angkatan' => '2024',
            'identifier' => '2107411012',
        ]);

        PengajuanMagang::create([
            'mahasiswa_id' => $mhsGraded->id,
            'periode_magang' => '2025/2026 Genap',
            'status_surat_pengantar' => 'diterbitkan',
            'fuzzy_score_num' => 78.2,
            'fuzzy_percentage' => 78.2,
            'grade_akhir' => 'A-',
        ]);

        // Filter sudah dinilai + autoprint
        $this->actingAs($adminTi)
            ->get(route('admin.mahasiswa.cetak-nilai', [
                'status_nilai' => 'sudah_dinilai',
                'kelas' => 'TI-6A',
                'periode' => '2025/2026 Genap',
                'autoprint' => 1,
            ]))
            ->assertOk()
            ->assertSee('Mahasiswa Dinilai')
            ->assertSee('78.2')
            ->assertSee('A-')
            ->assertSee('window.print()', false)
            ->assertDontSee('Mahasiswa Belum Dinilai');

        // Filter belum dinilai
        $this->actingAs($adminTi)
            ->get(route('admin.mahasiswa.cetak-nilai', ['status_nilai' => 'belum_dinilai']))
            ->assertOk()
            ->assertSee('Mahasiswa Belum Dinilai')
            ->assertDontSee('Mahasiswa Dinilai');

        // Dashboard Admin tab mahasiswa menampilkan kolom nilai & grade serta tombol buka PKLEXPORT
        $this->actingAs($adminTi)
            ->get(route('dashboard.admin', ['tab' => 'mahasiswa']))
            ->assertOk()
            ->assertSee('Export Daftar Nilai (PKLEXPORT)')
            ->assertSee(route('admin.pklexport.launch'), false)
            ->assertSee('78.2')
            ->assertSee('A-')
            ->assertSee('Belum Dinilai');
    }

    public function test_admin_can_launch_and_download_pklexport_while_other_roles_are_forbidden(): void
    {
        $adminTi = User::factory()->create([
            'name' => 'Admin Prodi TI',
            'role' => 'admin',
            'jurusan' => 'TI',
            'email' => 'admin.ti.export@pnj.ac.id',
            'identifier' => 'ADM-TI-99',
        ]);

        $mahasiswa = User::factory()->create([
            'role' => 'mahasiswa',
            'jurusan' => 'TI',
            'identifier' => '2107411098',
        ]);

        $this->actingAs($adminTi)
            ->from(route('dashboard.admin'))
            ->post(route('admin.pklexport.launch'))
            ->assertRedirect(route('dashboard.admin'))
            ->assertSessionHas('success');

        $this->actingAs($adminTi)
            ->get(route('admin.pklexport.download-dmg'))
            ->assertOk()
            ->assertDownload('PKLEXPORT.dmg');

        $this->actingAs($mahasiswa)
            ->post(route('admin.pklexport.launch'))
            ->assertForbidden();

        $this->actingAs($mahasiswa)
            ->get(route('admin.pklexport.download-dmg'))
            ->assertForbidden();
    }

    public function test_kps_can_switch_prodi_and_non_admin_roles_are_forbidden(): void
    {
        $kps = User::factory()->create([
            'role' => 'kps',
            'jurusan' => 'TI',
            'identifier' => 'KPS-01',
        ]);

        $mhsRks = User::factory()->create([
            'name' => 'Mahasiswa RKS',
            'role' => 'mahasiswa',
            'jurusan' => 'RKS',
            'prodi' => 'Rekayasa Keamanan Siber (D4)',
            'kelas' => 'RKS-6A',
            'identifier' => '2107441001',
        ]);

        $dosen = User::factory()->create([
            'role' => 'dosen',
            'jurusan' => 'TI',
            'identifier' => 'DSN-01',
        ]);

        $industri = User::factory()->create([
            'role' => 'industri',
            'identifier' => 'IND-01',
        ]);

        // KPS dapat memilih prodi RKS
        $this->actingAs($kps)
            ->get(route('admin.mahasiswa.cetak-nilai', ['prodi' => 'RKS']))
            ->assertOk()
            ->assertSee('REKAYASA KEAMANAN SIBER (D4)')
            ->assertSee('Mahasiswa RKS');

        // Role selain admin & kps ditolak (403)
        $this->actingAs($mhsRks)
            ->get(route('admin.mahasiswa.cetak-nilai'))
            ->assertForbidden();

        $this->actingAs($dosen)
            ->get(route('admin.mahasiswa.cetak-nilai'))
            ->assertForbidden();

        $this->actingAs($industri)
            ->get(route('admin.mahasiswa.cetak-nilai'))
            ->assertForbidden();
    }
}
