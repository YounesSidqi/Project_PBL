<?php

namespace App\Http\Controllers;

use App\Models\ArsipNilaiMagang;
use App\Models\BimbinganF4;
use App\Models\EvaluasiF6;
use App\Models\Industri;
use App\Models\PengajuanMagang;
use App\Models\User;
use App\Services\FuzzyScoringService;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class PenilaianController extends Controller
{
    /**
     * Validasi selisih tanggal mulai dan tanggal selesai minimal 6 bulan.
     */
    private function minSixMonthsRule(Request $request): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($request): void {
            $startRaw = $request->input('tanggal_mulai');
            if (empty($startRaw) || empty($value)) {
                return;
            }

            try {
                $startDate = Carbon::parse((string) $startRaw)->startOfDay();
                $endDate = Carbon::parse((string) $value)->startOfDay();
            } catch (\Throwable) {
                return;
            }

            $minEndDate = $startDate->copy()->addMonthsNoOverflow(6);
            if ($endDate->lt($minEndDate)) {
                $fail('Durasi periode magang minimal 6 bulan (tanggal selesai minimal '.$minEndDate->translatedFormat('d M Y').').');
            }
        };
    }

    /**
     * Mahasiswa mengajukan Permintaan Surat Pengantar PKL (Tahap 1) atau Data Perusahaan PKL (Tahap 2).
     */
    public function requestSuratPengantar(Request $request)
    {
        /** @var User $student */
        $student = Auth::user();

        $existingPengajuan = PengajuanMagang::where('mahasiswa_id', $student->id)
            ->with('industri')
            ->latest()
            ->first();

        // TAHAP 1: Pengajuan Surat Pengantar PKL (Periode Magang, Tujuan Perusahaan & Rencana Periode PKL min. 6 bulan)
        if ($request->input('tahap') === 'surat_pengantar') {
            $request->validate([
                'name' => 'nullable|string|max:255',
                'identifier' => 'nullable|string|max:50|unique:users,identifier,'.$student->id,
                'prodi' => 'nullable|string|max:100',
                'kelas' => 'nullable|string|max:30',
                'angkatan' => 'nullable|string|max:10',
                'phone' => 'nullable|string|max:25',
                'periode_magang' => 'required|string|max:50',
                'nama_perusahaan' => 'required|string|max:255',
                'alamat_perusahaan' => 'required|string|max:1000',
                'posisi_magang' => 'required|string|max:150',
                'tanggal_mulai' => ['required', 'date'],
                'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai', $this->minSixMonthsRule($request)],
            ], [
                'periode_magang.required' => 'Periode magang wajib dipilih.',
                'nama_perusahaan.required' => 'Nama perusahaan tujuan wajib diisi.',
                'alamat_perusahaan.required' => 'Alamat perusahaan tujuan wajib diisi.',
                'posisi_magang.required' => 'Posisi / bidang PKL wajib diisi.',
                'tanggal_mulai.required' => 'Rencana tanggal mulai wajib diisi.',
                'tanggal_selesai.required' => 'Rencana tanggal selesai wajib diisi.',
                'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            ]);

            if ($existingPengajuan && ! in_array($existingPengajuan->status_surat_pengantar, ['draft', 'ditolak'], true)) {
                return redirect()->back()
                    ->with('error', 'Permohonan Surat Pengantar Anda sedang diproses Admin Prodi atau sudah diterbitkan.');
            }

            $profileUpdates = array_filter([
                'name' => $request->filled('name') ? trim((string) $request->name) : null,
                'identifier' => $request->filled('identifier') ? trim((string) $request->identifier) : null,
                'prodi' => $request->filled('prodi') ? $request->prodi : null,
                'kelas' => $request->filled('kelas') ? strtoupper(trim((string) $request->kelas)) : null,
                'angkatan' => $request->filled('angkatan') ? trim((string) $request->angkatan) : null,
                'phone' => $request->filled('phone') ? trim((string) $request->phone) : null,
            ], static fn (?string $val): bool => $val !== null);

            if ($profileUpdates !== []) {
                $student->update($profileUpdates);
            }

            PengajuanMagang::updateOrCreate(
                ['mahasiswa_id' => $student->id],
                [
                    'nama_perusahaan_surat' => trim((string) $request->nama_perusahaan),
                    'alamat_perusahaan_surat' => trim((string) $request->alamat_perusahaan),
                    'posisi_magang' => trim((string) $request->posisi_magang),
                    'periode_magang' => trim((string) $request->periode_magang),
                    'tanggal_mulai' => $request->tanggal_mulai,
                    'tanggal_selesai' => $request->tanggal_selesai,
                    'status_surat_pengantar' => 'pending',
                    'catatan_penolakan' => null,
                    'dosen_id' => $student->dosen_id ?: $existingPengajuan?->dosen_id,
                ]
            );

            return redirect()->back()
                ->with('success', 'Permohonan Surat Pengantar PKL berhasil dikirim (Status: Pending). Admin Prodi akan memverifikasi dan menerbitkan surat pengantar Anda.');
        }

        // TAHAP 2: Pengajuan Perusahaan / Tempat Pelaksanaan PKL
        // Proteksi Anti-Spam: Mahasiswa tidak dapat mengirim ulang form jika sedang pending verifikasi Admin atau sudah disahkan
        if ($existingPengajuan) {
            $industriStatus = $existingPengajuan->status_verifikasi_efektif;
            $suratStatus = $existingPengajuan->status_surat_pengantar;

            $canResubmit = in_array($suratStatus, ['draft', 'ditolak'], true)
                || $industriStatus === 'reject'
                || ($suratStatus === 'diterbitkan' && $existingPengajuan->industri_id === null);

            if (! $canResubmit) {
                return redirect()->back()
                    ->with('error', 'Proteksi Anti-Spam: Usulan perusahaan Anda sedang dalam antrean verifikasi Admin Prodi (atau telah disahkan). Anda tidak dapat mengirim pengajuan baru kecuali ditolak atau di-reset ke Draft oleh Admin Prodi.');
            }
        }

        $buktiRules = $existingPengajuan?->file_surat_keterangan
            ? 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120'
            : 'required|file|mimes:pdf,jpg,jpeg,png|max:5120';

        $request->validate([
            'industri_id' => 'nullable|exists:industris,id',
            'nama_perusahaan' => 'required_without:industri_id|nullable|string|max:255',
            'bidang_usaha' => 'required_without:industri_id|nullable|string|max:150',
            'alamat' => 'required_without:industri_id|nullable|string|max:500',
            'kota' => 'required_without:industri_id|nullable|string|max:100',
            'kontak_person' => 'required_without:industri_id|nullable|string|max:150',
            'email_pj' => 'required_without:industri_id|nullable|email|max:150',
            'telepon' => 'required_without:industri_id|nullable|string|max:50',
            'periode_magang' => 'required|string|max:50',
            'posisi_magang' => 'required|string|max:150',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'file_surat_keterangan' => $buktiRules,
        ], [
            'nama_perusahaan.required_without' => 'Nama perusahaan wajib diisi jika tidak memilih mitra industri terdaftar.',
            'bidang_usaha.required_without' => 'Bidang usaha perusahaan wajib diisi.',
            'alamat.required_without' => 'Alamat lengkap perusahaan wajib diisi.',
            'kota.required_without' => 'Kota perusahaan wajib diisi.',
            'kontak_person.required_without' => 'Nama PIC / HRD perusahaan wajib diisi.',
            'email_pj.required_without' => 'Email resmi PIC perusahaan wajib diisi.',
            'telepon.required_without' => 'Nomor telepon perusahaan wajib diisi.',
            'periode_magang.required' => 'Periode magang wajib dipilih.',
            'posisi_magang.required' => 'Posisi / divisi magang wajib diisi.',
            'tanggal_mulai.required' => 'Tanggal mulai magang wajib diisi.',
            'tanggal_selesai.required' => 'Tanggal selesai magang wajib diisi.',
            'file_surat_keterangan.required' => 'Bukti Diterima / Surat Keterangan Industri wajib diunggah.',
            'file_surat_keterangan.mimes' => 'Bukti diterima (Surat Keterangan Industri) harus berformat PDF, JPG, JPEG, atau PNG.',
            'file_surat_keterangan.max' => 'Ukuran file Bukti Diterima maksimal 5MB.',
        ]);

        $oldPendingIndustri = ($existingPengajuan && $existingPengajuan->industri && $existingPengajuan->industri->status_verifikasi !== 'acc' && ! $existingPengajuan->industri->user_id)
            ? $existingPengajuan->industri
            : null;

        if ($request->filled('industri_id')) {
            $industri = Industri::findOrFail($request->industri_id);
        } else {
            $namaPerusahaan = trim((string) $request->nama_perusahaan);
            $industri = Industri::where('nama_perusahaan', $namaPerusahaan)->first();

            if (! $industri && $oldPendingIndustri && $oldPendingIndustri->pengajuanMagangs()->where('mahasiswa_id', '!=', $student->id)->count() === 0) {
                // Gunakan kembali record usulan lama milik mahasiswa ini agar tidak menimbulkan spam data di tabel industris
                $oldPendingIndustri->update([
                    'nama_perusahaan' => $namaPerusahaan,
                    'bidang_usaha' => $request->bidang_usaha,
                    'alamat' => $request->alamat,
                    'kota' => $request->kota ?: 'Jakarta',
                    'kontak_person' => $request->kontak_person,
                    'email_pj' => $request->email_pj,
                    'telepon' => $request->telepon,
                    'status_verifikasi' => 'pending',
                    'catatan_admin' => 'Usulan perusahaan diperbarui oleh mahasiswa dan menunggu verifikasi Admin Prodi.',
                ]);
                $industri = $oldPendingIndustri;
            } elseif (! $industri) {
                $industri = Industri::create([
                    'nama_perusahaan' => $namaPerusahaan,
                    'bidang_usaha' => $request->bidang_usaha,
                    'alamat' => $request->alamat,
                    'kota' => $request->kota ?: 'Jakarta',
                    'kontak_person' => $request->kontak_person,
                    'email_pj' => $request->email_pj,
                    'telepon' => $request->telepon,
                    'status_verifikasi' => 'pending',
                    'catatan_admin' => 'Usulan perusahaan diajukan oleh mahasiswa. Menunggu pemeriksaan & pengesahan Admin Prodi.',
                ]);
            } elseif ($industri->status_verifikasi !== 'acc') {
                $industri->update([
                    'bidang_usaha' => $request->bidang_usaha ?: $industri->bidang_usaha,
                    'alamat' => $request->alamat ?: $industri->alamat,
                    'kota' => $request->kota ?: $industri->kota,
                    'kontak_person' => $request->kontak_person ?: $industri->kontak_person,
                    'email_pj' => $request->email_pj ?: $industri->email_pj,
                    'telepon' => $request->telepon ?: $industri->telepon,
                    'status_verifikasi' => 'pending',
                    'catatan_admin' => 'Usulan perusahaan diperbarui oleh mahasiswa dan menunggu verifikasi Admin Prodi.',
                ]);
            }
        }

        $fileSuratKeteranganPath = $existingPengajuan?->file_surat_keterangan;
        if ($request->hasFile('file_surat_keterangan')) {
            if ($fileSuratKeteranganPath && Storage::disk('public')->exists($fileSuratKeteranganPath)) {
                Storage::disk('public')->delete($fileSuratKeteranganPath);
            }
            $fileSuratKeteranganPath = $request->file('file_surat_keterangan')->store('surat-keterangan-industri', 'public');
        }

        $newSuratStatus = ($existingPengajuan && $existingPengajuan->status_surat_pengantar === 'diterbitkan')
            ? 'diterbitkan'
            : 'pending';

        // Baik memilih perusahaan yang sudah ada maupun menambah perusahaan baru, penempatan berstatus pending dan wajib diverifikasi Admin
        PengajuanMagang::updateOrCreate(
            ['mahasiswa_id' => $student->id],
            [
                'industri_id' => $industri->id,
                'posisi_magang' => trim((string) $request->posisi_magang),
                'periode_magang' => trim((string) $request->periode_magang),
                'tanggal_mulai' => $request->tanggal_mulai,
                'tanggal_selesai' => $request->tanggal_selesai,
                'status_surat_pengantar' => $newSuratStatus,
                'status_penempatan' => 'pending',
                'file_surat_keterangan' => $fileSuratKeteranganPath,
                'catatan_penolakan' => null,
                'dosen_id' => $student->dosen_id ?: $existingPengajuan?->dosen_id,
            ]
        );

        // Bersihkan record industri lama jika mahasiswa berpindah ke industri lain dan record lama tidak dipakai mahasiswa lain
        if ($oldPendingIndustri && $oldPendingIndustri->id !== $industri->id && $oldPendingIndustri->pengajuanMagangs()->count() === 0) {
            $oldPendingIndustri->delete();
        }

        $statusMsg = "Formulir pengajuan perusahaan \"{$industri->nama_perusahaan}\" berhasil dikirim (Status: Pending). Admin Prodi akan memeriksa bukti penerimaan dan memverifikasi tempat PKL Anda.";

        return redirect()->back()->with('success', $statusMsg);
    }

    /**
     * Dosen Pembimbing PNJ menginput Form Evaluasi Akademik (Form F6 - Bobot 60%, Berbasis KUK).
     */
    public function storeEvaluasiF6(Request $request, PengajuanMagang $pengajuan)
    {
        if (! $pengajuan->evaluasiF5) {
            return redirect()->back()
                ->with('error', 'Penilaian terkunci — menunggu pihak industri mengisi dan menyimpan penilaian (Form F5) terlebih dahulu.');
        }

        $existingF6 = $pengajuan->evaluasiF6;
        if ($existingF6 && $existingF6->is_locked) {
            return redirect()->back()
                ->with('error', 'Nilai Form F6 sudah dikunci secara permanen dan tidak dapat diubah lagi.');
        }

        $rules = [
            'skor_kesesuaian_judul' => 'required|numeric|min:5|max:10',
            'skor_tata_bahasa' => 'required|numeric|min:5|max:10',
            'skor_format_laporan' => 'required|numeric|min:5|max:10',
            'skor_pengetahuan' => 'required|numeric|min:5|max:10',
            'skor_tanya_jawab' => 'required|numeric|min:5|max:10',
            'skor_etika' => 'required|numeric|min:5|max:10',
            'skor_justifikasi' => 'required|numeric|min:5|max:10',
            'skor_rutinitas_bimbingan' => 'required|numeric|min:5|max:15',
            'skor_progres' => 'required|numeric|min:5|max:15',
            'catatan_dosen' => 'required|string|max:2000',
        ];

        $validated = $request->validate($rules);

        // Hitung total akumulasi skor KUK F6 (Pelaporan 30 + Presentasi 40 + Bimbingan 30 = 100)
        $sum = $validated['skor_kesesuaian_judul'] +
            $validated['skor_tata_bahasa'] +
            $validated['skor_format_laporan'] +
            $validated['skor_pengetahuan'] +
            $validated['skor_tanya_jawab'] +
            $validated['skor_etika'] +
            $validated['skor_justifikasi'] +
            $validated['skor_rutinitas_bimbingan'] +
            $validated['skor_progres'];

        $totalSkorF6 = round($sum, 1);

        EvaluasiF6::updateOrCreate(
            ['pengajuan_magang_id' => $pengajuan->id],
            array_merge($validated, [
                'rata_rata_f6' => $totalSkorF6,
                'submitted_at' => now(),
            ])
        );

        return redirect()->back()
            ->with('success', "Form Evaluasi Akademik Dosen (F6) untuk mahasiswa {$pengajuan->mahasiswa->name} berhasil disimpan! Total Skor: {$totalSkorF6}/100 (Bobot 60%). Anda masih dapat mengubah nilai sebelum menekan tombol Kunci Nilai.");
    }

    /**
     * Kunci permanen Nilai Evaluasi Form F6 oleh Dosen Pembimbing.
     */
    public function lockEvaluasiF6(Request $request, PengajuanMagang $pengajuan)
    {
        if (! $pengajuan->evaluasiF5) {
            return redirect()->back()
                ->with('error', 'Penilaian terkunci — menunggu pihak industri mengisi dan menyimpan penilaian (Form F5) terlebih dahulu.');
        }

        $evalF6 = $pengajuan->evaluasiF6;

        if (! $evalF6) {
            return redirect()->back()
                ->with('error', 'Silakan simpan nilai Form F6 terlebih dahulu sebelum mengunci nilai.');
        }

        if ($evalF6->is_locked) {
            return redirect()->back()
                ->with('info', 'Nilai Form F6 sudah berada dalam status terkunci.');
        }

        $evalF6->update([
            'is_locked' => true,
            'locked_at' => now(),
        ]);

        return redirect()->back()
            ->with('success', "Nilai Form F6 untuk mahasiswa {$pengajuan->mahasiswa->name} berhasil dikunci secara permanen!");
    }

    /**
     * Dosen Pembimbing mengeksekusi Kalkulasi & Transmisi Nilai Akhir Fuzzy Logic via Python Engine (PRD 7.5).
     */
    public function kalkulasiFuzzy(Request $request, PengajuanMagang $pengajuan, FuzzyScoringService $fuzzyService)
    {
        $pengajuan->load(['evaluasiF5', 'evaluasiF6', 'mahasiswa', 'dosen', 'industri']);

        // 1. Validasi syarat minimal 8 sesi bimbingan F4 yang sudah selesai
        $totalBimbingan = BimbinganF4::where('pengajuan_magang_id', $pengajuan->id)
            ->whereIn('status', BimbinganF4::completedStatuses())
            ->count();
        if ($totalBimbingan < 8) {
            return redirect()->back()
                ->with('error', "Nilai akhir Fuzzy Logic belum dapat ditransmisikan karena jumlah sesi bimbingan F4 baru {$totalBimbingan} kali. Sesuai Panduan PKL 2026, wajib menyelesaikan minimal 8 kali sesi bimbingan sebelum evaluasi akhir.");
        }

        // 2. Validasi kelengkapan Form F5 (Industri)
        if (! $pengajuan->evaluasiF5) {
            return redirect()->back()
                ->with('error', 'Pembimbing Industri belum melengkapi Form Evaluasi Nilai F5 (Bobot 40%). Kalkulasi tidak dapat dijalankan.');
        }

        // 3. Validasi kelengkapan Form F6 (Dosen)
        if (! $pengajuan->evaluasiF6) {
            return redirect()->back()
                ->with('error', 'Form Evaluasi Akademik Dosen F6 (Bobot 60%) belum dilengkapi. Silakan isi form evaluasi F6 terlebih dahulu.');
        }

        // Eksekusi engine Python Fuzzy Logic (Metode Fuzzy Sugeno Orde-1 berbasis KUK)
        $result = $fuzzyService->calculate($pengajuan->evaluasiF5, $pengajuan->evaluasiF6);
        $now = now();

        $pengajuan->update([
            'nilai_akhir_fuzzy' => $result['display'], // e.g. "86.6/100"
            'fuzzy_score_num' => $result['score_num'],
            'fuzzy_percentage' => $result['percentage'],
            'grade_akhir' => $result['grade'],
            'updated_at' => $now,
        ]);

        // Simpan arsip historis nilai magang secara permanen untuk rekap & evaluasi angkatan berikutnya
        $f5 = $pengajuan->evaluasiF5;
        $f6 = $pengajuan->evaluasiF6;
        $mahasiswa = $pengajuan->mahasiswa;

        $f5Softskill = round(
            $f5->skor_komunikasi + $f5->skor_berpikir_kritis + $f5->skor_kerjasama + $f5->skor_inisiatif + $f5->skor_literasi,
            1
        );
        $f5Hardskill = round(
            $f5->skor_deskripsi_produk + $f5->skor_spesifikasi + $f5->skor_desain + $f5->skor_implementasi + $f5->skor_pengujian,
            1
        );
        $f6Pelaporan = round(
            $f6->skor_kesesuaian_judul + $f6->skor_tata_bahasa + $f6->skor_format_laporan,
            1
        );
        $f6Presentasi = round(
            $f6->skor_pengetahuan + $f6->skor_tanya_jawab + $f6->skor_etika + $f6->skor_justifikasi,
            1
        );
        $f6Bimbingan = round(
            $f6->skor_rutinitas_bimbingan + $f6->skor_progres,
            1
        );

        $periodeMagang = $pengajuan->periode_magang ?: PengajuanMagang::DEFAULT_PERIODE;

        ArsipNilaiMagang::updateOrCreate(
            [
                'pengajuan_magang_id' => $pengajuan->id,
                'periode_magang' => $periodeMagang,
            ],
            [
                'mahasiswa_id' => $pengajuan->mahasiswa_id,
                'dosen_id' => $pengajuan->dosen_id ?? $mahasiswa?->dosen_id,
                'industri_id' => $pengajuan->industri_id,
                'nim' => $mahasiswa?->identifier ?? '-',
                'nama_mahasiswa' => $mahasiswa?->name ?? 'Mahasiswa',
                'jurusan' => $mahasiswa?->effective_jurusan ?? 'TI',
                'prodi' => $mahasiswa?->prodi ?? 'Teknik Informatika (D4)',
                'kelas' => $mahasiswa?->kelas ?: (($mahasiswa?->effective_jurusan ?? 'TI').'-6A'),
                'angkatan' => $mahasiswa?->angkatan ?: '2023',
                'nama_perusahaan' => $pengajuan->nama_perusahaan ?? '-',
                'nama_dosen' => $pengajuan->dosen?->name ?? $mahasiswa?->dosen?->name ?? '-',
                'skor_f5_softskill' => $f5Softskill,
                'skor_f5_hardskill' => $f5Hardskill,
                'total_f5' => $f5->rata_rata_f5,
                'rincian_f5' => $fuzzyService->buildF5Payload($f5),
                'skor_f6_pelaporan' => $f6Pelaporan,
                'skor_f6_presentasi' => $f6Presentasi,
                'skor_f6_bimbingan' => $f6Bimbingan,
                'total_f6' => $f6->rata_rata_f6,
                'rincian_f6' => $fuzzyService->buildF6Payload($f6),
                'nilai_akhir_fuzzy' => $result['display'],
                'fuzzy_score_num' => $result['score_num'],
                'fuzzy_percentage' => $result['percentage'],
                'grade_akhir' => $result['grade'],
                'jumlah_bimbingan_selesai' => $totalBimbingan,
                'metode_perhitungan' => $result['method'] ?? 'Fuzzy Sugeno Orde-1',
                'diarsipkan_pada' => $now,
            ]
        );

        return redirect()->back()
            ->with('success', "Kalkulasi Nilai Berbasis Python Fuzzy Sugeno berhasil dieksekusi! Output Skor Akhir: {$result['display']} — Grade: {$result['grade']} (Persentase: {$result['percentage']}%). Nilai telah ditransmisikan ke portal mahasiswa dan diarsipkan ke Rekap Nilai.");
    }
}
