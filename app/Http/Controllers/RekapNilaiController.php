<?php

namespace App\Http\Controllers;

use App\Models\ArsipNilaiMagang;
use App\Models\PengajuanMagang;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RekapNilaiController extends Controller
{
    /**
     * Halaman Rekap & Arsip Nilai Magang (Per Kelas & Per Mahasiswa).
     */
    public function index(Request $request): View
    {
        $user = $this->authorizeAccess();

        $filters = [
            'view' => in_array($request->query('view'), ['kelas', 'mahasiswa'], true) ? $request->query('view') : 'kelas',
            'periode' => (string) $request->query('periode', ''),
            'kelas' => (string) $request->query('kelas', ''),
            'angkatan' => (string) $request->query('angkatan', ''),
            'jurusan' => (string) $request->query('jurusan', ''),
            'grade' => (string) $request->query('grade', ''),
            'search' => trim((string) $request->query('search', '')),
        ];

        $baseQuery = $this->scopedBaseQuery($user);

        // Opsi filter dropdown dari data yang ada + daftar periode standar
        $periodeOptions = collect(PengajuanMagang::PERIODE_LIST)
            ->merge((clone $baseQuery)->select('periode_magang')->distinct()->pluck('periode_magang'))
            ->filter()
            ->unique()
            ->values();

        $kelasOptions = (clone $baseQuery)->select('kelas')->whereNotNull('kelas')->distinct()->orderBy('kelas')->pluck('kelas');
        $angkatanOptions = (clone $baseQuery)->select('angkatan')->whereNotNull('angkatan')->distinct()->orderBy('angkatan', 'desc')->pluck('angkatan');
        $jurusanOptions = User::JURUSAN_LIST;
        $gradeOptions = ['A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'D', 'E'];

        $arsips = $this->applyFilters(clone $baseQuery, $filters)
            ->orderByDesc('periode_magang')
            ->orderBy('kelas')
            ->orderBy('nim')
            ->get();

        $rekapPerKelas = $this->buildRekapPerKelas($arsips);
        $summary = $this->buildSummary($arsips);

        return view('rekap.nilai-index', compact(
            'user',
            'filters',
            'arsips',
            'rekapPerKelas',
            'summary',
            'periodeOptions',
            'kelasOptions',
            'angkatanOptions',
            'jurusanOptions',
            'gradeOptions'
        ));
    }

    /**
     * Ekspor Rekap Nilai Magang ke CSV (sesuai filter aktif).
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $user = $this->authorizeAccess();

        $filters = [
            'periode' => (string) $request->query('periode', ''),
            'kelas' => (string) $request->query('kelas', ''),
            'angkatan' => (string) $request->query('angkatan', ''),
            'jurusan' => (string) $request->query('jurusan', ''),
            'grade' => (string) $request->query('grade', ''),
            'search' => trim((string) $request->query('search', '')),
        ];

        $arsips = $this->applyFilters($this->scopedBaseQuery($user), $filters)
            ->orderByDesc('periode_magang')
            ->orderBy('kelas')
            ->orderBy('nim')
            ->get();

        $filename = 'rekap-nilai-pkl-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($arsips): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM agar karakter terbaca rapi di Excel
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Periode Magang',
                'Jurusan',
                'Kelas',
                'Angkatan',
                'NIM',
                'Nama Mahasiswa',
                'Perusahaan Mitra',
                'Dosen Pembimbing',
                'F5 Softskill (50)',
                'F5 Hardskill (50)',
                'Total F5 (40%)',
                'F6 Pelaporan (30)',
                'F6 Presentasi (40)',
                'F6 Bimbingan (30)',
                'Total F6 (60%)',
                'Sesi Bimbingan Selesai',
                'Nilai Akhir Fuzzy',
                'Skor Numerik',
                'Grade',
                'Status Kelulusan',
                'Diarsipkan Pada',
            ]);

            foreach ($arsips as $row) {
                fputcsv($handle, [
                    $row->periode_magang,
                    $row->jurusan,
                    $row->kelas,
                    $row->angkatan,
                    $row->nim,
                    $row->nama_mahasiswa,
                    $row->nama_perusahaan,
                    $row->nama_dosen,
                    $row->skor_f5_softskill,
                    $row->skor_f5_hardskill,
                    $row->total_f5,
                    $row->skor_f6_pelaporan,
                    $row->skor_f6_presentasi,
                    $row->skor_f6_bimbingan,
                    $row->total_f6,
                    $row->jumlah_bimbingan_selesai,
                    $row->nilai_akhir_fuzzy,
                    $row->fuzzy_score_num,
                    $row->grade_akhir,
                    $row->isLulus() ? 'LULUS' : 'TIDAK LULUS',
                    $row->diarsipkan_pada?->format('Y-m-d H:i:s') ?? $row->created_at?->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Halaman Cetak / Unduh PDF Rekap Evaluasi Nilai Magang.
     */
    public function cetak(Request $request): View
    {
        $user = $this->authorizeAccess();

        $filters = [
            'periode' => (string) $request->query('periode', ''),
            'kelas' => (string) $request->query('kelas', ''),
            'angkatan' => (string) $request->query('angkatan', ''),
            'jurusan' => (string) $request->query('jurusan', ''),
            'grade' => (string) $request->query('grade', ''),
            'search' => trim((string) $request->query('search', '')),
        ];

        $arsips = $this->applyFilters($this->scopedBaseQuery($user), $filters)
            ->orderByDesc('periode_magang')
            ->orderBy('kelas')
            ->orderBy('nim')
            ->get();

        $rekapPerKelas = $this->buildRekapPerKelas($arsips);
        $summary = $this->buildSummary($arsips);

        return view('rekap.nilai-cetak', compact('user', 'filters', 'arsips', 'rekapPerKelas', 'summary'));
    }

    /**
     * Pastikan hanya Admin, KPS, atau Dosen yang dapat mengakses arsip rekap nilai.
     */
    private function authorizeAccess(): User
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user || ! in_array($user->role, ['admin', 'kps', 'dosen'], true)) {
            abort(403, 'Halaman Rekap & Arsip Nilai hanya dapat diakses oleh Admin Jurusan, KPS, dan Dosen Pembimbing.');
        }

        return $user;
    }

    /**
     * Query dasar sesuai peran & isolasi jurusan pengguna.
     *
     * @return Builder<ArsipNilaiMagang>
     */
    private function scopedBaseQuery(User $user): Builder
    {
        $query = ArsipNilaiMagang::query();

        if ($user->role === 'admin') {
            $query->forAdmin($user);
        } elseif ($user->role === 'dosen') {
            $query->where('dosen_id', $user->id);
        }

        return $query;
    }

    /**
     * Terapkan filter periode, kelas, angkatan, jurusan, grade, dan pencarian.
     *
     * @param  Builder<ArsipNilaiMagang>  $query
     * @param  array<string, string>  $filters
     * @return Builder<ArsipNilaiMagang>
     */
    private function applyFilters(Builder $query, array $filters): Builder
    {
        if (! empty($filters['periode'])) {
            $query->where('periode_magang', $filters['periode']);
        }

        if (! empty($filters['kelas'])) {
            $query->where('kelas', $filters['kelas']);
        }

        if (! empty($filters['angkatan'])) {
            $query->where('angkatan', $filters['angkatan']);
        }

        if (! empty($filters['jurusan'])) {
            $query->where('jurusan', $filters['jurusan']);
        }

        if (! empty($filters['grade'])) {
            $query->where('grade_akhir', $filters['grade']);
        }

        if (! empty($filters['search'])) {
            $keyword = $filters['search'];
            $query->where(function (Builder $q) use ($keyword): void {
                $q->where('nama_mahasiswa', 'like', "%{$keyword}%")
                    ->orWhere('nim', 'like', "%{$keyword}%")
                    ->orWhere('nama_perusahaan', 'like', "%{$keyword}%");
            });
        }

        return $query;
    }

    /**
     * Kelompokkan arsip nilai per kelas & periode untuk evaluasi akademik.
     *
     * @param  Collection<int, ArsipNilaiMagang>  $arsips
     * @return Collection<int, array<string, mixed>>
     */
    private function buildRekapPerKelas(Collection $arsips): Collection
    {
        return $arsips
            ->groupBy(fn (ArsipNilaiMagang $item): string => ($item->periode_magang ?: '-').'|'.($item->jurusan ?: '-').'|'.($item->kelas ?: 'Tanpa Kelas'))
            ->map(function (Collection $group): array {
                /** @var ArsipNilaiMagang $first */
                $first = $group->first();
                $count = $group->count();
                $lulusCount = $group->filter(fn (ArsipNilaiMagang $item): bool => $item->isLulus())->count();

                $gradeCounts = [];
                foreach (['A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'D', 'E'] as $g) {
                    $gradeCounts[$g] = $group->where('grade_akhir', $g)->count();
                }

                return [
                    'periode_magang' => $first->periode_magang ?: '-',
                    'jurusan' => $first->jurusan ?: '-',
                    'kelas' => $first->kelas ?: 'Tanpa Kelas',
                    'angkatan' => $group->pluck('angkatan')->filter()->unique()->implode(', ') ?: '-',
                    'jumlah_mahasiswa' => $count,
                    'avg_f5' => round((float) $group->avg('total_f5'), 1),
                    'avg_f6' => round((float) $group->avg('total_f6'), 1),
                    'avg_fuzzy' => round((float) $group->avg('fuzzy_score_num'), 1),
                    'max_fuzzy' => round((float) $group->max('fuzzy_score_num'), 1),
                    'min_fuzzy' => round((float) $group->min('fuzzy_score_num'), 1),
                    'jumlah_lulus' => $lulusCount,
                    'persen_lulus' => $count > 0 ? round(($lulusCount / $count) * 100, 1) : 0.0,
                    'grade_counts' => $gradeCounts,
                ];
            })
            ->values();
    }

    /**
     * Ringkasan statistik keseluruhan arsip nilai.
     *
     * @param  Collection<int, ArsipNilaiMagang>  $arsips
     * @return array<string, mixed>
     */
    private function buildSummary(Collection $arsips): array
    {
        $total = $arsips->count();
        $lulus = $arsips->filter(fn (ArsipNilaiMagang $item): bool => $item->isLulus())->count();

        $gradeDist = [];
        foreach (['A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'D', 'E'] as $g) {
            $gradeDist[$g] = $arsips->where('grade_akhir', $g)->count();
        }

        return [
            'total_mahasiswa' => $total,
            'total_kelas' => $arsips->pluck('kelas')->filter()->unique()->count(),
            'avg_f5' => $total > 0 ? round((float) $arsips->avg('total_f5'), 1) : 0.0,
            'avg_f6' => $total > 0 ? round((float) $arsips->avg('total_f6'), 1) : 0.0,
            'avg_fuzzy' => $total > 0 ? round((float) $arsips->avg('fuzzy_score_num'), 1) : 0.0,
            'jumlah_lulus' => $lulus,
            'persen_lulus' => $total > 0 ? round(($lulus / $total) * 100, 1) : 0.0,
            'grade_distribution' => $gradeDist,
        ];
    }
}

