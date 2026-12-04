<?php

namespace App\Http\Controllers;

use App\Models\BimbinganF4;
use App\Models\PengajuanMagang;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class BimbinganF4Controller extends Controller
{
    /**
     * Ajukan (Mahasiswa -> status: pengajuan) atau Catat Langsung (Dosen -> status: selesai) Sesi Bimbingan Form F4.
     */
    public function store(Request $request, PengajuanMagang $pengajuan): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $isMahasiswa = $user->role === 'mahasiswa';

        if ($isMahasiswa) {
            if ($pengajuan->mahasiswa_id !== $user->id) {
                abort(403, 'Anda tidak memiliki akses untuk mengajukan bimbingan pada pengajuan ini.');
            }
        } elseif ($user->role === 'dosen') {
            if (! $this->isAssignedDosenForPengajuan($user, $pengajuan)) {
                abort(403, 'Anda bukan dosen pembimbing dari mahasiswa ini.');
            }
        } else {
            abort(403, 'Aksi ini hanya dapat dilakukan oleh mahasiswa atau dosen pembimbing.');
        }

        $dosenId = $pengajuan->dosen_id
            ?? $pengajuan->mahasiswa?->dosen_id
            ?? ($user->role === 'dosen' ? $user->id : null);

        if (! $dosenId) {
            return redirect()->back()
                ->with('error', 'Dosen pembimbing belum ditetapkan. Silakan selesaikan pengajuan dosen pembimbing (Form F1) terlebih dahulu.');
        }

        $validated = $request->validate([
            'tanggal_bimbingan' => ['required', 'date'],
            'jam_bimbingan' => [
                $isMahasiswa ? 'required' : 'nullable',
                'string',
                Rule::in(BimbinganF4::jamSlotValues()),
            ],
            'materi_bimbingan' => ['required', 'string', 'max:2000'],
            'progres_laporan' => ['nullable', 'string', 'max:1000'],
            'catatan_dosen' => ['nullable', 'string', 'max:1000'],
        ], [
            'tanggal_bimbingan.required' => 'Tanggal bimbingan wajib dipilih.',
            'tanggal_bimbingan.date' => 'Format tanggal bimbingan tidak valid.',
            'jam_bimbingan.required' => 'Jam bimbingan wajib dipilih.',
            'jam_bimbingan.in' => 'Slot jam bimbingan yang dipilih tidak tersedia.',
            'materi_bimbingan.required' => 'Materi / topik bimbingan wajib diisi.',
        ]);

        $nextSession = (BimbinganF4::where('pengajuan_magang_id', $pengajuan->id)->max('sesi_ke') ?? 0) + 1;

        $bimbingan = BimbinganF4::create([
            'pengajuan_magang_id' => $pengajuan->id,
            'mahasiswa_id' => $pengajuan->mahasiswa_id,
            'dosen_id' => $dosenId,
            'sesi_ke' => $nextSession,
            'tanggal_bimbingan' => $validated['tanggal_bimbingan'],
            'jam_bimbingan' => $validated['jam_bimbingan'] ?? null,
            'materi_bimbingan' => $validated['materi_bimbingan'],
            'progres_laporan' => $validated['progres_laporan'] ?? null,
            'catatan_dosen' => $isMahasiswa ? null : ($validated['catatan_dosen'] ?? null),
            'catatan_revisi_jadwal' => null,
            'status' => $isMahasiswa ? BimbinganF4::STATUS_PENGAJUAN : BimbinganF4::STATUS_SELESAI,
            'selesai_at' => $isMahasiswa ? null : now(),
        ]);

        if ($isMahasiswa) {
            $tanggalFormatted = Carbon::parse($bimbingan->tanggal_bimbingan)->translatedFormat('d M Y');

            return redirect()->back()
                ->with('success', "Pengajuan bimbingan Sesi Ke-{$nextSession} ({$tanggalFormatted}, {$bimbingan->jam_bimbingan} WIB) berhasil dikirim ke dosen pembimbing! Status saat ini: Pengajuan.");
        }

        $totalSessions = BimbinganF4::where('pengajuan_magang_id', $pengajuan->id)
            ->whereIn('status', BimbinganF4::completedStatuses())
            ->count();

        $info = $totalSessions >= 8
            ? ' (Status: Telah memenuhi syarat minimum 8 sesi bimbingan)'
            : " (Progres: {$totalSessions}/8 Sesi)";

        return redirect()->back()
            ->with('success', "Sesi Bimbingan Ke-{$nextSession} berhasil dicatat pada Form F4!{$info}");
    }

    /**
     * Mahasiswa memperbarui tanggal/jam & detail bimbingan (khusus status pengajuan atau revisi).
     */
    public function update(Request $request, BimbinganF4 $bimbingan): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->role !== 'mahasiswa' || $bimbingan->mahasiswa_id !== $user->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah jadwal bimbingan ini.');
        }

        if (! $bimbingan->isEditableByMahasiswa()) {
            return redirect()->back()
                ->with('error', 'Jadwal bimbingan yang sudah di-ACC, berjalan, atau selesai tidak dapat diubah lagi.');
        }

        $validated = $request->validate([
            'tanggal_bimbingan' => ['required', 'date'],
            'jam_bimbingan' => ['required', 'string', Rule::in(BimbinganF4::jamSlotValues())],
            'materi_bimbingan' => ['required', 'string', 'max:2000'],
            'progres_laporan' => ['nullable', 'string', 'max:1000'],
        ], [
            'tanggal_bimbingan.required' => 'Tanggal bimbingan wajib dipilih.',
            'jam_bimbingan.required' => 'Jam bimbingan wajib dipilih.',
            'jam_bimbingan.in' => 'Slot jam bimbingan yang dipilih tidak tersedia.',
            'materi_bimbingan.required' => 'Materi / topik bimbingan wajib diisi.',
        ]);

        $bimbingan->update([
            'tanggal_bimbingan' => $validated['tanggal_bimbingan'],
            'jam_bimbingan' => $validated['jam_bimbingan'],
            'materi_bimbingan' => $validated['materi_bimbingan'],
            'progres_laporan' => $validated['progres_laporan'] ?? null,
            'catatan_revisi_jadwal' => null,
            'status' => BimbinganF4::STATUS_PENGAJUAN,
        ]);

        $tanggalFormatted = Carbon::parse($bimbingan->tanggal_bimbingan)->translatedFormat('d M Y');

        return redirect()->back()
            ->with('success', "Jadwal bimbingan Sesi Ke-{$bimbingan->sesi_ke} berhasil diperbarui ({$tanggalFormatted}, {$bimbingan->jam_bimbingan} WIB) dan diajukan ulang ke dosen pembimbing.");
    }

    /**
     * Dosen ACC waktu bimbingan & mengirim deskripsi/pesan (misal link Zoom) -> status: pending.
     */
    public function approve(Request $request, BimbinganF4 $bimbingan): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->role !== 'dosen' || ! $this->isAssignedDosenForBimbingan($user, $bimbingan)) {
            abort(403, 'Anda tidak memiliki hak akses untuk menyetujui jadwal bimbingan ini.');
        }

        if (! in_array($bimbingan->status, [BimbinganF4::STATUS_PENGAJUAN, BimbinganF4::STATUS_REVISI], true)) {
            return redirect()->back()
                ->with('error', 'Hanya bimbingan dengan status Pengajuan atau Revisi Jadwal yang dapat di-ACC waktunya.');
        }

        $validated = $request->validate([
            'deskripsi_jadwal' => ['nullable', 'string', 'max:2000'],
        ], [
            'deskripsi_jadwal.max' => 'Deskripsi pesan / link Zoom maksimal 2000 karakter.',
        ]);

        $bimbingan->update([
            'status' => BimbinganF4::STATUS_PENDING,
            'deskripsi_jadwal' => $validated['deskripsi_jadwal'] ?? null,
            'catatan_revisi_jadwal' => null,
        ]);

        return redirect()->back()
            ->with('success', "Jadwal bimbingan Sesi Ke-{$bimbingan->sesi_ke} telah di-ACC! Status berubah menjadi Pending (menunggu sesi dimulai).");
    }

    /**
     * Dosen memulai sesi bimbingan -> status: berjalan.
     */
    public function mulai(BimbinganF4 $bimbingan): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->role !== 'dosen' || ! $this->isAssignedDosenForBimbingan($user, $bimbingan)) {
            abort(403, 'Anda tidak memiliki hak akses untuk memulai sesi bimbingan ini.');
        }

        if ($bimbingan->status !== BimbinganF4::STATUS_PENDING) {
            return redirect()->back()
                ->with('error', 'Sesi bimbingan hanya dapat dimulai ketika berstatus Pending.');
        }

        $bimbingan->update([
            'status' => BimbinganF4::STATUS_BERJALAN,
            'mulai_at' => now(),
        ]);

        return redirect()->back()
            ->with('success', "Sesi bimbingan Ke-{$bimbingan->sesi_ke} telah dimulai! Status saat ini: Berjalan.");
    }

    /**
     * Dosen menyelesaikan sesi bimbingan -> status: selesai.
     */
    public function selesai(Request $request, BimbinganF4 $bimbingan): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->role !== 'dosen' || ! $this->isAssignedDosenForBimbingan($user, $bimbingan)) {
            abort(403, 'Anda tidak memiliki hak akses untuk menyelesaikan sesi bimbingan ini.');
        }

        if ($bimbingan->status !== BimbinganF4::STATUS_BERJALAN) {
            return redirect()->back()
                ->with('error', 'Sesi bimbingan hanya dapat diselesaikan ketika berstatus Berjalan.');
        }

        $validated = $request->validate([
            'catatan_dosen' => ['nullable', 'string', 'max:1000'],
            'progres_laporan' => ['nullable', 'string', 'max:1000'],
        ]);

        $bimbingan->update([
            'status' => BimbinganF4::STATUS_SELESAI,
            'catatan_dosen' => $request->filled('catatan_dosen') ? $validated['catatan_dosen'] : $bimbingan->catatan_dosen,
            'progres_laporan' => $request->filled('progres_laporan') ? $validated['progres_laporan'] : $bimbingan->progres_laporan,
            'selesai_at' => now(),
        ]);

        $totalSessions = BimbinganF4::where('pengajuan_magang_id', $bimbingan->pengajuan_magang_id)
            ->whereIn('status', BimbinganF4::completedStatuses())
            ->count();

        $info = $totalSessions >= 8
            ? ' (Syarat minimum 8 sesi bimbingan telah terpenuhi)'
            : " (Progres Selesai: {$totalSessions}/8 Sesi)";

        return redirect()->back()
            ->with('success', "Bimbingan Sesi Ke-{$bimbingan->sesi_ke} telah ditandai Selesai!{$info}");
    }

    /**
     * Dosen meminta revisi tanggal & jam bimbingan beserta catatan ketersediaan waktu dosen -> status: revisi.
     */
    public function revisiJadwal(Request $request, BimbinganF4 $bimbingan): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->role !== 'dosen' || ! $this->isAssignedDosenForBimbingan($user, $bimbingan)) {
            abort(403, 'Anda tidak memiliki hak akses untuk meminta revisi jadwal bimbingan ini.');
        }

        if (! in_array($bimbingan->status, [BimbinganF4::STATUS_PENGAJUAN, BimbinganF4::STATUS_REVISI], true)) {
            return redirect()->back()
                ->with('error', 'Revisi jadwal hanya dapat diminta pada bimbingan yang masih dalam tahap Pengajuan.');
        }

        $validated = $request->validate([
            'catatan_revisi_jadwal' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'catatan_revisi_jadwal.required' => 'Catatan ketersediaan tanggal/jam dosen wajib diisi agar mahasiswa mengetahui kapan Anda bisa.',
            'catatan_revisi_jadwal.min' => 'Catatan ketersediaan jadwal minimal 5 karakter.',
        ]);

        $bimbingan->update([
            'status' => BimbinganF4::STATUS_REVISI,
            'catatan_revisi_jadwal' => $validated['catatan_revisi_jadwal'],
        ]);

        return redirect()->back()
            ->with('success', "Permintaan revisi tanggal & jam untuk Sesi Ke-{$bimbingan->sesi_ke} berhasil dikirim ke mahasiswa.");
    }

    /**
     * Hapus atau Batalkan Catatan / Pengajuan Bimbingan.
     */
    public function destroy(BimbinganF4 $bimbingan): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->role === 'mahasiswa') {
            if ($bimbingan->mahasiswa_id !== $user->id) {
                abort(403, 'Anda tidak memiliki hak akses untuk membatalkan bimbingan ini.');
            }

            if (! $bimbingan->isEditableByMahasiswa()) {
                return redirect()->back()
                    ->with('error', 'Sesi bimbingan yang sudah di-ACC, berjalan, atau selesai tidak dapat dibatalkan.');
            }
        } elseif ($user->role === 'dosen') {
            if (! $this->isAssignedDosenForBimbingan($user, $bimbingan)) {
                abort(403, 'Anda tidak memiliki hak akses untuk menghapus sesi bimbingan ini.');
            }
        } else {
            abort(403, 'Aksi tidak diizinkan.');
        }

        $sesi = $bimbingan->sesi_ke;
        $bimbingan->delete();

        return redirect()->back()
            ->with('success', "Catatan bimbingan sesi ke-{$sesi} telah dihapus.");
    }

    /**
     * Periksa apakah dosen berwenang atas pengajuan magang terkait.
     */
    private function isAssignedDosenForPengajuan(User $dosen, PengajuanMagang $pengajuan): bool
    {
        return $pengajuan->dosen_id === $dosen->id
            || $pengajuan->mahasiswa?->dosen_id === $dosen->id;
    }

    /**
     * Periksa apakah dosen berwenang atas sesi bimbingan terkait.
     */
    private function isAssignedDosenForBimbingan(User $dosen, BimbinganF4 $bimbingan): bool
    {
        return $bimbingan->dosen_id === $dosen->id
            || $bimbingan->pengajuanMagang?->dosen_id === $dosen->id
            || $bimbingan->mahasiswa?->dosen_id === $dosen->id;
    }
}
