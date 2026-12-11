<?php

namespace App\Http\Controllers;

use App\Models\Logbook;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LogbookController extends Controller
{
    /**
     * Validasi jumlah kata (minimal 10 kata dan maksimal 200 kata) menggunakan str_word_count().
     */
    private function wordCountRule(int $minWords = 10, int $maxWords = 200): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($minWords, $maxWords): void {
            $wordCount = str_word_count(trim((string) $value));

            if ($wordCount < $minWords) {
                $fail("Uraian aktivitas minimal {$minWords} kata (saat ini baru {$wordCount} kata).");
            } elseif ($wordCount > $maxWords) {
                $fail("Uraian aktivitas maksimal {$maxWords} kata (saat ini {$wordCount} kata).");
            }
        };
    }

    /**
     * Store a newly created logbook entry (by Mahasiswa).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'tanggal' => ['required', 'date'],
            'content' => ['required', 'string', $this->wordCountRule(10, 200)],
        ], [
            'subject.required' => 'Topik kegiatan wajib diisi.',
            'tanggal.required' => 'Tanggal kegiatan wajib dipilih.',
            'content.required' => 'Uraian aktivitas wajib diisi.',
        ]);

        $user = Auth::user();
        $pengajuanAktif = $user->pengajuanMagangAktif;
        $dosenId = $user->dosen_id
            ?? $pengajuanAktif?->dosen_id
            ?? $user->latestF1Application?->dosen_id;

        $now = now();
        $entryDate = Carbon::parse($validated['tanggal'])->startOfDay();
        $today = Carbon::today();
        $hariTerlambat = $today->greaterThan($entryDate) ? $entryDate->diffInDays($today) : 0;

        $logbook = Logbook::create([
            'user_id' => $user->id,
            'dosen_id' => $dosenId,
            'pengajuan_magang_id' => $pengajuanAktif?->id,
            'subject' => $validated['subject'],
            'tanggal' => $validated['tanggal'] ?? $now->format('Y-m-d'),
            'hari_terlambat' => $hariTerlambat,
            'content' => $validated['content'],
            'status' => 'pending',
            'status_industri' => 'pending',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $lateNotice = $hariTerlambat > 0 ? " (Penanda Backdate: Terlambat {$hariTerlambat} Hari)" : '';

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Logbook berhasil disimpan pada '.$now->translatedFormat('d M Y, H:i')." WIB{$lateNotice} dan siap ditinjau oleh Pembimbing Industri & Dosen.",
                'logbook' => $logbook->load('student', 'dosen'),
            ]);
        }

        return redirect()->back()->with('success', 'Logbook berhasil dikirim pada '.$now->translatedFormat('d M Y, H:i')." WIB{$lateNotice} dan siap ditinjau oleh Pembimbing Industri & Dosen!");
    }

    /**
     * Update an existing logbook entry (by Mahasiswa).
     */
    public function update(Request $request, Logbook $logbook)
    {
        $user = Auth::user();

        // Ensure only the student owner can edit their logbook
        if ($logbook->user_id !== $user->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah logbook ini.');
        }

        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'tanggal' => ['required', 'date'],
            'content' => ['required', 'string', $this->wordCountRule(10, 200)],
        ], [
            'subject.required' => 'Topik kegiatan wajib diisi.',
            'tanggal.required' => 'Tanggal kegiatan wajib dipilih.',
            'content.required' => 'Uraian aktivitas wajib diisi.',
        ]);

        $logbook->subject = $validated['subject'];
        $logbook->tanggal = $validated['tanggal'];
        $logbook->content = $validated['content'];

        // If logbook was in revision (Dosen or DUDI), reset to pending so it can be re-verified
        if ($logbook->status === 'revision') {
            $logbook->status = 'pending';
        }
        if ($logbook->status_industri === 'revisi') {
            $logbook->status_industri = 'pending';
        }

        $logbook->save();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Logbook berhasil diperbarui dan siap ditinjau oleh Dosen Pembimbing.',
                'logbook' => $logbook->fresh(['student', 'dosen']),
            ]);
        }

        return redirect()->back()->with('success', 'Logbook berhasil diperbarui dan dikirim ulang ke Dosen Pembimbing!');
    }

    /**
     * Delete a logbook entry (by Mahasiswa).
     */
    public function destroy(Request $request, Logbook $logbook)
    {
        $user = Auth::user();

        // Ensure only the student owner or dosen can delete
        if ($logbook->user_id !== $user->id && $user->role !== 'dosen') {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus logbook ini.');
        }

        $logbook->delete();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Logbook berhasil dihapus.',
            ]);
        }

        return redirect()->back()->with('success', 'Logbook berhasil dihapus.');
    }

    /**
     * Update logbook status / approval by Dosen Pembimbing.
     */
    public function updateStatus(Request $request, Logbook $logbook)
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:approved,pending,revision'],
            'feedback' => ['required', 'string', 'min:3', 'max:1000'],
        ], [
            'feedback.required' => 'Catatan dosen wajib diisi saat meninjau logbook.',
            'feedback.min' => 'Catatan dosen minimal 3 karakter.',
        ]);

        $now = now();
        $logbook->status = $validated['status'];
        if (array_key_exists('feedback', $validated)) {
            $logbook->feedback = $validated['feedback'];
        }
        $logbook->updated_at = $now;
        $logbook->save();

        $message = match ($logbook->status) {
            'approved' => 'Logbook berhasil disetujui & diverifikasi dengan stempel digital pada '.$now->translatedFormat('d M Y, H:i').' WIB!',
            'revision' => 'Status logbook berhasil diubah menjadi Perlu Revisi dengan catatan arahan bimbingan.',
            default => 'Status logbook berhasil diperbarui pada '.$now->translatedFormat('d M Y, H:i').' WIB.',
        };

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'logbook' => $logbook->fresh(['student', 'dosen']),
            ]);
        }

        return redirect()->back()->with('success', $message);
    }
}
