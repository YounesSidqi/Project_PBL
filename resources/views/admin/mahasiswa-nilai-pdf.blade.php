<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar-Nilai-Mahasiswa-PKL-{{ $prodiCode }}-{{ now()->format('Ymd') }}</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
  <style>
    @page {
      size: A4 landscape;
      margin: 12mm;
    }
    @media print {
      html, body {
        display: block !important;
        min-height: auto !important;
        height: auto !important;
        background: #ffffff !important;
        padding: 0 !important;
        margin: 0 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
      }
      .no-print {
        display: none !important;
      }
      .print-sheet {
        box-shadow: none !important;
        border: none !important;
        padding: 0 !important;
        max-width: 100% !important;
        width: 100% !important;
        margin: 0 !important;
      }
      table { page-break-inside: auto; }
      thead { display: table-header-group; }
      tfoot { display: table-footer-group; }
      tr, .signature-block {
        break-inside: avoid;
        page-break-inside: avoid;
      }
      h1, h2, h3, h4 {
        break-after: avoid;
        page-break-after: avoid;
      }
    }
  </style>
</head>
<body class="bg-slate-100 text-slate-900 font-sans p-4 sm:p-6 min-h-screen flex flex-col items-center">

  <!-- Toolbar Interaktif (Tidak ikut tercetak) -->
  <div class="no-print w-full max-w-7xl bg-white border border-slate-200 rounded-2xl p-4 mb-5 shadow-sm space-y-3">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div class="flex items-center gap-2.5 flex-wrap">
        <a href="{{ $actor->role === 'kps' ? route('dashboard.kps', ['tab' => 'rekap']) : route('dashboard.admin', ['tab' => 'mahasiswa']) }}"
           class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs inline-flex items-center gap-1.5 transition-colors">
          <span class="material-symbols-outlined text-[16px]">arrow_back</span>
          <span>Kembali ke Dashboard</span>
        </a>
        <span class="px-3 py-1.5 rounded-xl bg-blue-50 text-[#0056B3] border border-blue-200 text-xs font-bold">
          Prodi: {{ $prodiLabel }} ({{ $prodiCode }})
        </span>
      </div>

      <div class="flex items-center gap-2 flex-wrap">
        <button type="button" onclick="window.print()"
                class="px-4 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-800 border border-slate-300 font-bold text-xs inline-flex items-center gap-1.5 shadow-sm transition-colors">
          <span class="material-symbols-outlined text-[16px]">print</span>
          <span>Print</span>
        </button>
        <button type="button" onclick="window.print()"
                class="px-4 py-2 rounded-xl bg-[#0056B3] hover:bg-blue-700 text-white font-bold text-xs inline-flex items-center gap-1.5 shadow-sm transition-colors">
          <span class="material-symbols-outlined text-[16px]">picture_as_pdf</span>
          <span>Export / Simpan PDF</span>
        </button>
      </div>
    </div>

    <!-- Filter Sebelum Cetak / Export PDF -->
    <form method="GET" action="{{ route('admin.mahasiswa.cetak-nilai') }}" class="grid grid-cols-2 sm:grid-cols-6 gap-2.5 pt-3 border-t border-slate-100 items-end">
      @if($actor->role === 'kps')
        <div>
          <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Program Studi</label>
          <select name="prodi" class="w-full text-xs rounded-xl border border-slate-300 bg-slate-50 p-2">
            @foreach(\App\Models\User::PRODI_LABELS as $code => $label)
              <option value="{{ $code }}" {{ $prodiCode === $code ? 'selected' : '' }}>{{ $code }} — {{ $label }}</option>
            @endforeach
          </select>
        </div>
      @endif

      <div>
        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Periode Magang</label>
        <select name="periode" class="w-full text-xs rounded-xl border border-slate-300 bg-slate-50 p-2">
          <option value="">Semua Periode</option>
          @foreach($periodeOptions as $periodeOpt)
            <option value="{{ $periodeOpt }}" {{ $filters['periode'] === $periodeOpt ? 'selected' : '' }}>{{ $periodeOpt }}</option>
          @endforeach
        </select>
      </div>

      <div>
        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Kelas</label>
        <select name="kelas" class="w-full text-xs rounded-xl border border-slate-300 bg-slate-50 p-2">
          <option value="">Semua Kelas</option>
          @foreach($kelasOptions as $kelasOpt)
            <option value="{{ $kelasOpt }}" {{ $filters['kelas'] === $kelasOpt ? 'selected' : '' }}>{{ $kelasOpt }}</option>
          @endforeach
        </select>
      </div>

      <div>
        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Angkatan</label>
        <select name="angkatan" class="w-full text-xs rounded-xl border border-slate-300 bg-slate-50 p-2">
          <option value="">Semua Angkatan</option>
          @foreach($angkatanOptions as $angkatanOpt)
            <option value="{{ $angkatanOpt }}" {{ $filters['angkatan'] === $angkatanOpt ? 'selected' : '' }}>{{ $angkatanOpt }}</option>
          @endforeach
        </select>
      </div>

      <div>
        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Status Nilai</label>
        <select name="status_nilai" class="w-full text-xs rounded-xl border border-slate-300 bg-slate-50 p-2">
          <option value="">Semua Mahasiswa</option>
          <option value="sudah_dinilai" {{ $filters['status_nilai'] === 'sudah_dinilai' ? 'selected' : '' }}>Sudah Dinilai</option>
          <option value="belum_dinilai" {{ $filters['status_nilai'] === 'belum_dinilai' ? 'selected' : '' }}>Belum Dinilai</option>
        </select>
      </div>

      <div class="flex items-center gap-1.5">
        <button type="submit" class="flex-1 py-2 px-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs">
          Terapkan
        </button>
        <a href="{{ route('admin.mahasiswa.cetak-nilai', $actor->role === 'kps' ? ['prodi' => $prodiCode] : []) }}"
           class="py-2 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs">
          Reset
        </a>
      </div>
    </form>

    <p class="text-[11px] text-slate-500">
      Tip: Klik <strong>Export / Simpan PDF</strong> lalu pilih tujuan <em>Save as PDF / Simpan sebagai PDF</em> (layout otomatis A4 Landscape).
    </p>
  </div>

  <!-- Lembar Dokumen Resmi A4 Landscape -->
  <div class="print-sheet w-full max-w-7xl bg-white p-6 sm:p-10 shadow-lg border border-slate-200 space-y-5">

    <!-- Kop Surat Resmi JTIK PNJ -->
    <div class="border-b-4 border-double border-slate-900 pb-3 text-center">
      <div class="text-[11px] font-bold uppercase tracking-wide text-slate-700">
        KEMENTERIAN PENDIDIKAN TINGGI, SAINS, DAN TEKNOLOGI
      </div>
      <div class="text-sm font-extrabold uppercase text-slate-900">
        POLITEKNIK NEGERI JAKARTA — JURUSAN TEKNIK INFORMATIKA DAN KOMPUTER
      </div>
      <h1 class="text-base sm:text-lg font-black uppercase text-[#0056B3] mt-1">
        DAFTAR MAHASISWA PKL, NILAI AKHIR, DAN GRADE — PRODI {{ strtoupper($prodiLabel) }}
      </h1>
      <p class="text-[11px] text-slate-600 mt-1">
        Kode Prodi: <strong>{{ $prodiCode }}</strong> •
        Penanggung Jawab: <strong>{{ $actor->name }}</strong> •
        Periode: <strong>{{ $filters['periode'] ?: 'Semua Periode' }}</strong> •
        Kelas: <strong>{{ $filters['kelas'] ?: 'Semua Kelas' }}</strong> •
        Angkatan: <strong>{{ $filters['angkatan'] ?: 'Semua Angkatan' }}</strong> •
        Dicetak: {{ now()->translatedFormat('d M Y, H:i') }} WIB
      </p>
    </div>

    <!-- Ringkasan Statistik Prodi -->
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5 text-center text-xs">
      <div class="border border-slate-300 rounded-lg p-2.5 bg-slate-50/70">
        <div class="text-[10px] uppercase font-bold text-slate-500">Total Mahasiswa</div>
        <div class="text-lg font-black text-slate-900">{{ $summary['total_mahasiswa'] }}</div>
      </div>
      <div class="border border-slate-300 rounded-lg p-2.5 bg-emerald-50/50">
        <div class="text-[10px] uppercase font-bold text-emerald-700">Sudah Dinilai</div>
        <div class="text-lg font-black text-emerald-800">{{ $summary['sudah_dinilai'] }}</div>
      </div>
      <div class="border border-slate-300 rounded-lg p-2.5 bg-amber-50/50">
        <div class="text-[10px] uppercase font-bold text-amber-700">Belum Dinilai</div>
        <div class="text-lg font-black text-amber-800">{{ $summary['belum_dinilai'] }}</div>
      </div>
      <div class="border border-slate-300 rounded-lg p-2.5 bg-blue-50/50">
        <div class="text-[10px] uppercase font-bold text-[#0056B3]">Rata-rata Akhir</div>
        <div class="text-lg font-black text-[#0056B3]">
          {{ $summary['sudah_dinilai'] > 0 ? number_format($summary['avg_nilai_akhir'], 1) : '-' }}
        </div>
      </div>
      <div class="border border-slate-300 rounded-lg p-2.5 bg-teal-50/50">
        <div class="text-[10px] uppercase font-bold text-[#02796B]">Kelulusan (≥ C)</div>
        <div class="text-lg font-black text-[#02796B]">
          {{ $summary['sudah_dinilai'] > 0 ? $summary['jumlah_lulus'].'/'.$summary['sudah_dinilai'].' ('.number_format($summary['persen_lulus'], 0).'%)' : '-' }}
        </div>
      </div>
    </div>

    <!-- Distribusi Grade -->
    <div class="border border-slate-300 rounded-lg p-2.5">
      <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-600">Distribusi Grade Prodi {{ $prodiCode }}</span>
        <span class="text-[10px] text-slate-500">
          Skala PNJ: A (81–100) • A- (76–80,9) • B+ (72–75,9) • B (68–71,9) • B- (64–67,9) • C+ (60–63,9) • C (56–59,9) • D (41–55,9) • E (01–40,9)
        </span>
      </div>
      <div class="grid grid-cols-9 gap-1.5 text-center">
        @foreach($summary['grade_distribution'] as $gradeKey => $gradeCount)
          <div class="border border-slate-200 rounded py-1 px-1 bg-slate-50">
            <span class="text-[10px] font-bold text-slate-600 block">{{ $gradeKey }}</span>
            <span class="text-xs font-black text-slate-900">{{ $gradeCount }}</span>
          </div>
        @endforeach
      </div>
    </div>

    <!-- Tabel Lengkap Daftar Mahasiswa & Nilai/Grade -->
    <div>
      <table class="w-full border-collapse border border-slate-400 text-[11px]">
        <thead>
          <tr class="bg-slate-100 text-slate-900 uppercase text-[10px]">
            <th class="border border-slate-400 px-2 py-2 text-center w-8">No</th>
            <th class="border border-slate-400 px-2 py-2 text-left">NIM</th>
            <th class="border border-slate-400 px-2 py-2 text-left">Nama Mahasiswa</th>
            <th class="border border-slate-400 px-2 py-2 text-center">Kelas / Angk.</th>
            <th class="border border-slate-400 px-2 py-2 text-left">Periode Magang</th>
            <th class="border border-slate-400 px-2 py-2 text-left">Perusahaan Mitra PKL</th>
            <th class="border border-slate-400 px-2 py-2 text-left">Dosen Pembimbing</th>
            <th class="border border-slate-400 px-2 py-2 text-center">F5 (40%)</th>
            <th class="border border-slate-400 px-2 py-2 text-center">F6 (60%)</th>
            <th class="border border-slate-400 px-2 py-2 text-center">Nilai Akhir</th>
            <th class="border border-slate-400 px-2 py-2 text-center">Grade</th>
            <th class="border border-slate-400 px-2 py-2 text-center">Status</th>
          </tr>
        </thead>
        <tbody>
          @forelse($rows as $idx => $row)
            @php
              $gradeBadgeClass = match (true) {
                $row['grade'] === null => 'bg-slate-100 text-slate-500 border-slate-300',
                in_array($row['grade'], ['A', 'A-'], true) => 'bg-emerald-50 text-emerald-800 border-emerald-300',
                in_array($row['grade'], ['B+', 'B', 'B-'], true) => 'bg-blue-50 text-[#0056B3] border-blue-300',
                in_array($row['grade'], ['C+', 'C'], true) => 'bg-amber-50 text-amber-800 border-amber-300',
                default => 'bg-rose-50 text-rose-800 border-rose-300',
              };
            @endphp
            <tr class="{{ $idx % 2 === 1 ? 'bg-slate-50/50' : 'bg-white' }}">
              <td class="border border-slate-400 px-2 py-1.5 text-center">{{ $idx + 1 }}</td>
              <td class="border border-slate-400 px-2 py-1.5 font-mono whitespace-nowrap">{{ $row['nim'] }}</td>
              <td class="border border-slate-400 px-2 py-1.5 font-bold text-slate-900">{{ $row['name'] }}</td>
              <td class="border border-slate-400 px-2 py-1.5 text-center whitespace-nowrap">
                {{ $row['kelas'] }}@if($row['angkatan'] !== '-') / {{ $row['angkatan'] }}@endif
              </td>
              <td class="border border-slate-400 px-2 py-1.5 whitespace-nowrap">{{ $row['periode_magang'] }}</td>
              <td class="border border-slate-400 px-2 py-1.5">{{ $row['nama_perusahaan'] }}</td>
              <td class="border border-slate-400 px-2 py-1.5">{{ $row['nama_dosen'] }}</td>
              <td class="border border-slate-400 px-2 py-1.5 text-center font-mono">
                {{ $row['nilai_f5'] !== null ? number_format($row['nilai_f5'], 1) : '-' }}
              </td>
              <td class="border border-slate-400 px-2 py-1.5 text-center font-mono">
                {{ $row['nilai_f6'] !== null ? number_format($row['nilai_f6'], 1) : '-' }}
              </td>
              <td class="border border-slate-400 px-2 py-1.5 text-center font-mono font-bold text-slate-900">
                {{ $row['nilai_akhir'] !== null ? number_format($row['nilai_akhir'], 1) : '-' }}
              </td>
              <td class="border border-slate-400 px-2 py-1.5 text-center">
                <span class="inline-block min-w-[28px] px-1.5 py-0.5 rounded border font-extrabold text-[11px] {{ $gradeBadgeClass }}">
                  {{ $row['grade'] ?? '-' }}
                </span>
              </td>
              <td class="border border-slate-400 px-2 py-1.5 text-center font-semibold whitespace-nowrap">
                @if(! $row['is_graded'])
                  <span class="text-slate-500">Belum Dinilai</span>
                @elseif($row['is_lulus'])
                  <span class="text-emerald-700">Lulus</span>
                @else
                  <span class="text-rose-700">Tidak Lulus</span>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="12" class="border border-slate-400 px-4 py-6 text-center text-slate-500">
                Belum ada data mahasiswa untuk Program Studi {{ $prodiLabel }} ({{ $prodiCode }}) pada filter yang dipilih.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <!-- Blok Pengesahan / Tanda Tangan -->
    <div class="signature-block grid grid-cols-2 gap-8 pt-6 text-xs">
      <div class="text-center">
        <p class="text-slate-600">Mengetahui,</p>
        <p class="font-bold text-slate-900">Koordinator Program Studi {{ $prodiLabel }}</p>
        <div class="h-16"></div>
        <p class="font-bold underline text-slate-900">( .................................................. )</p>
        <p class="text-[11px] text-slate-500">NIP. ........................................</p>
      </div>
      <div class="text-center">
        <p class="text-slate-600">Depok, {{ now()->translatedFormat('d F Y') }}</p>
        <p class="font-bold text-slate-900">Admin Program Studi {{ $prodiCode }}</p>
        <div class="h-16"></div>
        <p class="font-bold underline text-slate-900">{{ $actor->name }}</p>
        <p class="text-[11px] text-slate-500">NIP. {{ $actor->identifier ?: '........................................' }}</p>
      </div>
    </div>

  </div>

  @if($autoPrint)
    <script>
      window.addEventListener('load', function () {
        window.print();
      });
    </script>
  @endif
</body>
</html>

