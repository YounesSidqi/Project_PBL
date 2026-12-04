<?php

namespace App\Http\Controllers;

use App\Models\BimbinganF4;
use App\Models\EvaluasiF6;
use App\Models\Industri;
use App\Models\PengajuanMagang;
use App\Models\User;
use App\Services\FuzzyScoringService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class PenilaianController extends Controller
{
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

        // TAHAP 1: Pengajuan Surat Pengantar PKL (Data Diri, Tujuan Perusahaan & Rencana Periode PKL)
        if ($request->input('tahap') === 'surat_pengantar') {
            $request->validate([
                'name' => 'required|string|max:255',
                'identifier' => 'required|string|max:50|unique:users,identifier,'.$student->id,
                'prodi' => 'required|string|max:100',
                'phone' => 'nullable|string|max:25',
                'nama_perusahaan' => 'nullable|string|max:255',
                'alamat_perusahaan' => 'nullable|string|max:1000',
                'posisi_magang' => 'nullable|string|max:150',
                'tanggal_mulai' => 'nullable|date',
                'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_mulai',
            ]);

            if ($existingPengajuan && ! in_array($existingPengajuan->status_surat_pengantar, ['draft', 'ditolak'], true)) {
                return redirect()->back()
                    ->with('error', 'Permohonan Surat Pengantar Anda sedang diproses Admin atau sudah diterbitkan.');
            }

            $student->update([
                'name' => trim((string) $request->name),
                'identifier' => trim((string) $request->identifier),
                'prodi' => $request->prodi,
                'phone' => $request->phone ?: $student->phone,
            ]);

            $namaPerusahaanSurat = $request->filled('nama_perusahaan')
                ? trim((string) $request->nama_perusahaan)
                : ($existingPengajuan?->nama_perusahaan_surat);

            $alamatPerusahaanSurat = $request->filled('alamat_perusahaan')
                ? trim((string) $request->alamat_perusahaan)
                : ($request->filled('alamat') ? trim((string) $request->alamat) : $existingPengajuan?->alamat_perusahaan_surat);

            PengajuanMagang::updateOrCreate(
                ['mahasiswa_id' => $student->id],
                [
                    'nama_perusahaan_surat' => $namaPerusahaanSurat,
                    'alamat_perusahaan_surat' => $alamatPerusahaanSurat,
                    'posisi_magang' => $request->posisi_magang ?: ($existingPengajuan?->posisi_magang ?: 'Software Engineer Intern'),
                    'tanggal_mulai' => $request->tanggal_mulai ?: $existingPengajuan?->tanggal_mulai,
                    'tanggal_selesai' => $request->tanggal_selesai ?: $existingPengajuan?->tanggal_selesai,
                    'status_surat_pengantar' => 'pending',
                    'catatan_penolakan' => null,
                    'dosen_id' => $student->dosen_id ?: $existingPengajuan?->dosen_id,
                ]
            );

            return redirect()->back()
                ->with('success', 'Permohonan Surat Pengantar PKL berhasil dikirim (Status: Pending). Admin Jurusan akan memverifikasi dan menerbitkan surat pengantar Anda.');
        }

        // TAHAP 2: Pengajuan Perusahaan / Tempat Pelaksanaan PKL
        $request->validate([
            'industri_id' => 'nullable|exists:industris,id',
            'nama_perusahaan' => 'required_without:industri_id|nullable|string|max:255',
            'bidang_usaha' => 'nullable|string|max:150',
            'alamat' => 'nullable|string|max:500',
            'kota' => 'nullable|string|max:100',
            'kontak_person' => 'nullable|string|max:150',
            'email_pj' => 'nullable|email|max:150',
            'telepon' => 'nullable|string|max:50',
            'posisi_magang' => 'nullable|string|max:150',
            'tanggal_mulai' => 'nullable|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_mulai',
            'file_surat_keterangan' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ], [
            'nama_perusahaan.required_without' => 'Nama perusahaan wajib diisi jika tidak memilih mitra industri terdaftar.',
            'file_surat_keterangan.mimes' => 'Bukti diterima (Surat Keterangan Industri) harus berformat PDF, JPG, JPEG, atau PNG.',
            'file_surat_keterangan.max' => 'Ukuran file Bukti Diterima maksimal 5MB.',
        ]);

        // Proteksi Anti-Spam: Mahasiswa tidak dapat mengirim ulang form jika sedang pending verifikasi Admin atau sudah disahkan
        if ($existingPengajuan) {
            $industriStatus = $existingPengajuan->status_verifikasi_efektif;
            $suratStatus = $existingPengajuan->status_surat_pengantar;

            $canResubmit = in_array($suratStatus, ['draft', 'ditolak'], true)
                || $industriStatus === 'reject'
                || ($suratStatus === 'diterbitkan' && $existingPengajuan->industri_id === null);

            if (! $canResubmit) {
                return redirect()->back()
                    ->with('error', 'Proteksi Anti-Spam: Usulan perusahaan Anda sedang dalam antrean verifikasi Admin Jurusan (atau telah disahkan). Anda tidak dapat mengirim pengajuan baru kecuali ditolak atau di-reset ke Draft oleh Admin.');
            }
        }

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
                    'catatan_admin' => 'Usulan perusahaan diperbarui oleh mahasiswa dan menunggu verifikasi Admin Jurusan.',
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
                    'catatan_admin' => 'Usulan perusahaan diajukan oleh mahasiswa. Menunggu pemeriksaan & pengesahan Admin Jurusan.',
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
                    'catatan_admin' => 'Usulan perusahaan diperbarui oleh mahasiswa dan menunggu verifikasi Admin Jurusan.',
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
                'posisi_magang' => $request->posisi_magang ?: ($existingPengajuan?->posisi_magang ?: 'Software Engineer Intern'),
                'tanggal_mulai' => $request->tanggal_mulai ?: $existingPengajuan?->tanggal_mulai,
                'tanggal_selesai' => $request->tanggal_selesai ?: $existingPengajuan?->tanggal_selesai,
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

        $statusMsg = "Formulir pengajuan perusahaan \"{$industri->nama_perusahaan}\" berhasil dikirim (Status: Pending). Admin Jurusan akan memeriksa bukti penerimaan dan memverifikasi tempat PKL Anda.";

        return redirect()->back()->with('success', $statusMsg);
    }

    /**
     * Dosen Pembimbing PNJ menginput Form Evaluasi Akademik (Form F6 - Bobot 60%, Berbasis KUK).
     */
    public function storeEvaluasiF6(Request $request, PengajuanMagang $pengajuan)
    {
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
            'catatan_dosen' => 'nullable|string|max:2000',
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
        $pengajuan->load(['evaluasiF5', 'evaluasiF6', 'mahasiswa']);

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

        $pengajuan->update([
            'nilai_akhir_fuzzy' => $result['display'], // e.g. "86.6/100"
            'fuzzy_score_num' => $result['score_num'],
            'fuzzy_percentage' => $result['percentage'],
            'updated_at' => now(),
        ]);

        return redirect()->back()
            ->with('success', "Kalkulasi Nilai Berbasis Python Fuzzy Sugeno berhasil dieksekusi! Output Skor Akhir: {$result['display']} (Persentase: {$result['percentage']}%). Nilai telah ditransmisikan ke portal mahasiswa.");
    }
}
