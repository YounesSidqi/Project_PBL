<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Form F3: Rekap Logbook Harian Industri - {{ $pengajuan->mahasiswa->name }}</title>
  <link href="https://fonts.googleapis.com/css2?family=Times+New+Roman&family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    @page {
      size: A4 portrait;
      margin: 14mm;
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
      tr { break-inside: avoid; page-break-inside: avoid; }
      h1, h2, h3, h4 { break-after: avoid; page-break-after: avoid; }
    }
    .font-formal { font-family: 'Times New Roman', Times, serif; }
  </style>
</head>
<body class="bg-slate-100 text-slate-900 font-formal p-4 sm:p-8 min-h-screen flex flex-col items-center">

  <div class="no-print w-full max-w-4xl bg-white border border-slate-200 rounded-2xl p-4 mb-6 shadow-sm flex items-center justify-between font-sans">
    <a href="{{ url()->previous() }}" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-colors">
      &larr; Kembali
    </a>
    <button onclick="window.print()" class="px-5 py-2 bg-[#02796B] hover:bg-teal-800 text-white rounded-xl font-bold text-xs flex items-center gap-1.5 shadow-sm transition-colors">
      <span>Cetak / Unduh PDF F3</span>
    </button>
  </div>

  <div class="w-full max-w-4xl bg-white p-8 sm:p-14 shadow-lg border border-slate-200 print-shadow-none text-slate-900">
    <div class="border-b-4 border-double border-slate-900 pb-3 mb-6 text-center">
      <h3 class="text-sm sm:text-base font-bold uppercase">POLITEKNIK NEGERI JAKARTA - JURUSAN TEKNIK INFORMATIKA DAN KOMPUTER</h3>
      <h2 class="text-lg sm:text-xl font-bold uppercase text-[#02796B]">FORM F3: REKAPITULASI LOGBOOK HARIAN INDUSTRI</h2>
      <p class="text-xs text-slate-600 font-sans mt-0.5">Pencatatan Aktivitas Teknis Mahasiswa di DUDI dengan Audit Penanda Backdate</p>
    </div>

    <div class="text-xs sm:text-sm mb-6 space-y-1">
      <div class="flex"><span class="w-40 font-bold">Mahasiswa / NIM</span>: <span class="ml-2 font-bold">{{ $pengajuan->mahasiswa->name }} ({{ $pengajuan->mahasiswa->identifier }})</span></div>
      <div class="flex"><span class="w-40 font-bold">Perusahaan / DUDI</span>: <span class="ml-2 font-bold">{{ $pengajuan->industri->nama_perusahaan ?? 'PT Telekomunikasi Seluler' }}</span></div>
      <div class="flex"><span class="w-40 font-bold">Pembimbing Lapangan</span>: <span class="ml-2">{{ $pengajuan->industri->kontak_person ?? 'Bagas Wicaksono, S.T.' }}</span></div>
    </div>

    <!-- Table Logbooks -->
    <table class="w-full border-collapse border border-slate-300 text-xs text-left mb-8">
      <thead>
        <tr class="bg-slate-100 font-sans text-slate-800 uppercase tracking-wider">
          <th class="border border-slate-300 p-2.5 text-center w-10">No</th>
          <th class="border border-slate-300 p-2.5 w-28">Tanggal &amp; Audit</th>
          <th class="border border-slate-300 p-2.5 w-48">Topik Kegiatan</th>
          <th class="border border-slate-300 p-2.5">Uraian Aktivitas Teknis</th>
          <th class="border border-slate-300 p-2.5 text-center w-24">Validasi</th>
        </tr>
      </thead>
      <tbody>
        @forelse($logbooks as $idx => $lb)
        <tr>
          <td class="border border-slate-300 p-2.5 text-center font-bold">{{ $idx + 1 }}</td>
          <td class="border border-slate-300 p-2.5 font-sans">
            <div class="font-bold text-slate-800">{{ $lb->tanggal->format('d/m/Y') }}</div>
            <!-- Audit Keterlambatan Backdate Sesuai PRD 7.2 -->
            @if($lb->hari_terlambat > 0)
              <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded text-[9px] font-extrabold bg-amber-100 text-amber-900 border border-amber-300">
                Terlambat {{ $lb->hari_terlambat }} Hari
              </span>
            @else
              <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded text-[9px] font-bold bg-emerald-50 text-emerald-700">
                Tepat Waktu
              </span>
            @endif
          </td>
          <td class="border border-slate-300 p-2.5 font-bold">{{ $lb->subject }}</td>
          <td class="border border-slate-300 p-2.5 leading-relaxed">
            <p>{{ $lb->content }}</p>
            @if($lb->catatan_industri)
              <p class="text-[10px] text-teal-800 italic mt-1 border-t pt-1 border-slate-200">
                <strong>Catatan Industri:</strong> {{ $lb->catatan_industri }}
              </p>
            @endif
          </td>
          <td class="border border-slate-300 p-2.5 text-center font-sans font-bold text-[10px] {{ $lb->status_industri === 'acc' ? 'text-emerald-700' : 'text-amber-700' }}">
            {{ $lb->status_industri === 'acc' ? 'ACC DUDI' : 'MENUNGGU' }}
          </td>
        </tr>
        @empty
        <tr>
          <td colspan="5" class="border border-slate-300 p-4 text-center text-slate-400">Belum ada catatan logbook harian.</td>
        </tr>
        @endforelse
      </tbody>
    </table>

    <!-- Footer Legalisasi Industri (PRD 8) -->
    <div class="mt-8 pt-4 flex justify-between items-end">
      <div class="text-[11px] text-slate-500 font-sans max-w-xs space-y-1">
        <div class="flex items-center gap-2">
          <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-teal-100 border-2 border-teal-600 text-teal-800 font-bold text-sm">
            ✓
          </span>
          <div>
            <div class="font-bold text-slate-800">Tervalidasi Mentor Lapangan</div>
            <div class="text-[10px]">Persetujuan Resmi Berkas Logbook F3</div>
          </div>
        </div>
      </div>

      <div class="text-center relative pr-4">
        <p class="text-xs sm:text-sm font-bold">Pembimbing Lapangan Industri,</p>
        <div class="relative w-44 h-24 mx-auto my-1 flex items-center justify-center">
          <img src="{{ asset('images/stempel-dudi.svg') }}" alt="Stempel DUDI" class="absolute w-24 h-24 opacity-85 rotate-[-3deg] pointer-events-none">
          <div class="relative z-10 inline-flex items-center justify-center px-3.5 py-1 rounded-full bg-white/90 border border-teal-600 text-teal-800 font-sans font-bold text-[11px] shadow-sm">
            <span class="text-teal-600 mr-1 font-black">✓</span> DISETUJUI DUDI
          </div>
        </div>
        <p class="text-xs sm:text-sm font-bold underline">{{ $pengajuan->industri->kontak_person ?? 'Bagas Wicaksono, S.T.' }}</p>
        <p class="text-xs font-mono">{{ $pengajuan->industri->nama_perusahaan ?? 'PT Telekomunikasi Seluler' }}</p>
      </div>
    </div>
  </div>

</body>
</html>
