<?php

namespace App\Http\Controllers;

use App\Models\BimbinganF4;
use App\Models\PengajuanMagang;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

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

        $rules = [
            'tanggal_bimbingan' => ['required', 'date'],
            'materi_bimbingan' => ['required', 'string', 'max:2000'],
            'catatan_pertemuan' => ['required', 'string', 'max:3000'],
            'progres_laporan' => ['required', 'string', 'max:1000'],
        ];

        if (! $isMahasiswa) {
            $rules['catatan_dosen'] = ['required', 'string', 'max:1000'];
            $rules['foto_pertemuan'] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'];
        }

        $validated = $request->validate($rules, [
            'tanggal_bimbingan.required' => 'Tanggal pertemuan bimbingan wajib diisi.',
            'tanggal_bimbingan.date' => 'Format tanggal pertemuan tidak valid.',
            'materi_bimbingan.required' => 'Materi / topik bimbingan wajib diisi.',
            'catatan_pertemuan.required' => 'Catatan pertemuan wajib diisi.',
            'progres_laporan.required' => 'Progres laporan wajib diisi.',
            'foto_pertemuan.image' => 'File dokumentasi harus berupa gambar.',
            'foto_pertemuan.mimes' => 'Format foto dokumentasi harus JPG, JPEG, PNG, atau WEBP.',
            'foto_pertemuan.max' => 'Ukuran foto dokumentasi maksimal 5MB.',
            'catatan_dosen.required' => 'Catatan & arahan dosen wajib diisi.',
        ]);

        // Pada tahap pengajuan awal mahasiswa, dokumentasi belum diunggah (diunggah setelah dosen menyelesaikan bimbingan)
        $fotoPath = (! $isMahasiswa && $request->hasFile('foto_pertemuan'))
            ? $request->file('foto_pertemuan')->store('bimbingan-f4', 'public')
            : null;
        $nextSession = (BimbinganF4::where('pengajuan_magang_id', $pengajuan->id)->max('sesi_ke') ?? 0) + 1;

        $bimbingan = BimbinganF4::create([
            'pengajuan_magang_id' => $pengajuan->id,
            'mahasiswa_id' => $pengajuan->mahasiswa_id,
            'dosen_id' => $dosenId,
            'sesi_ke' => $nextSession,
            'tanggal_bimbingan' => $validated['tanggal_bimbingan'],
            'jam_bimbingan' => null,
            'materi_bimbingan' => $validated['materi_bimbingan'],
            'catatan_pertemuan' => $validated['catatan_pertemuan'],
            'foto_pertemuan' => $fotoPath,
            'progres_laporan' => $validated['progres_laporan'],
            'catatan_dosen' => $isMahasiswa ? null : $validated['catatan_dosen'],
            'catatan_revisi_jadwal' => null,
            'status' => $isMahasiswa ? BimbinganF4::STATUS_PENGAJUAN : BimbinganF4::STATUS_SELESAI,
            'selesai_at' => $isMahasiswa ? null : now(),
        ]);

        if ($isMahasiswa) {
            $tanggalFormatted = Carbon::parse($bimbingan->tanggal_bimbingan)->translatedFormat('d M Y');

            return redirect()->back()
                ->with('success', "Pengajuan bimbingan Sesi Ke-{$nextSession} ({$tanggalFormatted}) berhasil dikirim ke dosen pembimbing! Foto dokumentasi dapat diunggah setelah dosen menandai bimbingan selesai.");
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
     * Mahasiswa memperbarui tanggal, catatan, progres & foto pertemuan bimbingan (khusus status pengajuan atau revisi).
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
            'materi_bimbingan' => ['required', 'string', 'max:2000'],
            'catatan_pertemuan' => ['required', 'string', 'max:3000'],
            'progres_laporan' => ['required', 'string', 'max:1000'],
        ], [
            'tanggal_bimbingan.required' => 'Tanggal pertemuan bimbingan wajib diisi.',
            'materi_bimbingan.required' => 'Materi / topik bimbingan wajib diisi.',
            'catatan_pertemuan.required' => 'Catatan pertemuan wajib diisi.',
            'progres_laporan.required' => 'Progres laporan wajib diisi.',
        ]);

        $bimbingan->update([
            'tanggal_bimbingan' => $validated['tanggal_bimbingan'],
            'jam_bimbingan' => null,
            'materi_bimbingan' => $validated['materi_bimbingan'],
            'catatan_pertemuan' => $validated['catatan_pertemuan'],
            'progres_laporan' => $validated['progres_laporan'],
            'catatan_revisi_jadwal' => null,
            'status' => BimbinganF4::STATUS_PENGAJUAN,
        ]);

        $tanggalFormatted = Carbon::parse($bimbingan->tanggal_bimbingan)->translatedFormat('d M Y');

        return redirect()->back()
            ->with('success', "Jadwal bimbingan Sesi Ke-{$bimbingan->sesi_ke} berhasil diperbarui ({$tanggalFormatted}) dan diajukan ulang ke dosen pembimbing.");
    }

    /**
     * Tahap 3 (Mahasiswa): Upload foto dokumentasi pertemuan setelah dosen menekan "Bimbingan Selesai".
     */
    public function uploadDokumentasi(Request $request, BimbinganF4 $bimbingan): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->role !== 'mahasiswa' || $bimbingan->mahasiswa_id !== $user->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengunggah dokumentasi sesi bimbingan ini.');
        }

        if (! $bimbingan->isCompleted()) {
            return redirect()->back()
                ->with('error', 'Foto dokumentasi hanya dapat diunggah setelah dosen menekan tombol Bimbingan Selesai.');
        }

        $request->validate([
            'foto_pertemuan' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'foto_pertemuan.required' => 'Foto dokumentasi pertemuan wajib dipilih sebelum melakukan submit.',
            'foto_pertemuan.image' => 'File dokumentasi harus berupa gambar.',
            'foto_pertemuan.mimes' => 'Format foto dokumentasi harus JPG, JPEG, PNG, atau WEBP.',
            'foto_pertemuan.max' => 'Ukuran foto dokumentasi maksimal 5MB.',
        ]);

        $oldPath = $bimbingan->foto_pertemuan;
        if ($oldPath && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        $fotoPath = $request->file('foto_pertemuan')->store('bimbingan-f4', 'public');

        $bimbingan->update([
            'foto_pertemuan' => $fotoPath,
        ]);

        return redirect()->back()
            ->with('success', "Foto dokumentasi pertemuan Sesi Ke-{$bimbingan->sesi_ke} berhasil diunggah dan disubmit!");
    }

    /**
     * Accept All: Menyetujui seluruh pengajuan bimbingan F4 yang masih berstatus pengajuan sekaligus.
     */
    public function acceptAll(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if (! in_array($user->role, ['dosen', 'admin'], true)) {
            abort(403, 'Fitur Accept All Form F4 hanya dapat digunakan oleh Dosen Pembimbing atau Admin Prodi.');
        }

        $validated = $request->validate([
            'pengajuan_magang_id' => ['nullable', 'integer', 'exists:pengajuan_magangs,id'],
            'deskripsi_jadwal' => ['nullable', 'string', 'max:2000'],
        ]);

        $deskripsi = trim((string) ($validated['deskripsi_jadwal'] ?? ''));
        if ($deskripsi === '') {
            $deskripsi = 'Jadwal bimbingan disetujui secara massal (Accept All) oleh pembimbing.';
        }

        $query = BimbinganF4::query()
            ->where('status', BimbinganF4::STATUS_PENGAJUAN);

        if (! empty($validated['pengajuan_magang_id'])) {
            $pengajuan = PengajuanMagang::with('mahasiswa')->findOrFail($validated['pengajuan_magang_id']);
            if ($user->role === 'dosen' && ! $this->isAssignedDosenForPengajuan($user, $pengajuan)) {
                abort(403, 'Anda bukan dosen pembimbing dari mahasiswa ini.');
            }
            if ($user->role === 'admin' && ! $user->hasSameJurusanAs($pengajuan->mahasiswa)) {
                abort(403, 'Anda tidak berwenang mengakses pengajuan prodi lain.');
            }
            $query->where('pengajuan_magang_id', $pengajuan->id);
        } elseif ($user->role === 'dosen') {
            $query->where(function ($q) use ($user): void {
                $q->where('dosen_id', $user->id)
                    ->orWhereHas('pengajuanMagang', fn ($pq) => $pq->where('dosen_id', $user->id))
                    ->orWhereHas('mahasiswa', fn ($mq) => $mq->where('dosen_id', $user->id));
            });
        } elseif ($user->role === 'admin' && $user->effective_jurusan) {
            $jurusan = $user->effective_jurusan;
            $query->whereHas('mahasiswa', fn ($mq) => $mq->where('jurusan', $jurusan));
        }

        $sessions = $query->get();

        if ($sessions->isEmpty()) {
            return redirect()->back()
                ->with('info', 'Tidak ada pengajuan bimbingan F4 yang menunggu persetujuan saat ini.');
        }

        foreach ($sessions as $session) {
            $session->update([
                'status' => BimbinganF4::STATUS_PENDING,
                'deskripsi_jadwal' => $deskripsi,
                'catatan_revisi_jadwal' => null,
            ]);
        }

        $count = $sessions->count();

        return redirect()->back()
            ->with('success', "Accept All berhasil! Sebanyak {$count} pengajuan bimbingan F4 telah disetujui dan berubah menjadi status Pending.");
    }

    /**
     * Tampilkan file foto dokumentasi pertemuan bimbingan Form F4.
     */
    public function fotoPertemuan(BimbinganF4 $bimbingan): BinaryFileResponse
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user) {
            abort(403);
        }

        $canView = $bimbingan->mahasiswa_id === $user->id
            || ($user->role === 'dosen' && $this->isAssignedDosenForBimbingan($user, $bimbingan))
            || in_array($user->role, ['admin', 'kps'], true);

        if (! $canView) {
            abort(403, 'Anda tidak memiliki akses untuk melihat foto dokumentasi bimbingan ini.');
        }

        if (! $bimbingan->foto_pertemuan || ! Storage::disk('public')->exists($bimbingan->foto_pertemuan)) {
            abort(404, 'Foto dokumentasi pertemuan tidak ditemukan.');
        }

        return response()->file(Storage::disk('public')->path($bimbingan->foto_pertemuan));
    }

    /**
     * Dosen ACC tanggal bimbingan & mengirim deskripsi/pesan (misal link Zoom) -> status: pending.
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
                ->with('error', 'Hanya bimbingan dengan status Pengajuan atau Revisi Jadwal yang dapat di-ACC.');
        }

        $validated = $request->validate([
            'deskripsi_jadwal' => ['required', 'string', 'max:2000'],
        ], [
            'deskripsi_jadwal.required' => 'Deskripsi pesan / link pertemuan bimbingan wajib diisi.',
            'deskripsi_jadwal.max' => 'Deskripsi pesan / link pertemuan maksimal 2000 karakter.',
        ]);

        $bimbingan->update([
            'status' => BimbinganF4::STATUS_PENDING,
            'deskripsi_jadwal' => $validated['deskripsi_jadwal'],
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
            'catatan_dosen' => ['required', 'string', 'max:1000'],
            'progres_laporan' => ['required', 'string', 'max:1000'],
            'catatan_pertemuan' => ['nullable', 'string', 'max:3000'],
            'foto_pertemuan' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'catatan_dosen.required' => 'Catatan & arahan dosen wajib diisi sebelum menyelesaikan sesi.',
            'progres_laporan.required' => 'Progres laporan wajib diisi sebelum menyelesaikan sesi.',
        ]);

        $fotoPath = $bimbingan->foto_pertemuan;
        if ($request->hasFile('foto_pertemuan')) {
            if ($fotoPath && Storage::disk('public')->exists($fotoPath)) {
                Storage::disk('public')->delete($fotoPath);
            }
            $fotoPath = $request->file('foto_pertemuan')->store('bimbingan-f4', 'public');
        }

        $bimbingan->update([
            'status' => BimbinganF4::STATUS_SELESAI,
            'catatan_dosen' => $validated['catatan_dosen'],
            'progres_laporan' => $validated['progres_laporan'],
            'catatan_pertemuan' => $request->filled('catatan_pertemuan') ? $validated['catatan_pertemuan'] : $bimbingan->catatan_pertemuan,
            'foto_pertemuan' => $fotoPath,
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
     * Dosen meminta revisi tanggal / jadwal pertemuan bimbingan -> status: revisi.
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
            'catatan_revisi_jadwal.required' => 'Catatan ketersediaan tanggal/jadwal dosen wajib diisi agar mahasiswa mengetahui kapan Anda bisa.',
            'catatan_revisi_jadwal.min' => 'Catatan ketersediaan jadwal minimal 5 karakter.',
        ]);

        $bimbingan->update([
            'status' => BimbinganF4::STATUS_REVISI,
            'catatan_revisi_jadwal' => $validated['catatan_revisi_jadwal'],
        ]);

        return redirect()->back()
            ->with('success', "Permintaan revisi tanggal pertemuan untuk Sesi Ke-{$bimbingan->sesi_ke} berhasil dikirim ke mahasiswa.");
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

        if ($bimbingan->foto_pertemuan && Storage::disk('public')->exists($bimbingan->foto_pertemuan)) {
            Storage::disk('public')->delete($bimbingan->foto_pertemuan);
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
