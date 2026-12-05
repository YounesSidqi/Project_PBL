@extends('layouts.app', [
  'title' => 'Rekap & Arsip Nilai PKL - SIM-PKL JTIK PNJ',
  'pageTitle' => 'Rekap & Arsip Nilai Magang',
  'breadcrumbParent' => $user->role === 'kps' ? 'Portal KPS' : ($user->role === 'dosen' ? 'Portal Dosen' : 'Portal Admin'),
  'activePage' => 'rekap_nilai'
])

@section('content')
<!-- Header -->
<div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
  <div>
    <h1 class="text-xl sm:text-2xl font-extrabold font-heading text-slate-900">Rekap &amp; Arsip Nilai Magang (PKL)</h1>
    <p class="text-xs text-slate-500 mt-0.5">
      Penyimpanan historis permanen nilai F5 (40%), F6 (60%), dan hasil Fuzzy Sugeno per periode, kelas, dan mahasiswa untuk evaluasi semester berikutnya.
    </p>
  </div>

  <div class="flex items-center gap-2 flex-wrap self-start lg:self-auto">
    @if(in_array($user->role, ['admin', 'kps'], true))
      <a href="{{ route('admin.mahasiswa.cetak-nilai') }}" target="_blank" class="h-9 px-3.5 rounded-xl bg-[#0056B3] hover:bg-blue-700 text-white font-bold text-xs inline-flex items-center gap-1.5 shadow-sm transition-colors">
        <span class="material-symbols-outlined text-[16px]">picture_as_pdf</span>
        <span>Print / PDF Mahasiswa Prodi {{ $user->role === 'admin' ? $user->effective_jurusan : '' }}</span>
      </a>
    @endif
    <a href="{{ route('rekap.nilai.export_csv', request()->query()) }}" class="h-9 px-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs inline-flex items-center gap-1.5 shadow-sm transition-colors">
      <span class="material-symbols-outlined text-[16px]">download</span>
      <span>Ekspor CSV (Excel)</span>
    </a>
    <a href="{{ route('rekap.nilai.cetak', request()->query()) }}" target="_blank" class="h-9 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 font-bold text-xs inline-flex items-center gap-1.5 shadow-sm transition-colors">
      <span class="material-symbols-outlined text-[16px]">print</span>
      <span>Cetak / Unduh PDF Arsip</span>
    </a>
  </div>
</div>

<!-- Ringkasan Statistik -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
  <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm flex items-center justify-between">
    <div>
      <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Mahasiswa Terarsip</span>
      <span class="text-2xl font-black font-heading text-slate-900 mt-0.5 block">{{ $summary['total_mahasiswa'] }}</span>
      <span class="text-[11px] text-slate-500">{{ $summary['total_kelas'] }} kelas tercakup</span>
    </div>
    <div class="w-10 h-10 rounded-xl bg-blue-50 text-[#0056B3] flex items-center justify-center">
      <span class="material-symbols-outlined text-[22px]">inventory_2</span>
    </div>
  </div>

  <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm flex items-center justify-between">
    <div>
      <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Rata-rata Nilai Akhir</span>
      <span class="text-2xl font-black font-heading text-[#0056B3] mt-0.5 block">{{ number_format($summary['avg_fuzzy'], 1) }}</span>
      <span class="text-[11px] text-slate-500">Skala 0 – 100 (Fuzzy)</span>
    </div>
    <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
      <span class="material-symbols-outlined text-[22px]">analytics</span>
    </div>
  </div>

  <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm flex items-center justify-between">
    <div>
      <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Rata-rata F5 &amp; F6</span>
      <div class="text-sm font-extrabold font-heading text-slate-800 mt-1">
        <span class="text-[#02796B]">F5: {{ number_format($summary['avg_f5'], 1) }}</span>
        <span class="text-slate-300 mx-1">|</span>
        <span class="text-[#0056B3]">F6: {{ number_format($summary['avg_f6'], 1) }}</span>
      </div>
      <span class="text-[11px] text-slate-500">Bobot 40% DUDI • 60% Dosen</span>
    </div>
    <div class="w-10 h-10 rounded-xl bg-teal-50 text-[#02796B] flex items-center justify-center">
      <span class="material-symbols-outlined text-[22px]">fact_check</span>
    </div>
  </div>

  <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm flex items-center justify-between">
    <div>
      <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Tingkat Kelulusan</span>
      <span class="text-2xl font-black font-heading text-emerald-600 mt-0.5 block">{{ number_format($summary['persen_lulus'], 1) }}%</span>
      <span class="text-[11px] text-slate-500">{{ $summary['jumlah_lulus'] }} / {{ $summary['total_mahasiswa'] }} Lulus (≥ C)</span>
    </div>
    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
      <span class="material-symbols-outlined text-[22px]">workspace_premium</span>
    </div>
  </div>
