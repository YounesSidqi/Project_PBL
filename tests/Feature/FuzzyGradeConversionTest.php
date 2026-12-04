<?php

namespace Tests\Feature;

use App\Models\BimbinganF4;
use App\Models\EvaluasiF5;
use App\Models\EvaluasiF6;
use App\Models\Industri;
use App\Models\PengajuanMagang;
use App\Models\User;
use App\Services\FuzzyScoringService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FuzzyGradeConversionTest extends TestCase
{
    use RefreshDatabase;

    public function test_grade_boundaries_match_specification(): void
    {
        $cases = [
            [100.0, 'A'],
            [81.0, 'A'],
            [80.9, 'A-'],
            [76.0, 'A-'],
            [75.9, 'B+'],
            [72.0, 'B+'],
            [71.9, 'B'],
            [68.0, 'B'],
            [67.9, 'B-'],
            [64.0, 'B-'],
            [63.9, 'C+'],
            [60.0, 'C+'],
            [59.9, 'C'],
            [56.0, 'C'],
            [55.9, 'D'],
            [41.0, 'D'],
            [40.9, 'E'],
            [1.0, 'E'],
            [0.0, 'E'],
        ];

        foreach ($cases as [$score, $expectedGrade]) {
            $this->assertSame(
                $expectedGrade,
                FuzzyScoringService::resolveGrade($score),
                "Skor {$score} seharusnya mendapat grade {$expectedGrade}."
            );
        }
    }

    public function test_fuzzy_calculation_saves_grade_and_displays_across_student_dosen_and_f7_views(): void
    {
        $dosen = User::factory()->create([
            'role' => 'dosen',
            'jurusan' => 'TI',
            'identifier' => '198503152010121002',
        ]);

        $mahasiswa = User::factory()->create([
            'role' => 'mahasiswa',
            'jurusan' => 'TI',
            'dosen_id' => $dosen->id,
            'identifier' => '2107411002',
        ]);

        $industri = Industri::create([
            'nama_perusahaan' => 'PT Mitra Digital Indonesia',
            'status_verifikasi' => 'acc',
        ]);

        $pengajuan = PengajuanMagang::create([
            'mahasiswa_id' => $mahasiswa->id,
            'industri_id' => $industri->id,
            'dosen_id' => $dosen->id,
            'status_surat_pengantar' => 'diterbitkan',
            'status_penempatan' => 'acc',
            'status_dosen' => 'acc_kps',
        ]);

        for ($i = 1; $i <= 8; $i++) {
            BimbinganF4::create([
                'pengajuan_magang_id' => $pengajuan->id,
                'mahasiswa_id' => $mahasiswa->id,
                'dosen_id' => $dosen->id,
                'sesi_ke' => $i,
                'tanggal_bimbingan' => now()->subDays(10 - $i)->format('Y-m-d'),
                'jam_bimbingan' => '09:00 - 10:00',
                'materi_bimbingan' => "Bimbingan Sesi {$i}",
                'status' => BimbinganF4::STATUS_SELESAI,
            ]);
        }

        // Skor sedang-tinggi -> hasil fuzzy sekitar 77.x (Grade A-)
        EvaluasiF5::create([
            'pengajuan_magang_id' => $pengajuan->id,
            'skor_komunikasi' => 7.5,
            'skor_berpikir_kritis' => 7.5,
            'skor_kerjasama' => 8.0,
            'skor_inisiatif' => 7.5,
            'skor_literasi' => 7.5,
            'skor_deskripsi_produk' => 7.5,
            'skor_spesifikasi' => 7.5,
            'skor_desain' => 8.0,
            'skor_implementasi' => 8.0,
            'skor_pengujian' => 7.5,
            'rata_rata_f5' => 76.5,
        ]);

        EvaluasiF6::create([
            'pengajuan_magang_id' => $pengajuan->id,
            'skor_kesesuaian_judul' => 7.5,
            'skor_tata_bahasa' => 7.5,
            'skor_format_laporan' => 8.0,
            'skor_pengetahuan' => 8.0,
            'skor_tanya_jawab' => 7.5,
            'skor_etika' => 8.0,
            'skor_justifikasi' => 7.5,
            'skor_rutinitas_bimbingan' => 11.5,
            'skor_progres' => 11.5,
            'rata_rata_f6' => 77.0,
        ]);

        $response = $this->actingAs($dosen)->post(route('dosen.kalkulasi-fuzzy', $pengajuan));
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $pengajuan->refresh();
        $this->assertNotNull($pengajuan->grade_akhir);
        $this->assertSame(
            FuzzyScoringService::resolveGrade($pengajuan->fuzzy_score_num),
            $pengajuan->grade_akhir
        );
        $this->assertSame('A-', $pengajuan->grade_akhir);
        $this->assertSame('A-', $pengajuan->grade);

        // 1. Dashboard Mahasiswa menampilkan Grade
        $studentDashboard = $this->actingAs($mahasiswa)->get(route('dashboard.mahasiswa'));
        $studentDashboard->assertOk();
        $studentDashboard->assertSee('Grade A-');

        // 2. Halaman Form F6 Dosen menampilkan Grade & skala grade
        $dosenF6View = $this->actingAs($dosen)->get(route('form.f6.dosen', ['pengajuan_id' => $pengajuan->id]));
        $dosenF6View->assertOk();
        $dosenF6View->assertSee('Skala Grade:');
        $dosenF6View->assertSee('A-');

        // 3. Dokumen F7 PDF menampilkan Grade / Nilai Huruf
        $f7PdfView = $this->actingAs($mahasiswa)->get(route('dokumen.f7', $pengajuan));
        $f7PdfView->assertOk();
        $f7PdfView->assertSee('Grade / Nilai Huruf');
        $f7PdfView->assertSee('GRADE A-');
    }
}
