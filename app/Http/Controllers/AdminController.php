<?php

namespace App\Http\Controllers;

use App\Models\F1Application;
use App\Models\Industri;
use App\Models\PengajuanMagang;
use App\Models\User;
use App\Services\FuzzyScoringService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminController extends Controller
{
    /**
     * Validasi otorisasi ketat (Data Isolation) berdasarkan jurusan Admin yang sedang login.
     */
    private function authorizeJurusan(?User $targetUser): void
    {
        /** @var User|null $admin */
        $admin = Auth::user();

        if (! $admin || ! $targetUser) {
            abort(403, 'Akses ditolak.');
        }

        if ($admin->role === 'admin' && ! $admin->hasSameJurusanAs($targetUser)) {
            abort(403, "Akses ditolak: Admin Jurusan {$admin->effective_jurusan} tidak diizinkan mengakses atau memproses data jurusan {$targetUser->effective_jurusan}.");
        }
    }

    /**
     * Tampilan utama Dashboard Admin Jurusan TIK PNJ (Terisolasi sesuai jurusan Admin).
     */
    public function index(Request $request)
    {
        /** @var User|null $admin */
        $admin = Auth::user();
        $tab = $request->query('tab', 'overview');

        // Statistik Cepat (Terisolasi berdasarkan jurusan Admin)
        $stats = [
            'total_mahasiswa' => User::where('role', 'mahasiswa')->sameJurusan($admin)->count(),
            'total_dosen' => User::where('role', 'dosen')->sameJurusan($admin)->count(),
            'total_industri' => Industri::where('status_verifikasi', 'acc')->count(),
            'surat_pending' => PengajuanMagang::forAdmin($admin)
                ->where(function ($q) {
                    $q->where('status_surat_pengantar', 'pending')
                        ->orWhere(function ($sub) {
                            $sub->whereNotNull('industri_id')->where('status_penempatan', 'pending');
                        });
                })
                ->count(),
            'surat_diterbitkan' => PengajuanMagang::forAdmin($admin)
                ->where('status_surat_pengantar', 'diterbitkan')
                ->count(),
            'industri_pending' => Industri::where('status_verifikasi', 'pending')->count(),
            'f1_pending' => F1Application::forAdmin($admin)
                ->whereIn('status', [
                    F1Application::STATUS_PENDING_ADMIN,
                    F1Application::STATUS_REVISION_REQUESTED,
                    'pending',
                ])
                ->count(),
            'f1_revision' => F1Application::forAdmin($admin)
                ->where('status', F1Application::STATUS_REVISION_REQUESTED)
                ->count(),
        ];

        // 1. Data Mahasiswa (Hanya dari jurusan yang sama dengan Admin)
        $mahasiswas = User::where('role', 'mahasiswa')
            ->sameJurusan($admin)
            ->with([
                'dosen',
                'latestF1Application.dosen',
                'latestF1Application.recommendedDosen',
                'pengajuanMagangAktif.industri',
                'pengajuanMagangAktif.evaluasiF5',
                'pengajuanMagangAktif.evaluasiF6',
                'pengajuanMagangAktif.arsipNilai',
            ])
            ->orderBy('identifier', 'asc')
            ->get();

        // 2. Data Pengajuan Surat Pengantar & Penempatan (Hanya mahasiswa dari jurusan Admin)
        $suratPengantars = PengajuanMagang::forAdmin($admin)
            ->with(['mahasiswa', 'industri', 'dosen'])
            ->orderByRaw("CASE WHEN status_surat_pengantar = 'pending' OR status_penempatan = 'pending' THEN 0 WHEN status_surat_pengantar = 'draft' THEN 1 WHEN status_surat_pengantar = 'diterbitkan' THEN 2 ELSE 3 END")
            ->orderBy('updated_at', 'desc')
            ->get();

        // 3. Data Pengajuan Plotting Dosen Pembimbing Form F1 (Hanya mahasiswa dari jurusan Admin)
        $f1Applications = F1Application::forAdmin($admin)
            ->with(['student', 'dosen', 'recommendedDosen', 'plotter'])
            ->orderByRaw("CASE WHEN status = 'revision_requested' THEN 0 WHEN status = 'pending_admin' OR status = 'pending' THEN 1 WHEN status = 'pending_kps' THEN 2 WHEN status = 'approved' THEN 3 ELSE 4 END")
            ->orderBy('updated_at', 'desc')
            ->get();

        // 4. Data Industri / Perusahaan Mitra
        $industris = Industri::with(['user', 'pengajuanMagangs.mahasiswa'])
            ->orderByRaw("CASE WHEN status_verifikasi = 'pending' THEN 0 WHEN status_verifikasi = 'acc' THEN 1 ELSE 2 END")
            ->orderBy('created_at', 'desc')
            ->get();

        // 5. Daftar Dosen untuk Plotting/Edit Mahasiswa (Hanya dosen dari jurusan yang sama dengan Admin)
        $dosens = User::where('role', 'dosen')
            ->sameJurusan($admin)
            ->withCount('students')
            ->orderBy('name', 'asc')
            ->get();

        // 6. Data Pengguna untuk Reset Password (Terisolasi untuk jurusan Admin + Mitra Industri)
        $usersQuery = User::where(function ($q) use ($admin) {
            if ($admin && $admin->effective_jurusan) {
                $q->where('jurusan', $admin->effective_jurusan)
                    ->orWhere('role', 'industri');
            }
        })->orderBy('name', 'asc');

        if ($search = $request->query('search_user')) {
            $usersQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('identifier', 'like', "%{$search}%");
            });
        }
        $users = $usersQuery->paginate(15, ['*'], 'users_page')->withQueryString();

        return view('dashboard.dashboard-admin', compact(
            'admin',
            'tab',
            'stats',
            'mahasiswas',
            'suratPengantars',
            'f1Applications',
            'industris',
            'dosens',
            'users'
        ));
    }

    /**
     * Fase 2 (Plotting oleh Admin): Admin menentukan dan melakukan plotting dosen pembimbing untuk pengajuan F1 mahasiswa,
     * lalu meneruskannya ke KPS (status menjadi pending_kps).
     */
    public function plotDosenF1(Request $request, F1Application $application): RedirectResponse
    {
        $this->authorizeJurusan($application->student);

        $request->validate([
            'dosen_id' => 'required|exists:users,id',
            'notes' => 'nullable|string|max:1000',
        ], [
            'dosen_id.required' => 'Wajib memilih dosen pembimbing untuk di-plot.',
        ]);

        $dosen = User::where('id', $request->input('dosen_id'))
            ->where('role', 'dosen')
            ->firstOrFail();

        $this->authorizeJurusan($dosen);

        if (! $application->student->hasSameJurusanAs($dosen)) {
            abort(403, 'Dosen pembimbing harus berasal dari jurusan yang sama dengan mahasiswa.');
        }

        // Validasi kuota dosen pembimbing (maks 7 mahasiswa)
        $currentMentoredCount = User::where('role', 'mahasiswa')
            ->where('dosen_id', $dosen->id)
            ->where('id', '!=', $application->student_id)
            ->count();

        if ($currentMentoredCount >= 7) {
            return redirect()->back()->with('error', "Kapasitas kuota bimbingan {$dosen->name} telah penuh (7/7 mahasiswa). Silakan pilih dosen pembimbing lain.");
        }

        /** @var User|null $admin */
        $admin = Auth::user();
        $now = now();
        $adminLabel = $admin ? "{$admin->name} (Admin {$admin->effective_jurusan})" : 'Admin Jurusan';

        $application->update([
            'dosen_id' => $dosen->id,
            'recommended_dosen_id' => $application->recommended_dosen_id ?: $application->dosen_id,
            'plotted_by' => $admin?->id,
            'plotted_at' => $now,
            'status' => F1Application::STATUS_PENDING_KPS,
            'notes' => $request->input('notes') ?: "Di-plot oleh {$adminLabel} ke {$dosen->name} pada {$now->translatedFormat('d M Y, H:i')} WIB. Menunggu persetujuan (Approve) KPS.",
            'updated_at' => $now,
        ]);

        // Sinkronisasi PengajuanMagang (masih berstatus usulan sampai di-approve KPS)
        $pengajuan = PengajuanMagang::where('mahasiswa_id', $application->student_id)->latest()->first();
        if ($pengajuan) {
            $pengajuan->update([
                'dosen_id' => $dosen->id,
                'status_dosen' => 'usulan',
                'updated_at' => $now,
            ]);
        }

        return redirect()->to(route('dashboard.admin', ['tab' => 'plotting']))
            ->with('success', "Plotting berhasil! Mahasiswa {$application->student->name} telah di-plot bersama {$dosen->name} dan diteruskan ke KPS untuk disetujui.");
    }

    /**
     * Fase 2 (Plotting Langsung oleh Admin): Admin memilih mahasiswa dan dosen pembimbing dari jurusan yang sama,
     * lalu meneruskannya ke KPS (status menjadi pending_kps).
     */
    public function plotStudentDosen(Request $request): RedirectResponse
    {
        $request->validate([
            'student_id' => 'required|exists:users,id',
            'dosen_id' => 'required|exists:users,id',
            'company_name' => 'nullable|string|max:255',
            'internship_title' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);

        $student = User::where('id', $request->input('student_id'))
            ->where('role', 'mahasiswa')
            ->firstOrFail();

        $dosen = User::where('id', $request->input('dosen_id'))
            ->where('role', 'dosen')
            ->firstOrFail();

        $this->authorizeJurusan($student);
        $this->authorizeJurusan($dosen);

        // Validasi kuota dosen pembimbing (maks 7 mahasiswa)
        $currentMentoredCount = User::where('role', 'mahasiswa')
            ->where('dosen_id', $dosen->id)
            ->where('id', '!=', $student->id)
            ->count();

        if ($currentMentoredCount >= 7) {
            return redirect()->back()->with('error', "Kapasitas kuota bimbingan {$dosen->name} telah penuh (7/7 mahasiswa). Silakan pilih dosen pembimbing lain.");
        }

        /** @var User|null $admin */
        $admin = Auth::user();
        $now = now();
        $adminLabel = $admin ? "{$admin->name} (Admin {$admin->effective_jurusan})" : 'Admin Jurusan';
        $existingF1 = $student->latestF1Application;

        $application = F1Application::updateOrCreate(
            ['student_id' => $student->id],
            [
                'dosen_id' => $dosen->id,
                'recommended_dosen_id' => $existingF1?->recommended_dosen_id ?? $dosen->id,
                'plotted_by' => $admin?->id,
                'plotted_at' => $now,
                'company_name' => $request->input('company_name') ?: ($existingF1?->company_name ?? 'Instansi Mitra PKL Jurusan TIK'),
                'internship_title' => $request->input('internship_title') ?: ($existingF1?->internship_title ?? 'Praktik Kerja Lapangan Vokasi'),
                'status' => F1Application::STATUS_PENDING_KPS,
                'notes' => $request->input('notes') ?: "Di-plot oleh {$adminLabel} ke {$dosen->name} pada {$now->translatedFormat('d M Y, H:i')} WIB. Menunggu persetujuan (Approve) KPS.",
                'updated_at' => $now,
            ]
        );

        $pengajuan = PengajuanMagang::where('mahasiswa_id', $student->id)->latest()->first();
        if ($pengajuan) {
            $pengajuan->update([
                'dosen_id' => $dosen->id,
                'status_dosen' => 'usulan',
                'judul_magang' => $pengajuan->judul_magang ?: $application->internship_title,
                'updated_at' => $now,
            ]);
        } else {
            PengajuanMagang::create([
                'mahasiswa_id' => $student->id,
                'dosen_id' => $dosen->id,
                'status_dosen' => 'usulan',
                'judul_magang' => $application->internship_title,
                'status_surat_pengantar' => 'draft',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return redirect()->to(route('dashboard.admin', ['tab' => 'plotting']))
            ->with('success', "Mahasiswa {$student->name} berhasil di-plot ke {$dosen->name} dan diteruskan ke KPS untuk disetujui.");
    }

    /**
     * Simpan Mahasiswa Baru secara Manual.
     */
    public function storeMahasiswa(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'identifier' => 'required|string|max:50|unique:users,identifier',
            'email' => 'required|email|max:255|unique:users,email',
            'prodi' => 'required|string|max:100',
            'kelas' => 'required|string|max:30',
            'angkatan' => 'required|string|max:10',
            'jurusan' => 'nullable|string|max:20',
            'phone' => 'required|string|max:25',
        ]);

        /** @var User|null $admin */
        $admin = Auth::user();
        $resolvedJurusan = User::resolveJurusanCode($request->input('jurusan'), $request->input('prodi'));

        if ($admin && $admin->role === 'admin' && $resolvedJurusan && $resolvedJurusan !== $admin->effective_jurusan) {
            abort(403, "Akses ditolak: Admin Jurusan {$admin->effective_jurusan} hanya dapat mendaftarkan mahasiswa jurusan {$admin->effective_jurusan}.");
        }

        $defaultPassword = 'password123';

        User::create([
            'name' => $request->name,
            'identifier' => $request->identifier,
            'email' => $request->email,
            'prodi' => $request->prodi,
            'jurusan' => $resolvedJurusan ?? ($admin?->effective_jurusan ?? 'TI'),
            'kelas' => strtoupper(trim((string) $request->kelas)),
            'angkatan' => trim((string) $request->angkatan),
            'phone' => $request->phone,
            'role' => 'mahasiswa',
            'password' => Hash::make($defaultPassword),
        ]);

        return redirect()->to(route('dashboard.admin', ['tab' => 'mahasiswa']))
            ->with('success', "Mahasiswa {$request->name} (NIM: {$request->identifier}) berhasil didaftarkan! Password default: {$defaultPassword}");
    }

    /**
     * Simpan Dosen Pembimbing Baru untuk Prodi yang dipegang Admin.
     */
    public function storeDosen(Request $request): RedirectResponse
    {
        /** @var User|null $admin */
        $admin = Auth::user();

        if (! $admin || ! in_array($admin->role, ['admin', 'kps'], true)) {
            abort(403, 'Akses ditolak.');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'identifier' => 'required|string|max:50|unique:users,identifier',
            'email' => 'required|email|max:255|unique:users,email',
            'prodi' => 'required|string|max:100',
            'jurusan' => 'nullable|string|max:20',
            'phone' => 'required|string|max:25',
        ]);

        $resolvedJurusan = User::resolveJurusanCode($request->input('jurusan'), $request->input('prodi'));

        if ($admin->role === 'admin' && $resolvedJurusan && $resolvedJurusan !== $admin->effective_jurusan) {
            abort(403, "Akses ditolak: Admin Prodi {$admin->effective_jurusan} hanya dapat mendaftarkan dosen untuk prodi {$admin->effective_jurusan}.");
        }

        $targetJurusan = $admin->role === 'admin'
            ? ($admin->effective_jurusan ?? 'TI')
            : ($resolvedJurusan ?? $admin->effective_jurusan ?? 'TI');

        $defaultPassword = 'password123';

        User::create([
            'name' => trim((string) $request->name),
            'identifier' => trim((string) $request->identifier),
            'email' => trim((string) $request->email),
            'prodi' => $request->prodi,
            'jurusan' => $targetJurusan,
            'phone' => trim((string) $request->phone),
            'role' => 'dosen',
            'password' => Hash::make($defaultPassword),
        ]);

        return redirect()->to(route('dashboard.admin', ['tab' => 'dosen']))
            ->with('success', "Dosen {$request->name} (NIP: {$request->identifier}) berhasil ditambahkan! Password default: {$defaultPassword}");
    }

    /**
     * Perbarui Data Dosen Pembimbing (Terisolasi sesuai Prodi Admin).
     */
    public function updateDosen(Request $request, User $dosen): RedirectResponse
    {
        if ($dosen->role !== 'dosen') {
            abort(404);
        }

        $this->authorizeJurusan($dosen);

        $request->validate([
            'name' => 'required|string|max:255',
            'identifier' => 'required|string|max:50|unique:users,identifier,'.$dosen->id,
            'email' => 'required|email|max:255|unique:users,email,'.$dosen->id,
            'prodi' => 'required|string|max:100',
            'phone' => 'required|string|max:25',
        ]);

        /** @var User|null $admin */
        $admin = Auth::user();
        $resolvedJurusan = User::resolveJurusanCode(null, $request->input('prodi'));

        if ($admin && $admin->role === 'admin' && $resolvedJurusan && $resolvedJurusan !== $admin->effective_jurusan) {
            abort(403, "Akses ditolak: Admin Prodi {$admin->effective_jurusan} tidak dapat memindahkan dosen ke prodi lain.");
        }

        $dosen->update([
            'name' => trim((string) $request->name),
            'identifier' => trim((string) $request->identifier),
            'email' => trim((string) $request->email),
            'prodi' => $request->prodi,
            'jurusan' => $resolvedJurusan ?? $dosen->jurusan,
            'phone' => trim((string) $request->phone),
        ]);

        return redirect()->to(route('dashboard.admin', ['tab' => 'dosen']))
            ->with('success', "Data dosen {$dosen->name} berhasil diperbarui.");
    }

    /**
     * Hapus Akun Dosen Pembimbing (Terisolasi sesuai Prodi Admin).
     */
    public function destroyDosen(User $dosen): RedirectResponse
    {
        if ($dosen->role !== 'dosen') {
            abort(404);
        }

        $this->authorizeJurusan($dosen);

        $nama = $dosen->name;
        $nip = $dosen->identifier;

        User::where('dosen_id', $dosen->id)->update(['dosen_id' => null]);
        PengajuanMagang::where('dosen_id', $dosen->id)->update([
            'dosen_id' => null,
            'status_dosen' => 'pending',
        ]);

        $dosen->delete();

        return redirect()->to(route('dashboard.admin', ['tab' => 'dosen']))
            ->with('info', "Akun dosen {$nama} (NIP: {$nip}) telah dihapus.");
    }

    /**
     * Import Data Mahasiswa via Skema File CSV / Excel Text.
     */
    public function importMahasiswa(Request $request)
    {
        $request->validate([
            'file_mahasiswa' => 'required|file|max:5120',
        ]);

        $file = $request->file('file_mahasiswa');
        $content = file_get_contents($file->getRealPath());

        $lines = preg_split('/\r\n|\r|\n/', trim($content));
        $importedCount = 0;
        $skippedCount = 0;

        /** @var User|null $admin */
        $admin = Auth::user();

        foreach ($lines as $index => $line) {
            if ($index === 0 && (str_contains(strtolower($line), 'nim') || str_contains(strtolower($line), 'nama'))) {
                // Header line, skip
                continue;
            }

            $cols = str_getcsv($line, ',');
            if (count($cols) < 2) {
                // Coba pemisah semicolon (;)
                $cols = str_getcsv($line, ';');
            }

            if (count($cols) >= 3) {
                $nim = trim($cols[0] ?? '');
                $nama = trim($cols[1] ?? '');
                $email = trim($cols[2] ?? '');
                $prodi = trim($cols[3] ?? 'Teknik Informatika (D4)');
                $phone = trim($cols[4] ?? '');
                $kelas = trim($cols[5] ?? '');
                $angkatan = trim($cols[6] ?? '2023');

                if (! empty($nim) && ! empty($nama)) {
                    $emailVal = ! empty($email) ? $email : "{$nim}@stu.pnj.ac.id";
                    $resolvedJurusan = $admin?->effective_jurusan ?? User::resolveJurusanCode(null, $prodi) ?? 'TI';

                    $existing = User::where('identifier', $nim)->orWhere('email', $emailVal)->first();
                    if (! $existing) {
                        User::create([
                            'name' => $nama,
                            'identifier' => $nim,
                            'email' => $emailVal,
                            'prodi' => $prodi,
                            'jurusan' => $resolvedJurusan,
                            'kelas' => $kelas !== '' ? strtoupper($kelas) : "{$resolvedJurusan}-6A",
                            'angkatan' => $angkatan !== '' ? $angkatan : '2023',
                            'phone' => $phone,
                            'role' => 'mahasiswa',
                            'password' => Hash::make('password123'),
                        ]);
                        $importedCount++;
                    } else {
                        $skippedCount++;
                    }
                }
            }
        }

        return redirect()->to(route('dashboard.admin', ['tab' => 'mahasiswa']))
            ->with('success', "Proses import selesai. Berhasil menambahkan {$importedCount} mahasiswa baru (Dilewati: {$skippedCount} karena duplikasi).");
    }

    /**
     * Verifikasi Pengajuan Tempat PKL Mahasiswa & Terbitkan Surat Pengantar Ber-KOP Resmi.
     */
    public function terbitkanSuratPengantar(Request $request, PengajuanMagang $pengajuan)
    {
        $this->authorizeJurusan($pengajuan->mahasiswa);

        $nomorSurat = $pengajuan->nomor_surat_pengantar ?: 'B/'.str_pad($pengajuan->id, 3, '0', STR_PAD_LEFT).'/PL3.TIK/PKL/'.date('Y');

        $pengajuan->update([
            'status_surat_pengantar' => 'diterbitkan',
            'status_penempatan' => $pengajuan->industri_id ? 'acc' : $pengajuan->status_penempatan,
            'nomor_surat_pengantar' => $nomorSurat,
            'catatan_penolakan' => null,
            'updated_at' => now(),
        ]);

        // Jika perusahaan yang diajukan mahasiswa masih berstatus pending, otomatis sahkan & buat 1 akun DUDI
        $extraDudiMsg = '';
        if ($pengajuan->industri && $pengajuan->industri->status_verifikasi !== 'acc') {
            $dudiInfo = $this->activateIndustriAndCreateAccount($pengajuan->industri);
            if ($dudiInfo) {
                $extraDudiMsg = " Mitra industri \"{$pengajuan->industri->nama_perusahaan}\" turut disahkan (Akun DUDI: {$dudiInfo['email']} | Password: {$dudiInfo['password']}).";
            }
        }

        return redirect()->to(route('dashboard.admin', ['tab' => 'surat']))
            ->with('success', "Pengajuan tempat PKL & Surat Pengantar untuk {$pengajuan->mahasiswa->name} berhasil di-Accept (Nomor: {$nomorSurat})!{$extraDudiMsg}");
    }

    /**
     * Tolak Permintaan Surat Pengantar PKL atau Pengajuan Perusahaan.
     */
    public function tolakSuratPengantar(Request $request, PengajuanMagang $pengajuan)
    {
        $this->authorizeJurusan($pengajuan->mahasiswa);

        $request->validate([
            'catatan_penolakan' => 'required|string|max:1000',
        ]);

        if ($pengajuan->status_surat_pengantar === 'diterbitkan' && $pengajuan->industri && $pengajuan->status_verifikasi_efektif === 'pending') {
            if ($pengajuan->industri->status_verifikasi === 'pending') {
                $pengajuan->industri->update([
                    'status_verifikasi' => 'reject',
                    'catatan_admin' => $request->catatan_penolakan,
                    'updated_at' => now(),
                ]);
            }

            $pengajuan->update([
                'status_penempatan' => 'reject',
                'catatan_penolakan' => $request->catatan_penolakan,
                'updated_at' => now(),
            ]);

            return redirect()->to(route('dashboard.admin', ['tab' => 'surat']))
                ->with('info', "Pengajuan perusahaan {$pengajuan->mahasiswa->name} ditolak dengan alasan: {$request->catatan_penolakan}");
        }

        $pengajuan->update([
            'status_surat_pengantar' => 'ditolak',
            'catatan_penolakan' => $request->catatan_penolakan,
            'updated_at' => now(),
        ]);

        return redirect()->to(route('dashboard.admin', ['tab' => 'surat']))
            ->with('info', "Pengajuan Surat Pengantar {$pengajuan->mahasiswa->name} ditolak dengan alasan: {$request->catatan_penolakan}");
    }

    /**
     * Admin mendaftarkan Mitra Industri Resmi secara langsung beserta 1 Akun Penanggung Jawab (DUDI).
     */
    public function storeIndustri(Request $request)
    {
        $request->validate([
            'nama_perusahaan' => 'required|string|max:255',
            'bidang_usaha' => 'required|string|max:150',
            'kota' => 'required|string|max:100',
            'alamat' => 'required|string|max:500',
            'kontak_person' => 'required|string|max:150',
            'email_pj' => 'required|email|max:150',
            'telepon' => 'required|string|max:50',
        ]);

        $industri = Industri::create([
            'nama_perusahaan' => trim($request->nama_perusahaan),
            'bidang_usaha' => $request->bidang_usaha,
            'kota' => $request->kota ?: 'Jakarta',
            'alamat' => $request->alamat,
            'kontak_person' => $request->kontak_person,
            'email_pj' => $request->email_pj,
            'telepon' => $request->telepon,
            'status_verifikasi' => 'pending',
            'catatan_admin' => 'Didaftarkan langsung oleh Admin Jurusan TIK.',
        ]);

        return $this->accIndustri($request, $industri);
    }

    /**
     * Verifikasi & ACC Industri Baru (Oleh Admin) + Auto Generate 1 Akun Penanggung Jawab Industri (DUDI).
     */
    public function accIndustri(Request $request, Industri $industri)
    {
        // Jika Admin mengoreksi / melengkapi data perusahaan saat verifikasi, simpan pembaruannya terlebih dahulu
        $industri->update([
            'nama_perusahaan' => $request->filled('nama_perusahaan') ? trim((string) $request->nama_perusahaan) : $industri->nama_perusahaan,
            'bidang_usaha' => $request->filled('bidang_usaha') ? $request->bidang_usaha : $industri->bidang_usaha,
            'kota' => $request->filled('kota') ? $request->kota : $industri->kota,
            'alamat' => $request->filled('alamat') ? $request->alamat : $industri->alamat,
            'kontak_person' => $request->filled('kontak_person') ? $request->kontak_person : $industri->kontak_person,
            'email_pj' => $request->filled('email_pj') ? $request->email_pj : $industri->email_pj,
            'telepon' => $request->filled('telepon') ? $request->telepon : $industri->telepon,
        ]);

        $dudiInfo = $this->activateIndustriAndCreateAccount($industri);

        // Setujui juga pengajuan magang mahasiswa yang menunggu pada industri ini
        $pendingPengajuans = PengajuanMagang::where('industri_id', $industri->id)
            ->where(function ($q) {
                $q->where('status_surat_pengantar', 'pending')
                    ->orWhere('status_penempatan', 'pending');
            })
            ->get();

        foreach ($pendingPengajuans as $pm) {
            $nomorSurat = $pm->nomor_surat_pengantar ?: 'B/'.str_pad($pm->id, 3, '0', STR_PAD_LEFT).'/PL3.TIK/PKL/'.date('Y');
            $pm->update([
                'status_surat_pengantar' => 'diterbitkan',
                'status_penempatan' => 'acc',
                'nomor_surat_pengantar' => $nomorSurat,
                'catatan_penolakan' => null,
            ]);
        }

        if ($dudiInfo) {
            $msg = "Industri \"{$industri->nama_perusahaan}\" berhasil di-Accept! 1 Akun Penanggung Jawab Industri telah dibuat otomatis: Email: [{$dudiInfo['email']}], ID: [{$dudiInfo['identifier']}], Password Sementara: [{$dudiInfo['password']}].";
        } else {
            $msg = "Industri \"{$industri->nama_perusahaan}\" berhasil di-Accept dan disetujui!";
        }

        $redirectTab = $request->input('redirect_tab', 'industri');

        return redirect()->to(route('dashboard.admin', ['tab' => $redirectTab]))
            ->with('success', $msg);
    }

    /**
     * Helper internal untuk mengaktifkan status verifikasi industri & men-generate 1 akun DUDI jika belum ada.
     *
     * @return array{email: string, identifier: string, password: string}|null
     */
    private function activateIndustriAndCreateAccount(Industri $industri): ?array
    {
        $user = $industri->user;
        $generatedPassword = 'password123';

        if (! $user) {
            $slug = Str::slug($industri->nama_perusahaan, '.');
            $email = $industri->email_pj ?: "pembimbing.{$slug}@mitra.pnj.ac.id";

            $counter = 1;
            while (User::where('email', $email)->exists()) {
                $email = "pembimbing.{$slug}{$counter}@mitra.pnj.ac.id";
                $counter++;
            }

            $user = User::create([
                'name' => $industri->kontak_person ?: 'Penanggung Jawab '.$industri->nama_perusahaan,
                'email' => $email,
                'identifier' => 'DUDI-'.str_pad($industri->id, 4, '0', STR_PAD_LEFT),
                'role' => 'industri',
                'prodi' => 'Mitra Industri PKL',
                'phone' => $industri->telepon,
                'password' => Hash::make($generatedPassword),
            ]);

            $industri->update([
                'user_id' => $user->id,
                'status_verifikasi' => 'acc',
                'catatan_admin' => "Telah diverifikasi oleh Admin Jurusan TIK. Akun DUDI: {$user->email} (ID: {$user->identifier}).",
            ]);

            try {
                Mail::raw(
                    "Yth. {$user->name} ({$industri->nama_perusahaan}),\n\n".
                    "Pendaftaran instansi Anda sebagai Mitra Industri PKL Jurusan TIK Politeknik Negeri Jakarta telah diverifikasi.\n".
                    "Berikut adalah kredensial akses Portal Pembimbing Industri (DUDI) SIM-PKL:\n".
                    "- Email / ID Login: {$user->email} / {$user->identifier}\n".
                    "- Kata Sandi Sementara: {$generatedPassword}\n\n".
                    'Terima kasih atas kerja sama Anda.',
                    function ($message) use ($user, $industri) {
                        $message->to($user->email)
                            ->subject("Akses Akun Pembimbing Industri SIM-PKL JTIK PNJ - {$industri->nama_perusahaan}");
                    }
                );
            } catch (\Throwable $e) {
                // Abaikan kegagalan koneksi SMTP pada environment lokal
            }

            return [
                'email' => $user->email,
                'identifier' => $user->identifier,
                'password' => $generatedPassword,
            ];
        }

        $industri->update([
            'status_verifikasi' => 'acc',
            'catatan_admin' => 'Telah diverifikasi dan disahkan oleh Admin Jurusan TIK.',
        ]);

        return null;
    }

    /**
     * Forward Pengajuan Mahasiswa ke Industri Terdaftar (PRD 5.2).
     */
    public function forwardPengajuan(Request $request, PengajuanMagang $pengajuan)
    {
        $this->authorizeJurusan($pengajuan->mahasiswa);

        $request->validate([
            'industri_id' => 'required|exists:industris,id',
        ]);

        $oldIndustriId = $pengajuan->industri_id;
        $industri = Industri::findOrFail($request->industri_id);

        $pengajuan->update([
            'industri_id' => $industri->id,
            'status_penempatan' => 'acc',
            'updated_at' => now(),
        ]);

        // Jika industri sebelumnya masih pending dan tidak memiliki pengajuan mahasiswa lain, bersihkan entri duplikat pending
        if ($oldIndustriId && (int) $oldIndustriId !== (int) $industri->id) {
            $oldIndustri = Industri::find($oldIndustriId);
            if ($oldIndustri && $oldIndustri->status_verifikasi === 'pending' && $oldIndustri->pengajuanMagangs()->count() === 0 && ! $oldIndustri->user_id) {
                $oldIndustri->delete();
            }
        }

        $redirectTab = $request->input('redirect_tab', 'surat');

        return redirect()->to(route('dashboard.admin', ['tab' => $redirectTab]))
            ->with('success', "Penugasan magang mahasiswa {$pengajuan->mahasiswa->name} berhasil diteruskan (forward) ke akun mitra industri terdaftar: {$industri->nama_perusahaan}.");
    }

    /**
     * Manual Reset Password Pengguna (PRD 11.1 - Keamanan & Reset Mandiri Ditiadakan).
     */
    public function resetPassword(Request $request, User $user)
    {
        if (in_array($user->role, ['mahasiswa', 'dosen', 'admin', 'kps'], true)) {
            $this->authorizeJurusan($user);
        }

        $newPassword = $request->input('new_password', 'password123');

        $user->update([
            'password' => Hash::make($newPassword),
        ]);

        return redirect()->back()
            ->with('success', "Kata sandi pengguna {$user->name} ({$user->email}) berhasil di-reset menjadi: \"{$newPassword}\".");
    }

    /**
     * Tolak Verifikasi Pendaftaran Industri / Perusahaan Mitra.
     */
    public function rejectIndustri(Request $request, Industri $industri)
    {
        $request->validate([
            'catatan_admin' => 'required|string|max:1000',
        ], [
            'catatan_admin.required' => 'Wajib memberikan catatan/alasan penolakan mitra industri.',
        ]);

        $industri->update([
            'status_verifikasi' => 'reject',
            'catatan_admin' => $request->catatan_admin,
            'updated_at' => now(),
        ]);

        // Tandai pengajuan mahasiswa terkait sebagai ditolak agar form mahasiswa terbuka kembali untuk perbaikan
        PengajuanMagang::where('industri_id', $industri->id)
            ->where('status_surat_pengantar', 'pending')
            ->update([
                'status_surat_pengantar' => 'ditolak',
                'status_penempatan' => 'reject',
                'catatan_penolakan' => 'Usulan perusahaan ditolak Admin: '.$request->catatan_admin,
            ]);

        PengajuanMagang::where('industri_id', $industri->id)
            ->where('status_surat_pengantar', 'diterbitkan')
            ->update([
                'status_penempatan' => 'reject',
                'catatan_penolakan' => 'Usulan perusahaan ditolak Admin: '.$request->catatan_admin,
            ]);

        return redirect()->to(route('dashboard.admin', ['tab' => 'industri']))
            ->with('info', "Usulan Industri \"{$industri->nama_perusahaan}\" ditolak dengan alasan: {$request->catatan_admin}");
    }

    /**
     * Reset Status Pengajuan Mahasiswa ke Draft Request jika Ditolak Perusahaan (PRD 11.3).
     */
    public function resetPengajuanToDraft(Request $request, PengajuanMagang $pengajuan)
    {
        $this->authorizeJurusan($pengajuan->mahasiswa);

        $request->validate([
            'catatan_penolakan' => 'required|string|max:1000',
        ], [
            'catatan_penolakan.required' => 'Alasan / keterangan pengembalian ke Draft wajib diisi.',
        ]);

        $catatan = trim((string) $request->input('catatan_penolakan'));

        $pengajuan->update([
            'status_surat_pengantar' => 'draft',
            'status_penempatan' => null,
            'nomor_surat_pengantar' => null,
            'catatan_penolakan' => $catatan,
            'updated_at' => now(),
        ]);

        return redirect()->to(route('dashboard.admin', ['tab' => 'surat']))
            ->with('info', "Status pengajuan magang {$pengajuan->mahasiswa->name} berhasil dikembalikan ke Draft Request per PRD 11.3.");
    }

    /**
     * Full Control Admin: Edit Data Mahasiswa, Dosen Pembimbing, Tempat PKL, & Status Pengajuan.
     */
    public function updateMahasiswa(Request $request, User $mahasiswa)
    {
        $this->authorizeJurusan($mahasiswa);

        $request->validate([
            'name' => 'required|string|max:255',
            'identifier' => 'required|string|max:50|unique:users,identifier,'.$mahasiswa->id,
            'email' => 'required|email|max:255|unique:users,email,'.$mahasiswa->id,
            'prodi' => 'required|string|max:100',
            'kelas' => 'required|string|max:30',
            'angkatan' => 'required|string|max:10',
            'phone' => 'required|string|max:25',
            'dosen_id' => 'nullable|exists:users,id',
            'industri_id' => 'nullable|exists:industris,id',
            'periode_magang' => 'nullable|string|max:50',
            'posisi_magang' => 'nullable|string|max:150',
            'status_surat_pengantar' => 'nullable|in:draft,pending,diterbitkan,ditolak',
            'status_dosen' => 'nullable|in:pending,usulan,acc_kps',
            'tanggal_mulai' => 'nullable|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_mulai',
        ]);

        $dosenId = $request->filled('dosen_id') ? (int) $request->dosen_id : null;

        if ($dosenId) {
            $dosen = User::findOrFail($dosenId);
            $this->authorizeJurusan($dosen);
        }

        $mahasiswa->update([
            'name' => $request->name,
            'identifier' => $request->identifier,
            'email' => $request->email,
            'prodi' => $request->prodi,
            'kelas' => strtoupper(trim((string) $request->kelas)),
            'angkatan' => trim((string) $request->angkatan),
            'phone' => $request->phone,
            'dosen_id' => $dosenId,
        ]);

        $pengajuan = PengajuanMagang::where('mahasiswa_id', $mahasiswa->id)->latest()->first();

        if ($request->filled('industri_id')) {
            $statusSurat = $request->input('status_surat_pengantar', $pengajuan?->status_surat_pengantar ?? 'pending');
            $statusDosen = $request->input('status_dosen', $dosenId ? 'acc_kps' : 'pending');

            $pengajuan = PengajuanMagang::updateOrCreate(
                ['mahasiswa_id' => $mahasiswa->id],
                [
                    'industri_id' => (int) $request->industri_id,
                    'dosen_id' => $dosenId,
                    'posisi_magang' => $request->posisi_magang ?: ($pengajuan?->posisi_magang ?: 'Software Engineer Intern'),
                    'periode_magang' => $request->periode_magang ?: ($pengajuan?->periode_magang ?: PengajuanMagang::DEFAULT_PERIODE),
                    'tanggal_mulai' => $request->tanggal_mulai ?: $pengajuan?->tanggal_mulai,
                    'tanggal_selesai' => $request->tanggal_selesai ?: $pengajuan?->tanggal_selesai,
                    'status_surat_pengantar' => $statusSurat,
                    'status_penempatan' => $statusSurat === 'diterbitkan' ? 'acc' : ($pengajuan?->status_penempatan ?? 'pending'),
                    'status_dosen' => $statusDosen,
                ]
            );

            if ($statusSurat === 'diterbitkan' && ! $pengajuan->nomor_surat_pengantar) {
                $pengajuan->update([
                    'nomor_surat_pengantar' => 'B/'.str_pad($pengajuan->id, 3, '0', STR_PAD_LEFT).'/PL3.TIK/PKL/'.date('Y'),
                ]);
            }
        } elseif ($pengajuan) {
            $statusSurat = $request->input('status_surat_pengantar', $pengajuan->status_surat_pengantar);
            $statusDosen = $request->input('status_dosen', $dosenId ? 'acc_kps' : $pengajuan->status_dosen);

            $nomorSurat = $pengajuan->nomor_surat_pengantar;
            if ($statusSurat === 'diterbitkan' && ! $nomorSurat) {
                $nomorSurat = 'B/'.str_pad($pengajuan->id, 3, '0', STR_PAD_LEFT).'/PL3.TIK/PKL/'.date('Y');
            }

            $pengajuan->update([
                'dosen_id' => $dosenId,
                'posisi_magang' => $request->filled('posisi_magang') ? $request->posisi_magang : $pengajuan->posisi_magang,
                'periode_magang' => $request->filled('periode_magang') ? $request->periode_magang : $pengajuan->periode_magang,
                'tanggal_mulai' => $request->filled('tanggal_mulai') ? $request->tanggal_mulai : $pengajuan->tanggal_mulai,
                'tanggal_selesai' => $request->filled('tanggal_selesai') ? $request->tanggal_selesai : $pengajuan->tanggal_selesai,
                'status_surat_pengantar' => $statusSurat,
                'status_dosen' => $statusDosen,
                'nomor_surat_pengantar' => $nomorSurat,
            ]);
        }

        if ($dosenId) {
            F1Application::updateOrCreate(
                ['student_id' => $mahasiswa->id],
                [
                    'dosen_id' => $dosenId,
                    'company_name' => $pengajuan?->industri?->nama_perusahaan ?? 'Instansi Mitra PKL Jurusan TIK',
                    'internship_title' => $pengajuan?->judul_magang ?? ($pengajuan?->posisi_magang ?? 'Praktik Kerja Lapangan Vokasi'),
                    'status' => 'approved',
                    'approved_at' => now(),
                    'notes' => 'Ditetapkan langsung oleh Admin Jurusan TIK.',
                ]
            );
        } else {
            F1Application::where('student_id', $mahasiswa->id)->delete();
        }

        $redirectTab = $request->input('redirect_tab', 'mahasiswa');

        return redirect()->to(route('dashboard.admin', ['tab' => $redirectTab]))
            ->with('success', "Data dan status PKL mahasiswa {$mahasiswa->name} (NIM: {$mahasiswa->identifier}) berhasil diperbarui oleh Admin!");
    }

    /**
     * Full Control Admin: Hapus Tempat PKL / Pengajuan Magang Mahasiswa.
     */
    public function destroyTempatPkl(Request $request, User $mahasiswa)
    {
        $this->authorizeJurusan($mahasiswa);

        $pengajuans = PengajuanMagang::where('mahasiswa_id', $mahasiswa->id)->with('industri')->get();

        foreach ($pengajuans as $pengajuan) {
            $oldIndustri = $pengajuan->industri;
            $pengajuan->delete();

            // Jika perusahaan adalah usulan pending/reject yang belum punya akun DUDI dan tidak dipakai mahasiswa lain, ikut bersihkan
            if ($oldIndustri && $oldIndustri->status_verifikasi !== 'acc' && ! $oldIndustri->user_id && $oldIndustri->pengajuanMagangs()->count() === 0) {
                $oldIndustri->delete();
            }
        }

        $redirectTab = $request->input('redirect_tab', 'mahasiswa');

        return redirect()->to(route('dashboard.admin', ['tab' => $redirectTab]))
            ->with('info', "Tempat PKL untuk mahasiswa {$mahasiswa->name} berhasil dihapus. Status penempatan mahasiswa telah di-reset sehingga dapat menginput tempat PKL baru.");
    }

    /**
     * Full Control Admin: Hapus Akun Mahasiswa.
     */
    public function destroyMahasiswa(Request $request, User $mahasiswa)
    {
        $this->authorizeJurusan($mahasiswa);

        $nama = $mahasiswa->name;
        $nim = $mahasiswa->identifier;

        $this->destroyTempatPkl($request, $mahasiswa);
        $mahasiswa->delete();

        return redirect()->to(route('dashboard.admin', ['tab' => 'mahasiswa']))
            ->with('info', "Data akun mahasiswa {$nama} (NIM: {$nim}) telah dihapus dari sistem.");
    }

    /**
     * Full Control Admin: Edit Data & Status Verifikasi Perusahaan Mitra.
     */
    public function updateIndustri(Request $request, Industri $industri)
    {
        $request->validate([
            'nama_perusahaan' => 'required|string|max:255',
            'bidang_usaha' => 'required|string|max:150',
            'kota' => 'required|string|max:100',
            'alamat' => 'required|string|max:500',
            'kontak_person' => 'required|string|max:150',
            'email_pj' => 'required|email|max:150',
            'telepon' => 'required|string|max:50',
            'status_verifikasi' => 'required|in:pending,acc,reject',
        ]);

        $industri->update([
            'nama_perusahaan' => trim($request->nama_perusahaan),
            'bidang_usaha' => $request->bidang_usaha,
            'kota' => $request->kota,
            'alamat' => $request->alamat,
            'kontak_person' => $request->kontak_person,
            'email_pj' => $request->email_pj,
            'telepon' => $request->telepon,
            'status_verifikasi' => $request->status_verifikasi,
        ]);

        if ($request->status_verifikasi === 'acc' && ! $industri->user_id) {
            $this->activateIndustriAndCreateAccount($industri);
        }

        return redirect()->to(route('dashboard.admin', ['tab' => 'industri']))
            ->with('success', "Data perusahaan \"{$industri->nama_perusahaan}\" berhasil diperbarui!");
    }

    /**
     * Full Control Admin: Hapus Perusahaan Mitra & Lepaskan Penempatan Terkait.
     */
    public function destroyIndustri(Request $request, Industri $industri)
    {
        $nama = $industri->nama_perusahaan;

        // Hapus pengajuan tempat PKL yang mengarah ke industri ini agar mahasiswa terkait bisa menginput ulang
        PengajuanMagang::where('industri_id', $industri->id)->delete();

        $industri->delete();

        return redirect()->to(route('dashboard.admin', ['tab' => 'industri']))
            ->with('info', "Data perusahaan \"{$nama}\" beserta penempatan PKL terkait berhasil dihapus.");
    }

    /**
     * Halaman Cetak / Export PDF Daftar Mahasiswa PKL per Prodi lengkap dengan Nilai & Grade.
     * Terisolasi ketat sesuai Prodi Admin yang sedang login (TI / TMJ / TMD / RKS).
     */
    public function cetakDaftarMahasiswaNilai(Request $request): View
    {
        /** @var User|null $actor */
        $actor = Auth::user();

        if (! $actor || ! in_array($actor->role, ['admin', 'kps'], true)) {
            abort(403, 'Halaman cetak daftar mahasiswa & nilai per prodi hanya dapat diakses oleh Admin Prodi atau KPS.');
        }

        // Admin dikunci ketat ke Prodi/Jurusan miliknya; KPS dapat memilih prodi via query string.
        $requestedProdi = strtoupper(trim((string) $request->query('prodi', '')));
        if ($actor->role === 'admin') {
            $prodiCode = $actor->effective_jurusan ?? 'TI';
        } else {
            $prodiCode = in_array($requestedProdi, User::JURUSAN_LIST, true)
                ? $requestedProdi
                : ($actor->effective_jurusan ?? 'TI');
        }

        $prodiLabel = User::PRODI_LABELS[$prodiCode] ?? $prodiCode;

        $filters = [
            'prodi' => $prodiCode,
            'periode' => (string) $request->query('periode', ''),
            'kelas' => (string) $request->query('kelas', ''),
            'angkatan' => (string) $request->query('angkatan', ''),
            'status_nilai' => in_array($request->query('status_nilai'), ['sudah_dinilai', 'belum_dinilai'], true)
                ? (string) $request->query('status_nilai')
                : '',
        ];

        $allStudents = User::where('role', 'mahasiswa')
            ->where('jurusan', $prodiCode)
            ->with([
                'dosen',
                'pengajuanMagangAktif.industri',
                'pengajuanMagangAktif.dosen',
                'pengajuanMagangAktif.evaluasiF5',
                'pengajuanMagangAktif.evaluasiF6',
                'pengajuanMagangAktif.arsipNilai',
            ])
            ->orderBy('kelas', 'asc')
            ->orderBy('identifier', 'asc')
            ->get();

        $allRows = $allStudents->map(function (User $student) use ($prodiLabel): array {
            $pengajuan = $student->pengajuanMagangAktif;
            $arsip = $pengajuan?->arsipNilai;
            $f5 = $pengajuan?->evaluasiF5;
            $f6 = $pengajuan?->evaluasiF6;

            $nilaiF5 = $f5?->rata_rata_f5 ?? $arsip?->total_f5;
            $nilaiF6 = $f6?->rata_rata_f6 ?? $arsip?->total_f6;
            $nilaiAkhir = $pengajuan?->fuzzy_percentage
                ?? $pengajuan?->fuzzy_score_num
                ?? $arsip?->fuzzy_score_num;

            $grade = $pengajuan?->grade ?? $arsip?->grade_akhir;
            if ($grade === null && $nilaiAkhir !== null) {
                $grade = FuzzyScoringService::resolveGrade((float) $nilaiAkhir);
            }

            $isGraded = $nilaiAkhir !== null || $grade !== null;
            $isLulus = $grade !== null && ! in_array($grade, ['D', 'E'], true);

            return [
                'student' => $student,
                'nim' => $student->identifier ?: '-',
                'name' => $student->name,
                'kelas' => $student->kelas ?: '-',
                'angkatan' => $student->angkatan ?: '-',
                'prodi' => $student->prodi ?: $prodiLabel,
                'periode_magang' => $pengajuan?->periode_magang ?? $arsip?->periode_magang ?? '-',
                'nama_perusahaan' => $pengajuan?->nama_perusahaan ?? $arsip?->nama_perusahaan ?? '-',
                'nama_dosen' => $student->dosen?->name ?? $pengajuan?->dosen?->name ?? $arsip?->nama_dosen ?? '-',
                'nilai_f5' => $nilaiF5 !== null ? round((float) $nilaiF5, 1) : null,
                'nilai_f6' => $nilaiF6 !== null ? round((float) $nilaiF6, 1) : null,
                'nilai_akhir' => $nilaiAkhir !== null ? round((float) $nilaiAkhir, 1) : null,
                'nilai_akhir_label' => $pengajuan?->nilai_akhir_fuzzy ?? $arsip?->nilai_akhir_fuzzy,
                'grade' => $grade,
                'is_graded' => $isGraded,
                'is_lulus' => $isLulus,
                'status_kelulusan' => ! $isGraded ? 'Belum Dinilai' : ($isLulus ? 'Lulus' : 'Tidak Lulus'),
            ];
        });

        $periodeOptions = collect(PengajuanMagang::PERIODE_LIST)
            ->merge($allRows->pluck('periode_magang')->filter(fn (string $v): bool => $v !== '-'))
            ->unique()
            ->values();

        $kelasOptions = $allRows
            ->pluck('kelas')
            ->filter(fn (string $v): bool => $v !== '-')
            ->unique()
            ->sort()
            ->values();

        $angkatanOptions = $allRows
            ->pluck('angkatan')
            ->filter(fn (string $v): bool => $v !== '-')
            ->unique()
            ->sortDesc()
            ->values();

        $rows = $allRows
            ->when($filters['periode'] !== '', fn ($c) => $c->where('periode_magang', $filters['periode']))
            ->when($filters['kelas'] !== '', fn ($c) => $c->where('kelas', $filters['kelas']))
            ->when($filters['angkatan'] !== '', fn ($c) => $c->where('angkatan', $filters['angkatan']))
            ->when($filters['status_nilai'] === 'sudah_dinilai', fn ($c) => $c->where('is_graded', true))
            ->when($filters['status_nilai'] === 'belum_dinilai', fn ($c) => $c->where('is_graded', false))
            ->values();

        $gradedRows = $rows->where('is_graded', true);
        $f5Rows = $rows->filter(fn (array $row): bool => $row['nilai_f5'] !== null);
        $f6Rows = $rows->filter(fn (array $row): bool => $row['nilai_f6'] !== null);
        $lulusCount = $gradedRows->where('is_lulus', true)->count();

        $gradeDistribution = [];
        foreach (['A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'D', 'E'] as $g) {
            $gradeDistribution[$g] = $rows->where('grade', $g)->count();
        }

        $summary = [
            'total_mahasiswa' => $rows->count(),
            'sudah_dinilai' => $gradedRows->count(),
            'belum_dinilai' => $rows->where('is_graded', false)->count(),
            'avg_f5' => $f5Rows->isNotEmpty() ? round((float) $f5Rows->avg('nilai_f5'), 1) : 0.0,
            'avg_f6' => $f6Rows->isNotEmpty() ? round((float) $f6Rows->avg('nilai_f6'), 1) : 0.0,
            'avg_nilai_akhir' => $gradedRows->isNotEmpty() ? round((float) $gradedRows->avg('nilai_akhir'), 1) : 0.0,
            'jumlah_lulus' => $lulusCount,
            'persen_lulus' => $gradedRows->isNotEmpty() ? round(($lulusCount / $gradedRows->count()) * 100, 1) : 0.0,
            'grade_distribution' => $gradeDistribution,
        ];

        $autoPrint = $request->boolean('autoprint');

        return view('admin.mahasiswa-nilai-pdf', compact(
            'actor',
            'prodiCode',
            'prodiLabel',
            'filters',
            'rows',
            'summary',
            'periodeOptions',
            'kelasOptions',
            'angkatanOptions',
            'autoPrint'
        ));
    }

    /**
     * Jalankan aplikasi desktop PKLEXPORT (Avalonia C#) untuk export daftar nilai akhir mahasiswa per Prodi.
     */
    public function launchPklExport(Request $request): RedirectResponse
    {
        /** @var User|null $actor */
        $actor = Auth::user();

        if (! $actor || ! in_array($actor->role, ['admin', 'kps'], true)) {
            abort(403, 'Hanya Admin Prodi atau KPS yang dapat menjalankan aplikasi PKLEXPORT.');
        }

        $appBundlePath = base_path('PKLEXPORT/build/PKLEXPORT.app');
        $binaryPath = base_path('PKLEXPORT/build/PKLEXPORT.app/Contents/MacOS/TugasMisbahIlang.App');
        $csprojPath = base_path('PKLEXPORT/TugasMisbahIlang.App/TugasMisbahIlang.App.csproj');

        if (! is_file($binaryPath) && ! is_file($csprojPath)) {
            return redirect()->back()->with('error', 'Proyek aplikasi PKLEXPORT tidak ditemukan di folder PKLEXPORT.');
        }

        $mysql = config('database.connections.mysql');
        $host = $mysql['host'] ?? '127.0.0.1';
        $port = $mysql['port'] ?? '3306';
        $database = $mysql['database'] ?? 'simpkl';
        $username = $mysql['username'] ?? 'root';
        $password = $mysql['password'] ?? '';
        $connectionString = "Server={$host};Port={$port};Database={$database};Uid={$username};Pwd={$password};";

        if (! app()->runningUnitTests()) {
            if (PHP_OS_FAMILY === 'Darwin' && is_dir($appBundlePath) && is_file($binaryPath)) {
                $cmd = sprintf(
                    'open -n --env %s --env %s %s >/dev/null 2>&1 &',
                    escapeshellarg('SIMPKL_CONNECTION_STRING='.$connectionString),
                    escapeshellarg('SIMPKL_ADMIN_EMAIL='.$actor->email),
                    escapeshellarg($appBundlePath)
                );
                shell_exec($cmd);
            } elseif (is_file($binaryPath)) {
                $cmd = sprintf(
                    'SIMPKL_CONNECTION_STRING=%s SIMPKL_ADMIN_EMAIL=%s nohup %s >/dev/null 2>&1 &',
                    escapeshellarg($connectionString),
                    escapeshellarg($actor->email),
                    escapeshellarg($binaryPath)
                );
                shell_exec($cmd);
            } else {
                $cmd = sprintf(
                    'SIMPKL_CONNECTION_STRING=%s SIMPKL_ADMIN_EMAIL=%s nohup dotnet run --project %s >/dev/null 2>&1 &',
                    escapeshellarg($connectionString),
                    escapeshellarg($actor->email),
                    escapeshellarg($csprojPath)
                );
                shell_exec($cmd);
            }
        }

        return redirect()->back()->with(
            'success',
            "Aplikasi desktop PKLEXPORT sedang dibuka untuk Prodi {$actor->effective_jurusan}. Silakan login dan lakukan export Excel/PDF di aplikasi tersebut."
        );
    }

    /**
     * Unduh installer PKLEXPORT.dmg untuk macOS.
     */
    public function downloadPklExportDmg(): BinaryFileResponse
    {
        /** @var User|null $actor */
        $actor = Auth::user();

        if (! $actor || ! in_array($actor->role, ['admin', 'kps'], true)) {
            abort(403, 'Hanya Admin Prodi atau KPS yang dapat mengunduh installer PKLEXPORT.');
        }

        $dmgPath = base_path('PKLEXPORT/PKLEXPORT.dmg');
        if (! is_file($dmgPath)) {
            abort(404, 'File PKLEXPORT.dmg belum tersedia.');
        }

        return response()->download($dmgPath, 'PKLEXPORT.dmg');
    }
}