</div>

<!-- Distribusi Grade -->
<div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm">
  <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Distribusi Grade Keseluruhan</span>
    <span class="text-[11px] text-slate-400">A (81–100) • A- (76–80,9) • B+ (72–75,9) • B (68–71,9) • B- (64–67,9) • C+ (60–63,9) • C (56–59,9) • D (41–55,9) • E (01–40,9)</span>
  </div>
  <div class="grid grid-cols-3 sm:grid-cols-9 gap-2">
    @foreach($summary['grade_distribution'] as $gradeKey => $gradeCount)
      @php
        $gColor = match (true) {
          in_array($gradeKey, ['A', 'A-'], true) => 'bg-emerald-50 border-emerald-200 text-emerald-800',
          in_array($gradeKey, ['B+', 'B', 'B-'], true) => 'bg-blue-50 border-blue-200 text-[#0056B3]',
          in_array($gradeKey, ['C+', 'C'], true) => 'bg-amber-50 border-amber-200 text-amber-800',
          default => 'bg-rose-50 border-rose-200 text-rose-800',
        };
      @endphp
      <div class="rounded-xl border p-2.5 text-center {{ $gColor }}">
        <span class="text-[11px] font-bold block">{{ $gradeKey }}</span>
        <span class="text-base font-black font-heading">{{ $gradeCount }}</span>
      </div>
    @endforeach
  </div>
</div>

<!-- Filter & Mode Switch -->
<div class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-sm space-y-4">
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-100">
    <div class="inline-flex p-1 rounded-xl bg-slate-100 border border-slate-200/80 self-start">
      <a href="{{ route('rekap.nilai.index', array_merge(request()->query(), ['view' => 'kelas'])) }}"
         class="px-4 py-1.5 rounded-lg text-xs font-bold transition-all {{ $filters['view'] === 'kelas' ? 'bg-[#0056B3] text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
        Rekap Per Kelas ({{ $rekapPerKelas->count() }})
      </a>
      <a href="{{ route('rekap.nilai.index', array_merge(request()->query(), ['view' => 'mahasiswa'])) }}"
         class="px-4 py-1.5 rounded-lg text-xs font-bold transition-all {{ $filters['view'] === 'mahasiswa' ? 'bg-[#0056B3] text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
        Rekap Per Mahasiswa ({{ $arsips->count() }})
      </a>
    </div>

    <a href="{{ route('rekap.nilai.index', ['view' => $filters['view']]) }}" class="text-xs font-semibold text-slate-500 hover:text-[#0056B3]">
      Reset Filter
    </a>
  </div>

  <form method="GET" action="{{ route('rekap.nilai.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5">
    <input type="hidden" name="view" value="{{ $filters['view'] }}">

    <select name="periode" class="h-9 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-700">
      <option value="">Semua Periode Magang</option>
      @foreach($periodeOptions as $opt)
        <option value="{{ $opt }}" {{ $filters['periode'] === $opt ? 'selected' : '' }}>{{ $opt }}</option>
      @endforeach
    </select>

    <select name="kelas" class="h-9 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-700">
      <option value="">Semua Kelas</option>
      @foreach($kelasOptions as $opt)
        <option value="{{ $opt }}" {{ $filters['kelas'] === $opt ? 'selected' : '' }}>{{ $opt }}</option>
      @endforeach
    </select>

    <select name="angkatan" class="h-9 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-700">
      <option value="">Semua Angkatan</option>
      @foreach($angkatanOptions as $opt)
        <option value="{{ $opt }}" {{ $filters['angkatan'] === $opt ? 'selected' : '' }}>Angkatan {{ $opt }}</option>
      @endforeach
    </select>

    @if($user->role === 'kps')
      <select name="jurusan" class="h-9 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-700">
        <option value="">Semua Jurusan</option>
        @foreach($jurusanOptions as $opt)
          <option value="{{ $opt }}" {{ $filters['jurusan'] === $opt ? 'selected' : '' }}>Jurusan {{ $opt }}</option>
        @endforeach
      </select>
    @else
      <select name="grade" class="h-9 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-700">
        <option value="">Semua Grade</option>
        @foreach($gradeOptions as $opt)
          <option value="{{ $opt }}" {{ $filters['grade'] === $opt ? 'selected' : '' }}>Grade {{ $opt }}</option>
        @endforeach
      </select>
    @endif

    <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="Cari nama / NIM / mitra..." class="h-9 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs text-slate-700">

    <button type="submit" class="h-9 px-4 rounded-xl bg-[#0056B3] hover:bg-[#00428A] text-white font-bold text-xs inline-flex items-center justify-center gap-1.5 shadow-sm">
      <span class="material-symbols-outlined text-[16px]">filter_alt</span>
      <span>Terapkan Filter</span>
    </button>
  </form>
