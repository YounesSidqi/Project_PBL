<?php

namespace Tests\Feature;

use App\Models\ArsipNilaiMagang;
use App\Models\BimbinganF4;
use App\Models\EvaluasiF5;
use App\Models\EvaluasiF6;
use App\Models\Industri;
use App\Models\PengajuanMagang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RekapNilaiArsipTest extends TestCase
{
    use RefreshDatabase;

    public function test_fuzzy_calculation_archives_historical_scores_and_rekap_pages_work_per_kelas_and_per_mahasiswa(): void
    {
        $adminTi = User::factory()->create([
            'role' => 'admin',
            'jurusan' => 'TI',
            'identifier' => 'ADM-TI-01',
        ]);

        $adminTmj = User::factory()->create([
            'role' => 'admin',
            'jurusan' => 'TMJ',
            'identifier' => 'ADM-TMJ-01',
        ]);

        $kps = User::factory()->create([
            'role' => 'kps',
            'jurusan' => 'TI',
            'identifier' => 'KPS-01',
        ]);

        $dosenTi = User::factory()->create([
            'name' => 'Dr. Bambang Sutrisno, M.T.',
            'role' => 'dosen',
            'jurusan' => 'TI',
            'identifier' => '198503152010121002',
        ]);

        $mahasiswaTi = User::factory()->create([
            'name' => 'Ahmad Fauzi',
            'role' => 'mahasiswa',
            'jurusan' => 'TI',
            'kelas' => 'TI-6A',
            'angkatan' => '2023',
            'prodi' => 'Teknik Informatika (D4)',
            'dosen_id' => $dosenTi->id,
            'identifier' => '2107411002',
        ]);

        $industri = Industri::create([
            'nama_perusahaan' => 'PT Telekomunikasi Seluler',
            'status_verifikasi' => 'acc',
        ]);

        $pengajuan = PengajuanMagang::create([
            'mahasiswa_id' => $mahasiswaTi->id,
            'industri_id' => $industri->id,
            'dosen_id' => $dosenTi->id,
            'periode_magang' => '2025/2026 Genap',
            'posisi_magang' => 'Cloud Engineer Intern',
            'status_surat_pengantar' => 'diterbitkan',
            'status_penempatan' => 'acc',
            'status_dosen' => 'acc_kps',
        ]);

        for ($i = 1; $i <= 8; $i++) {
            BimbinganF4::create([
                'pengajuan_magang_id' => $pengajuan->id,
                'mahasiswa_id' => $mahasiswaTi->id,
                'dosen_id' => $dosenTi->id,
                'sesi_ke' => $i,
                'tanggal_bimbingan' => now()->subDays(9 - $i)->format('Y-m-d'),
                'materi_bimbingan' => "Sesi {$i}",
                'catatan_pertemuan' => "Catatan sesi {$i}",
                'status' => BimbinganF4::STATUS_SELESAI,
            ]);
        }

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
            'saran_industri' => 'Sangat kompeten.',
        ]);

        EvaluasiF6::create([
            'pengajuan_magang_id' => $pengajuan->id,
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
            'catatan_dosen' => 'Sangat baik.',
        ]);

        // Eksekusi kalkulasi Fuzzy -> otomatis membuat arsip historis di arsip_nilai_magangs
        $this->actingAs($dosenTi)->post(route('dosen.kalkulasi-fuzzy', $pengajuan))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('arsip_nilai_magangs', [
            'pengajuan_magang_id' => $pengajuan->id,
            'nim' => '2107411002',
            'nama_mahasiswa' => 'Ahmad Fauzi',
            'jurusan' => 'TI',
            'kelas' => 'TI-6A',
            'angkatan' => '2023',
            'periode_magang' => '2025/2026 Genap',
            'grade_akhir' => 'A',
            'jumlah_bimbingan_selesai' => 8,
        ]);

        // Tambahkan 1 arsip historis jurusan TMJ untuk memastikan isolasi jurusan Admin
        ArsipNilaiMagang::create([
            'nim' => '2107411005',
            'nama_mahasiswa' => 'Budi Santoso',
            'jurusan' => 'TMJ',
            'prodi' => 'Teknik Multimedia dan Jaringan (D4)',
            'kelas' => 'TMJ-6A',
            'angkatan' => '2023',
            'periode_magang' => '2024/2025 Genap',
            'nama_perusahaan' => 'PT Jaringan Nusantara',
            'nama_dosen' => 'Drs. Bambang Wahyudi, M.T.',
            'skor_f5_softskill' => 40,
            'skor_f5_hardskill' => 40,
            'total_f5' => 80,
            'skor_f6_pelaporan' => 24,
            'skor_f6_presentasi' => 32,
            'skor_f6_bimbingan' => 24,
            'total_f6' => 80,
            'nilai_akhir_fuzzy' => '80.0/100',
            'fuzzy_score_num' => 80.0,
            'fuzzy_percentage' => 80.0,
            'grade_akhir' => 'A-',
            'jumlah_bimbingan_selesai' => 8,
            'diarsipkan_pada' => now(),
        ]);

        // 1. Admin TI hanya melihat arsip TI (Per Kelas & Per Mahasiswa)
        $adminTiKelasView = $this->actingAs($adminTi)->get(route('rekap.nilai.index', ['view' => 'kelas']));
        $adminTiKelasView->assertOk();
        $adminTiKelasView->assertSee('TI-6A');
        $adminTiKelasView->assertSee('2025/2026 Genap');
        $adminTiKelasView->assertDontSee('TMJ-6A');

        $adminTiMhsView = $this->actingAs($adminTi)->get(route('rekap.nilai.index', [
            'view' => 'mahasiswa',
            'periode' => '2025/2026 Genap',
            'kelas' => 'TI-6A',
        ]));
        $adminTiMhsView->assertOk();
        $adminTiMhsView->assertSee('Ahmad Fauzi');
        $adminTiMhsView->assertDontSee('Budi Santoso');

        // 2. Admin TMJ hanya melihat arsip TMJ
        $adminTmjView = $this->actingAs($adminTmj)->get(route('rekap.nilai.index', ['view' => 'mahasiswa']));
        $adminTmjView->assertOk();
        $adminTmjView->assertSee('Budi Santoso');
        $adminTmjView->assertDontSee('Ahmad Fauzi');

        // 3. KPS melihat lintas jurusan & bisa filter
        $kpsView = $this->actingAs($kps)->get(route('rekap.nilai.index', ['view' => 'kelas']));
        $kpsView->assertOk();
        $kpsView->assertSee('TI-6A');
        $kpsView->assertSee('TMJ-6A');

        // 4. Ekspor CSV & Cetak PDF berjalan lancar
        $csvResponse = $this->actingAs($kps)->get(route('rekap.nilai.export_csv', ['periode' => '2025/2026 Genap']));
        $csvResponse->assertOk();
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringContainsString('Ahmad Fauzi', $csvContent);
        $this->assertStringContainsString('TI-6A', $csvContent);
        $this->assertStringNotContainsString('Budi Santoso', $csvContent);

        $printView = $this->actingAs($kps)->get(route('rekap.nilai.cetak'));
        $printView->assertOk();
        $printView->assertSee('REKAPITULASI &amp; ARSIP NILAI PRAKTIK KERJA LAPANGAN (PKL)', false);
        $printView->assertSee('Ahmad Fauzi');

        // 5. Mahasiswa tidak boleh mengakses halaman Rekap & Arsip Nilai
        $this->actingAs($mahasiswaTi)->get(route('rekap.nilai.index'))->assertForbidden();

        // 6. Sidebar menampilkan label navigasi yang lebih deskriptif
        $mhsDashboard = $this->actingAs($mahasiswaTi)->get(route('dashboard.mahasiswa'));
        $mhsDashboard->assertOk();
        $mhsDashboard->assertSee('Logbook Harian PKL (Form F3)');
        $mhsDashboard->assertSee('Bimbingan Dosen (Form F4)');
    }
}
