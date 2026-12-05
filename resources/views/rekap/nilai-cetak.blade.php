<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Rekapitulasi &amp; Arsip Nilai Magang PKL - JTIK PNJ</title>
  <script src="https://cdn.tailwindcss.com"></script>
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
      .no-print { display: none !important; }
      .print-shadow-none {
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
      tr { break-inside: avoid; page-break-inside: avoid; }
      h1, h2, h3, h4 { break-after: avoid; page-break-after: avoid; }
    }
  </style>
</head>
<body class="bg-slate-100 text-slate-900 font-sans p-4 sm:p-8 min-h-screen flex flex-col items-center">

  <div class="no-print w-full max-w-6xl bg-white border border-slate-200 rounded-2xl p-4 mb-6 shadow-sm flex items-center justify-between">
    <a href="{{ route('rekap.nilai.index', request()->query()) }}" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs">
      &larr; Kembali ke Rekap Nilai
    </a>
    <button onclick="window.print()" class="px-5 py-2 bg-[#0056B3] hover:bg-blue-700 text-white rounded-xl font-bold text-xs shadow-sm">
      Cetak / Unduh PDF Rekap
    </button>
  </div>

  <div class="w-full max-w-6xl bg-white p-8 sm:p-10 shadow-lg border border-slate-200 print-shadow-none space-y-6">
    <div class="border-b-4 border-double border-slate-900 pb-3 text-center">
      <h3 class="text-sm font-bold uppercase">POLITEKNIK NEGERI JAKARTA — JURUSAN TEKNIK INFORMATIKA DAN KOMPUTER</h3>
      <h2 class="text-lg font-extrabold uppercase text-[#0056B3] mt-0.5">REKAPITULASI &amp; ARSIP NILAI PRAKTIK KERJA LAPANGAN (PKL)</h2>
      <p class="text-xs text-slate-600 mt-1">
        Periode: <strong>{{ $filters['periode'] ?: 'Semua Periode' }}</strong> •
        Kelas: <strong>{{ $filters['kelas'] ?: 'Semua Kelas' }}</strong> •
        Angkatan: <strong>{{ $filters['angkatan'] ?: 'Semua Angkatan' }}</strong> •
        Dicetak: {{ now()->translatedFormat('d M Y, H:i') }} WIB
      </p>
    </div>

    <div class="grid grid-cols-4 gap-3 text-center text-xs">
      <div class="border border-slate-300 rounded-lg p-3">
        <div class="text-[10px] uppercase font-bold text-slate-500">Total Mahasiswa</div>
        <div class="text-lg font-black text-slate-900">{{ $summary['total_mahasiswa'] }}</div>
      </div>
      <div class="border border-slate-300 rounded-lg p-3">
        <div class="text-[10px] uppercase font-bold text-slate-500">Rata-rata F5 (40%)</div>
        <div class="text-lg font-black text-[#02796B]">{{ number_format($summary['avg_f5'], 1) }}</div>
      </div>
      <div class="border border-slate-300 rounded-lg p-3">
        <div class="text-[10px] uppercase font-bold text-slate-500">Rata-rata F6 (60%)</div>
        <div class="text-lg font-black text-[#0056B3]">{{ number_format($summary['avg_f6'], 1) }}</div>
      </div>
      <div class="border border-slate-300 rounded-lg p-3">
        <div class="text-[10px] uppercase font-bold text-slate-500">Rata-rata Akhir / Lulus</div>
        <div class="text-lg font-black text-emerald-700">{{ number_format($summary['avg_fuzzy'], 1) }} ({{ number_format($summary['persen_lulus'], 0) }}%)</div>
      </div>
    </div>

    <div>
      <h4 class="text-xs font-bold uppercase tracking-wider text-slate-800 mb-2">1. Ringkasan Rekap Per Kelas</h4>
      <table class="w-full border-collapse border border-slate-300 text-xs">
        <thead>
          <tr class="bg-slate-100 text-slate-800 uppercase text-[10px]">
            <th class="border border-slate-300 p-2 text-left">Periode</th>
            <th class="border border-slate-300 p-2 text-left">Kelas</th>
            <th class="border border-slate-300 p-2 text-center">Jurusan</th>
            <th class="border border-slate-300 p-2 text-center">Jml Mhs</th>
            <th class="border border-slate-300 p-2 text-center">Avg F5</th>
            <th class="border border-slate-300 p-2 text-center">Avg F6</th>
            <th class="border border-slate-300 p-2 text-center">Avg Akhir</th>
            <th class="border border-slate-300 p-2 text-center">Lulus</th>
          </tr>
        </thead>
        <tbody>
          @forelse($rekapPerKelas as $rk)
            <tr>
              <td class="border border-slate-300 p-2">{{ $rk['periode_magang'] }}</td>
              <td class="border border-slate-300 p-2 font-bold">{{ $rk['kelas'] }}</td>
              <td class="border border-slate-300 p-2 text-center">{{ $rk['jurusan'] }}</td>
              <td class="border border-slate-300 p-2 text-center font-bold">{{ $rk['jumlah_mahasiswa'] }}</td>
              <td class="border border-slate-300 p-2 text-center font-mono">{{ number_format($rk['avg_f5'], 1) }}</td>
              <td class="border border-slate-300 p-2 text-center font-mono">{{ number_format($rk['avg_f6'], 1) }}</td>
              <td class="border border-slate-300 p-2 text-center font-mono font-bold">{{ number_format($rk['avg_fuzzy'], 1) }}/100</td>
              <td class="border border-slate-300 p-2 text-center">{{ $rk['jumlah_lulus'] }}/{{ $rk['jumlah_mahasiswa'] }} ({{ number_format($rk['persen_lulus'], 0) }}%)</td>
            </tr>
          @empty
            <tr>
              <td colspan="8" class="border border-slate-300 p-4 text-center text-slate-400">Belum ada data rekap kelas.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div>
      <h4 class="text-xs font-bold uppercase tracking-wider text-slate-800 mb-2">2. Rincian Nilai Per Mahasiswa</h4>
      <table class="w-full border-collapse border border-slate-300 text-xs">
        <thead>
          <tr class="bg-slate-100 text-slate-800 uppercase text-[10px]">
            <th class="border border-slate-300 p-2 text-center w-8">No</th>
            <th class="border border-slate-300 p-2 text-left">NIM</th>
            <th class="border border-slate-300 p-2 text-left">Nama Mahasiswa</th>
            <th class="border border-slate-300 p-2 text-center">Kelas</th>
            <th class="border border-slate-300 p-2 text-left">Periode</th>
            <th class="border border-slate-300 p-2 text-left">Perusahaan</th>
            <th class="border border-slate-300 p-2 text-center">F5</th>
            <th class="border border-slate-300 p-2 text-center">F6</th>
            <th class="border border-slate-300 p-2 text-center">Akhir</th>
            <th class="border border-slate-300 p-2 text-center">Grade</th>
          </tr>
        </thead>
        <tbody>
          @forelse($arsips as $idx => $row)
            <tr>
              <td class="border border-slate-300 p-2 text-center">{{ $idx + 1 }}</td>
              <td class="border border-slate-300 p-2 font-mono">{{ $row->nim }}</td>
              <td class="border border-slate-300 p-2 font-semibold">{{ $row->nama_mahasiswa }}</td>
              <td class="border border-slate-300 p-2 text-center">{{ $row->kelas ?: '-' }}</td>
              <td class="border border-slate-300 p-2">{{ $row->periode_magang }}</td>
              <td class="border border-slate-300 p-2">{{ $row->nama_perusahaan ?: '-' }}</td>
              <td class="border border-slate-300 p-2 text-center font-mono">{{ number_format($row->total_f5, 1) }}</td>
              <td class="border border-slate-300 p-2 text-center font-mono">{{ number_format($row->total_f6, 1) }}</td>
              <td class="border border-slate-300 p-2 text-center font-mono font-bold">{{ $row->nilai_akhir_fuzzy }}</td>
              <td class="border border-slate-300 p-2 text-center font-bold">{{ $row->grade_akhir }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="10" class="border border-slate-300 p-4 text-center text-slate-400">Belum ada arsip nilai mahasiswa.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</body>
</html>