</div>

<!-- TABEL REKAP PER KELAS -->
@if($filters['view'] === 'kelas')
<div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-4">
  <div class="flex items-center justify-between pb-3 border-b border-slate-100">
    <div>
      <h2 class="text-sm sm:text-base font-bold font-heading text-slate-800">Rekapitulasi Nilai Magang Per Kelas</h2>
      <p class="text-xs text-slate-500">Perbandingan capaian F5, F6, dan Nilai Akhir Fuzzy antar kelas &amp; periode magang.</p>
    </div>
  </div>

  <div class="overflow-x-auto rounded-xl border border-slate-200">
    <table class="w-full text-left text-xs text-slate-600">
      <thead class="bg-slate-50 text-[11px] font-bold text-slate-700 uppercase border-b border-slate-200">
        <tr>
          <th class="py-3 px-4">Periode Magang</th>
          <th class="py-3 px-4">Kelas &amp; Jurusan</th>
          <th class="py-3 px-4 text-center">Jml Mhs</th>
          <th class="py-3 px-4 text-center">Rata-rata F5</th>
          <th class="py-3 px-4 text-center">Rata-rata F6</th>
          <th class="py-3 px-4 text-center">Rata-rata Akhir</th>
          <th class="py-3 px-4 text-center">Min / Maks</th>
          <th class="py-3 px-4 text-center">Lulus</th>
          <th class="py-3 px-4 text-right">Aksi</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        @forelse($rekapPerKelas as $rk)
          <tr class="hover:bg-slate-50/70 transition-colors">
            <td class="py-3 px-4 font-semibold text-slate-800">{{ $rk['periode_magang'] }}</td>
            <td class="py-3 px-4">
              <div class="font-bold text-slate-900">{{ $rk['kelas'] }}</div>
              <div class="text-[11px] text-slate-400">Jurusan {{ $rk['jurusan'] }} • Angkatan {{ $rk['angkatan'] }}</div>
            </td>
            <td class="py-3 px-4 text-center font-bold text-slate-800">{{ $rk['jumlah_mahasiswa'] }}</td>
            <td class="py-3 px-4 text-center font-mono font-semibold text-[#02796B]">{{ number_format($rk['avg_f5'], 1) }}</td>
            <td class="py-3 px-4 text-center font-mono font-semibold text-[#0056B3]">{{ number_format($rk['avg_f6'], 1) }}</td>
            <td class="py-3 px-4 text-center font-mono font-black text-slate-900">{{ number_format($rk['avg_fuzzy'], 1) }}/100</td>
            <td class="py-3 px-4 text-center font-mono text-[11px] text-slate-500">{{ number_format($rk['min_fuzzy'], 1) }} – {{ number_format($rk['max_fuzzy'], 1) }}</td>
            <td class="py-3 px-4 text-center">
              <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                {{ $rk['jumlah_lulus'] }}/{{ $rk['jumlah_mahasiswa'] }} ({{ number_format($rk['persen_lulus'], 0) }}%)
              </span>
            </td>
            <td class="py-3 px-4 text-right">
              <a href="{{ route('rekap.nilai.index', ['view' => 'mahasiswa', 'periode' => $rk['periode_magang'], 'kelas' => $rk['kelas']]) }}" class="px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-[#0056B3] text-[#0056B3] hover:text-white border border-blue-200 text-xs font-bold inline-flex items-center gap-1 transition-colors">
                <span>Lihat Mahasiswa</span>
                <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
              </a>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="9" class="py-10 text-center text-slate-400">
              Belum ada arsip nilai magang yang tercatat untuk filter ini. Arsip terbentuk otomatis ketika Dosen menghitung nilai akhir Fuzzy pada Form F6.
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
@else
<!-- TABEL REKAP PER MAHASISWA -->
<div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-4">
  <div class="flex items-center justify-between pb-3 border-b border-slate-100">
    <div>
      <h2 class="text-sm sm:text-base font-bold font-heading text-slate-800">Arsip &amp; Rekap Nilai Per Mahasiswa</h2>
      <p class="text-xs text-slate-500">Rincian nilai F5 (Softskill &amp; Hardskill), F6 (Pelaporan, Presentasi &amp; Bimbingan), Nilai Akhir Fuzzy, dan Grade.</p>
    </div>
  </div>

  <div class="overflow-x-auto rounded-xl border border-slate-200">
    <table class="w-full text-left text-xs text-slate-600">
      <thead class="bg-slate-50 text-[11px] font-bold text-slate-700 uppercase border-b border-slate-200">
        <tr>
          <th class="py-3 px-4">Mahasiswa</th>
          <th class="py-3 px-4">Kelas &amp; Periode</th>
          <th class="py-3 px-4">Perusahaan &amp; Dosen</th>
          <th class="py-3 px-4 text-center">F5 (40%)</th>
          <th class="py-3 px-4 text-center">F6 (60%)</th>
          <th class="py-3 px-4 text-center">Nilai Akhir</th>
          <th class="py-3 px-4 text-center">Grade</th>
          <th class="py-3 px-4 text-right">Berkas</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        @forelse($arsips as $row)
          @php
            $gBadge = match (true) {
              in_array($row->grade_akhir, ['A', 'A-'], true) => 'bg-emerald-50 text-emerald-700 border-emerald-200',
              in_array($row->grade_akhir, ['B+', 'B', 'B-'], true) => 'bg-blue-50 text-[#0056B3] border-blue-200',
              in_array($row->grade_akhir, ['C+', 'C'], true) => 'bg-amber-50 text-amber-800 border-amber-200',
              default => 'bg-rose-50 text-rose-700 border-rose-200',
            };
          @endphp
          <tr class="hover:bg-slate-50/70 transition-colors">
            <td class="py-3 px-4">
              <div class="font-bold text-slate-900">{{ $row->nama_mahasiswa }}</div>
              <div class="font-mono text-[11px] text-slate-400">{{ $row->nim }} • {{ $row->jurusan }}</div>
            </td>
            <td class="py-3 px-4">
              <div class="font-bold text-slate-800">{{ $row->kelas ?: '-' }} <span class="text-slate-400 font-normal">(Angk. {{ $row->angkatan ?: '-' }})</span></div>
              <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded bg-blue-50 text-[#0056B3] text-[10px] font-bold">{{ $row->periode_magang }}</span>
            </td>
            <td class="py-3 px-4">
              <div class="font-semibold text-slate-800 truncate max-w-[200px]">{{ $row->nama_perusahaan ?: '-' }}</div>
              <div class="text-[11px] text-slate-400 truncate max-w-[200px]">Dospem: {{ $row->nama_dosen ?: '-' }}</div>
            </td>
            <td class="py-3 px-4 text-center">
              <div class="font-mono font-bold text-[#02796B]">{{ number_format($row->total_f5, 1) }}/100</div>
              <div class="text-[10px] text-slate-400">Soft: {{ $row->skor_f5_softskill }} • Hard: {{ $row->skor_f5_hardskill }}</div>
            </td>
            <td class="py-3 px-4 text-center">
              <div class="font-mono font-bold text-[#0056B3]">{{ number_format($row->total_f6, 1) }}/100</div>
              <div class="text-[10px] text-slate-400">Lap: {{ $row->skor_f6_pelaporan }} • Pres: {{ $row->skor_f6_presentasi }} • Bimb: {{ $row->skor_f6_bimbingan }}</div>
            </td>
            <td class="py-3 px-4 text-center">
              <div class="font-mono font-black text-slate-900 text-sm">{{ $row->nilai_akhir_fuzzy }}</div>
              <div class="text-[10px] text-slate-400">{{ $row->jumlah_bimbingan_selesai }} sesi F4</div>
            </td>
            <td class="py-3 px-4 text-center">
              <span class="px-2.5 py-1 rounded-lg border text-xs font-black {{ $gBadge }}">
                {{ $row->grade_akhir }}
              </span>
            </td>
            <td class="py-3 px-4 text-right whitespace-nowrap">
              @if($row->pengajuan_magang_id)
                <a href="{{ route('dokumen.f7', $row->pengajuan_magang_id) }}" target="_blank" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold inline-flex items-center gap-1">
                  <span class="material-symbols-outlined text-[14px]">print</span>
                  <span>F7</span>
                </a>
              @else
                <span class="text-[11px] text-slate-400">Arsip</span>
              @endif
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="8" class="py-10 text-center text-slate-400">
              Belum ada data arsip nilai mahasiswa sesuai filter yang dipilih.
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
@endif
@endsection

