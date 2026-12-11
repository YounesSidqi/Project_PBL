@extends('layouts.app', [
  'title' => 'Form F6: Evaluasi Akademik - SIM-PKL',
  'pageTitle' => 'Form F6: Evaluasi Akademik',
  'breadcrumbParent' => 'Dosen Pembimbing',
  'activePage' => 'f6'
])

@section('content')
<!-- Header -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
  <h2 class="text-xl font-bold font-heading text-slate-900">Form F6: Evaluasi Akademik (60%)</h2>

  <div class="flex items-center gap-2">
    @if($selectedPengajuan && $evalF6)
      <a href="{{ route('dokumen.f6', $selectedPengajuan->id) }}" target="_blank" class="h-9 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 font-bold text-xs transition-colors inline-flex items-center gap-1.5 shadow-sm">
        <span class="material-symbols-outlined text-[16px]">print</span>
        <span>Cetak F6</span>
      </a>
    @endif

    @if($selectedPengajuan && $selectedPengajuan->nilai_akhir_fuzzy)
      <a href="{{ route('dokumen.f7', $selectedPengajuan->id) }}" target="_blank" class="h-9 px-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition-colors inline-flex items-center gap-1.5 shadow-sm">
        <span class="material-symbols-outlined text-[16px]">workspace_premium</span>
        <span>Cetak F7</span>
      </a>
    @endif
  </div>
</div>

@if(!$selectedPengajuan)
  <div class="text-center py-12 bg-white rounded-2xl border border-dashed border-slate-300 p-6 shadow-sm">
    <span class="material-symbols-outlined text-3xl text-slate-300 mb-2 block">school</span>
    <h3 class="text-sm font-bold text-slate-800">Belum Ada Mahasiswa Bimbingan</h3>
    <p class="text-xs text-slate-500 mt-1">Mahasiswa bimbingan akan ditetapkan oleh KPS.</p>
  </div>
@else

<!-- Pemilih Mahasiswa -->
<div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
  <div class="flex items-center gap-3.5">
    <div class="w-11 h-11 rounded-xl bg-[#0056B3] text-white flex items-center justify-center font-bold text-sm shrink-0">
      {{ strtoupper(substr($selectedPengajuan->mahasiswa->name, 0, 2)) }}
    </div>
    <div class="min-w-0">
      <h3 class="text-sm font-bold text-slate-900 truncate">{{ $selectedPengajuan->mahasiswa->name }}</h3>
      <div class="flex items-center gap-2 text-xs text-slate-500 mt-0.5 flex-wrap">
        <span class="font-mono font-semibold text-slate-700">NIM: {{ $selectedPengajuan->mahasiswa->identifier }}</span>
        <span>•</span>
        <span>{{ $selectedPengajuan->industri->nama_perusahaan ?? 'Perusahaan Mitra' }}</span>
      </div>
    </div>
  </div>

  <div class="flex items-center gap-3 w-full md:w-auto justify-between md:justify-end">
    @if($students->count() > 1)
      <select onchange="window.location.href='{{ route('form.f6.dosen') }}?pengajuan_id=' + this.value" class="h-9 px-3 rounded-xl border border-slate-200 text-xs font-semibold bg-slate-50 text-slate-700">
        @foreach($students as $st)
          <option value="{{ $st->id }}" {{ $selectedPengajuan->id === $st->id ? 'selected' : '' }}>
            {{ $st->mahasiswa->name }} ({{ $st->bimbingans->count() }}/8 Sesi) {{ $st->evaluasiF6 ? '✓' : '' }}
          </option>
        @endforeach
      </select>
    @endif

    <div class="px-3.5 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-center shrink-0">
      <span class="text-[10px] text-slate-400 font-bold uppercase block">Bimbingan</span>
      <span class="text-xs font-extrabold {{ $bimbingansCount >= 8 ? 'text-emerald-600' : 'text-amber-700' }}">
        {{ $bimbingansCount }}/8 Sesi
      </span>
    </div>
  </div>
</div>

<!-- Info Prasyarat 8 Sesi -->
@if($bimbingansCount < 8)
  <div class="bg-amber-50 border border-amber-200 rounded-xl p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-amber-900">
    <div class="flex items-center gap-2">
      <span class="material-symbols-outlined text-amber-600 text-[18px]">warning</span>
      <span>Mahasiswa baru menyelesaikan <strong>{{ $bimbingansCount }}/8 sesi bimbingan (Form F4)</strong>. Minimal 8 sesi diperlukan untuk kalkulasi nilai akhir.</span>
    </div>
    <a href="{{ route('form.f4.dosen', ['pengajuan_id' => $selectedPengajuan->id]) }}" class="font-bold text-amber-800 hover:underline shrink-0">
      Buka Form F4 →
    </a>
  </div>
@endif

@php
  $isLockedF6 = (bool) ($evalF6?->is_locked ?? false);
  $isWaitingIndustriF5 = ! $evalF5;
  $isDisabledF6 = $isLockedF6 || $isWaitingIndustriF5;
@endphp

@if($isWaitingIndustriF5)
  <div class="bg-amber-50 border border-amber-300 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-amber-950">
    <div class="flex items-center gap-2.5">
      <span class="material-symbols-outlined text-amber-600 text-[20px] shrink-0">lock_clock</span>
      <div>
        <strong class="block text-amber-900">Penilaian terkunci — menunggu pihak industri mengisi penilaian terlebih dahulu.</strong>
        <span class="text-amber-800">Form penilaian akhir (Form F6) akan terbuka secara otomatis setelah Pembimbing Industri menyimpan nilai Form F5 untuk mahasiswa ini.</span>
      </div>
    </div>
    <span class="px-2.5 py-1 rounded-full bg-amber-200/80 text-amber-900 font-bold text-[11px] shrink-0 self-start sm:self-auto">
      Menunggu F5 Industri
    </span>
  </div>
@elseif($isLockedF6)
  <div class="bg-rose-50 border border-rose-200 rounded-xl p-3.5 flex items-center justify-between gap-2 text-xs text-rose-900">
    <div class="flex items-center gap-2">
      <span class="material-symbols-outlined text-rose-600 text-[18px]">lock</span>
      <span><strong>Nilai Form F6 telah dikunci.</strong> Rincian nilai sudah bersifat final dan tidak dapat diubah lagi.</span>
    </div>
    @if($evalF6?->locked_at)
      <span class="text-[11px] font-mono text-rose-700 shrink-0">Dikunci: {{ $evalF6->locked_at->format('d M Y H:i') }}</span>
    @endif
  </div>
@elseif($evalF6)
  <div class="bg-amber-50 border border-amber-200 rounded-xl p-3.5 flex items-center justify-between gap-2 text-xs text-amber-900">
    <div class="flex items-center gap-2">
      <span class="material-symbols-outlined text-amber-600 text-[18px]">edit_note</span>
      <span>Nilai Form F6 sudah tersimpan tetapi <strong>belum dikunci</strong>. Anda masih dapat mengubah dan menyimpan ulang nilai, atau tekan <strong>Kunci Nilai F6</strong> jika sudah final.</span>
    </div>
  </div>
@endif

<!-- Form Evaluasi F6 -->
<div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-sm space-y-6 {{ $isWaitingIndustriF5 ? 'opacity-75' : '' }}">
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-100">
    <div>
      <h3 class="text-base font-bold font-heading text-slate-900">Rubrik Evaluasi Akademik KUK (Total Maksimal 100 | Bobot 60%)</h3>
      <p class="text-xs text-slate-500 mt-0.5">Pelaporan: <strong>5 – 10</strong> (Maks 30) • Presentasi: <strong>5 – 10</strong> (Maks 40) • Bimbingan: <strong>5 – 15</strong> (Maks 30).</p>
    </div>

    <div class="bg-blue-50/80 border border-blue-200 px-4 py-2.5 rounded-xl text-center min-w-[150px]">
      <span class="text-[10px] text-[#0056B3] uppercase font-bold block">Total Skor F6</span>
      <div class="flex items-baseline justify-center gap-1">
        <span id="live-average-display" class="text-2xl font-black font-heading text-[#0056B3]">
          {{ $evalF6 ? number_format($evalF6->rata_rata_f6, 1) : '88.5' }}
        </span>
        <span class="text-xs font-bold text-slate-500">/ 100</span>
      </div>
    </div>
  </div>

  @if($evalF6 && !$isDisabledF6)
    <form id="form-lock-f6" method="POST" action="{{ route('dosen.evaluasi_f6.lock', $selectedPengajuan->id) }}" class="hidden">
      @csrf
    </form>
  @endif

  <form method="POST" action="{{ route('dosen.evaluasi_f6.store', $selectedPengajuan->id) }}" id="form-f6-evaluation" class="space-y-6">
    @csrf

    <!-- A. Laporan PKL -->
    <div class="space-y-3">
      <h4 class="text-xs font-bold uppercase tracking-wider text-[#0056B3]">A. Pelaporan / Naskah Laporan PKL (KUK 1.1 – 1.3 | Rentang Poin: 5 – 10 | Maks: 30)</h4>
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="bg-slate-50 p-3 rounded-xl border border-slate-200/80">
          <label class="block text-xs font-bold text-slate-700 mb-1">1.1 Kesesuaian Judul &amp; Isi</label>
          <span class="block text-[10px] text-slate-400 mb-1.5">Rentang: 5 – 10</span>
          <input type="number" step="0.5" min="5" max="10" name="skor_kesesuaian_judul" required {{ $isDisabledF6 ? 'disabled readonly' : '' }} value="{{ old('skor_kesesuaian_judul', ($evalF6 && $evalF6->skor_kesesuaian_judul <= 10) ? $evalF6->skor_kesesuaian_judul : 9) }}" class="f6-score-input w-full text-sm rounded-lg border border-slate-300 bg-white disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed font-bold text-[#0056B3] p-2 text-center">
        </div>

        <div class="bg-slate-50 p-3 rounded-xl border border-slate-200/80">
          <label class="block text-xs font-bold text-slate-700 mb-1">1.2 Tata Bahasa &amp; EYD</label>
          <span class="block text-[10px] text-slate-400 mb-1.5">Rentang: 5 – 10</span>
          <input type="number" step="0.5" min="5" max="10" name="skor_tata_bahasa" required {{ $isDisabledF6 ? 'disabled readonly' : '' }} value="{{ old('skor_tata_bahasa', ($evalF6 && $evalF6->skor_tata_bahasa <= 10) ? $evalF6->skor_tata_bahasa : 8) }}" class="f6-score-input w-full text-sm rounded-lg border border-slate-300 bg-white disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed font-bold text-[#0056B3] p-2 text-center">
        </div>

        <div class="bg-slate-50 p-3 rounded-xl border border-slate-200/80">
          <label class="block text-xs font-bold text-slate-700 mb-1">1.3 Kepatuhan Format</label>
          <span class="block text-[10px] text-slate-400 mb-1.5">Rentang: 5 – 10</span>
          <input type="number" step="0.5" min="5" max="10" name="skor_format_laporan" required {{ $isDisabledF6 ? 'disabled readonly' : '' }} value="{{ old('skor_format_laporan', ($evalF6 && $evalF6->skor_format_laporan <= 10) ? $evalF6->skor_format_laporan : 8.5) }}" class="f6-score-input w-full text-sm rounded-lg border border-slate-300 bg-white disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed font-bold text-[#0056B3] p-2 text-center">
        </div>
      </div>
    </div>

    <!-- B. Presentasi & Ujian -->
    <div class="space-y-3">
      <h4 class="text-xs font-bold uppercase tracking-wider text-[#02796B]">B. Presentasi &amp; Penguasaan Materi (KUK 2.1 – 2.4 | Rentang Poin: 5 – 10 | Maks: 40)</h4>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-slate-50 p-3 rounded-xl border border-slate-200/80">
          <label class="block text-xs font-bold text-slate-700 mb-1">2.1 Penguasaan Materi</label>
          <span class="block text-[10px] text-slate-400 mb-1.5">Rentang: 5 – 10</span>
          <input type="number" step="0.5" min="5" max="10" name="skor_pengetahuan" required {{ $isDisabledF6 ? 'disabled readonly' : '' }} value="{{ old('skor_pengetahuan', ($evalF6 && $evalF6->skor_pengetahuan <= 10) ? $evalF6->skor_pengetahuan : 9) }}" class="f6-score-input w-full text-sm rounded-lg border border-slate-300 bg-white disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed font-bold text-[#02796B] p-2 text-center">
        </div>

        <div class="bg-slate-50 p-3 rounded-xl border border-slate-200/80">
          <label class="block text-xs font-bold text-slate-700 mb-1">2.2 Tanya Jawab</label>
          <span class="block text-[10px] text-slate-400 mb-1.5">Rentang: 5 – 10</span>
          <input type="number" step="0.5" min="5" max="10" name="skor_tanya_jawab" required {{ $isDisabledF6 ? 'disabled readonly' : '' }} value="{{ old('skor_tanya_jawab', ($evalF6 && $evalF6->skor_tanya_jawab <= 10) ? $evalF6->skor_tanya_jawab : 8.5) }}" class="f6-score-input w-full text-sm rounded-lg border border-slate-300 bg-white disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed font-bold text-[#02796B] p-2 text-center">
        </div>

        <div class="bg-slate-50 p-3 rounded-xl border border-slate-200/80">
          <label class="block text-xs font-bold text-slate-700 mb-1">2.3 Etika &amp; Sikap</label>
          <span class="block text-[10px] text-slate-400 mb-1.5">Rentang: 5 – 10</span>
          <input type="number" step="0.5" min="5" max="10" name="skor_etika" required {{ $isDisabledF6 ? 'disabled readonly' : '' }} value="{{ old('skor_etika', ($evalF6 && $evalF6->skor_etika <= 10) ? $evalF6->skor_etika : 9.5) }}" class="f6-score-input w-full text-sm rounded-lg border border-slate-300 bg-white disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed font-bold text-[#02796B] p-2 text-center">
        </div>

        <div class="bg-slate-50 p-3 rounded-xl border border-slate-200/80">
          <label class="block text-xs font-bold text-slate-700 mb-1">2.4 Justifikasi Solusi</label>
          <span class="block text-[10px] text-slate-400 mb-1.5">Rentang: 5 – 10</span>
          <input type="number" step="0.5" min="5" max="10" name="skor_justifikasi" required {{ $isDisabledF6 ? 'disabled readonly' : '' }} value="{{ old('skor_justifikasi', ($evalF6 && $evalF6->skor_justifikasi <= 10) ? $evalF6->skor_justifikasi : 8.5) }}" class="f6-score-input w-full text-sm rounded-lg border border-slate-300 bg-white disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed font-bold text-[#02796B] p-2 text-center">
        </div>
      </div>
    </div>

    <!-- C. Rutinitas Bimbingan -->
    <div class="space-y-3">
      <h4 class="text-xs font-bold uppercase tracking-wider text-purple-700">C. Bimbingan &amp; Progres (KUK 3.1 – 3.2 | Rentang Poin: 5 – 15 | Maks: 30)</h4>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div class="bg-slate-50 p-3 rounded-xl border border-slate-200/80">
          <label class="block text-xs font-bold text-slate-700 mb-1">3.1 Rutinitas Bimbingan (Min. 8 Sesi)</label>
          <span class="block text-[10px] text-slate-400 mb-1.5">Rentang: 5 – 15</span>
          <input type="number" step="0.5" min="5" max="15" name="skor_rutinitas_bimbingan" required {{ $isDisabledF6 ? 'disabled readonly' : '' }} value="{{ old('skor_rutinitas_bimbingan', ($evalF6 && $evalF6->skor_rutinitas_bimbingan <= 15) ? $evalF6->skor_rutinitas_bimbingan : 14) }}" class="f6-score-input w-full text-sm rounded-lg border border-slate-300 bg-white disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed font-bold text-purple-800 p-2 text-center">
        </div>

        <div class="bg-slate-50 p-3 rounded-xl border border-slate-200/80">
          <label class="block text-xs font-bold text-slate-700 mb-1">3.2 Progres Capaian Magang</label>
          <span class="block text-[10px] text-slate-400 mb-1.5">Rentang: 5 – 15</span>
          <input type="number" step="0.5" min="5" max="15" name="skor_progres" required {{ $isDisabledF6 ? 'disabled readonly' : '' }} value="{{ old('skor_progres', ($evalF6 && $evalF6->skor_progres <= 15) ? $evalF6->skor_progres : 13.5) }}" class="f6-score-input w-full text-sm rounded-lg border border-slate-300 bg-white disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed font-bold text-purple-800 p-2 text-center">
        </div>
      </div>
    </div>

    <!-- D. Catatan Dosen -->
    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        D. Catatan Evaluasi Dosen <span class="text-rose-500">*</span>
      </label>
      <textarea name="catatan_dosen" rows="3" required {{ $isDisabledF6 ? 'disabled readonly' : '' }} placeholder="Tuliskan catatan evaluasi atau revisi akhir laporan..." class="w-full text-xs rounded-xl border border-slate-300 p-3 disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed focus:ring-2 focus:ring-[#0056B3]/20 focus:border-[#0056B3]">{{ old('catatan_dosen', $evalF6?->catatan_dosen) }}</textarea>
    </div>

    <div class="flex flex-wrap items-center justify-end gap-2 pt-3 border-t border-slate-100">
      @if($evalF6)
        <a href="{{ route('dokumen.f6', $selectedPengajuan->id) }}" target="_blank" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs inline-flex items-center gap-1.5 transition-colors">
          <span class="material-symbols-outlined text-[16px]">print</span>
          <span>Cetak PDF</span>
        </a>
      @endif

      @if($isWaitingIndustriF5)
        <button type="button" disabled class="px-5 py-2.5 rounded-xl bg-slate-200 text-slate-500 font-bold text-xs inline-flex items-center gap-1.5 cursor-not-allowed">
          <span class="material-symbols-outlined text-[16px]">lock_clock</span>
          <span>Terkunci (Menunggu Nilai Industri)</span>
        </button>
      @elseif($isLockedF6)
        <span class="px-4 py-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 font-bold text-xs inline-flex items-center gap-1.5">
          <span class="material-symbols-outlined text-[16px]">lock</span>
          <span>Nilai F6 Terkunci</span>
        </span>
      @else
        <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#0056B3] hover:bg-[#00428A] text-white font-bold text-xs inline-flex items-center gap-1.5 shadow-sm transition-colors cursor-pointer">
          <span class="material-symbols-outlined text-[16px]">save</span>
          <span>{{ $evalF6 ? 'Simpan Perubahan F6' : 'Simpan Nilai F6' }}</span>
        </button>

        @if($evalF6)
          <button type="submit" form="form-lock-f6" onclick="return confirm('Kunci nilai Form F6 untuk {{ $selectedPengajuan->mahasiswa->name }}? Setelah dikunci, nilai tidak dapat diubah lagi.')" class="px-5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs inline-flex items-center gap-1.5 shadow-sm transition-colors cursor-pointer">
            <span class="material-symbols-outlined text-[16px]">lock</span>
            <span>Kunci Nilai F6</span>
          </button>
        @endif
      @endif
    </div>
  </form>
</div>

<!-- Kalkulasi Skor Akhir Fuzzy Logic -->
<div class="bg-slate-900 rounded-2xl p-5 sm:p-6 text-white shadow-md space-y-4">
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-white/10 pb-4">
    <div>
      <h3 class="text-base font-bold font-heading text-white">Kalkulasi Nilai Akhir (Metode Fuzzy Sugeno Orde-1)</h3>
      <p class="text-xs text-slate-300 mt-0.5">
        Penggabungan nilai F5 Industri (40%) dan F6 Dosen (60%) dengan metode Fuzzy Sugeno untuk menerbitkan nilai akhir Form F7 (Skala 100).
      </p>
    </div>

    @if($selectedPengajuan->nilai_akhir_fuzzy)
      @php
        $dosenFinalGrade = $selectedPengajuan->grade;
        $dosenGradeBadgeClass = match (true) {
          in_array($dosenFinalGrade, ['A', 'A-'], true) => 'bg-emerald-500/20 text-emerald-300 border-emerald-400/40',
          in_array($dosenFinalGrade, ['B+', 'B', 'B-'], true) => 'bg-sky-500/20 text-sky-300 border-sky-400/40',
          in_array($dosenFinalGrade, ['C+', 'C'], true) => 'bg-amber-500/20 text-amber-300 border-amber-400/40',
          default => 'bg-rose-500/20 text-rose-300 border-rose-400/40',
        };
      @endphp
      <div class="bg-white/10 border border-emerald-400/40 px-4 py-2.5 rounded-xl flex items-center gap-3 shrink-0">
        <div class="text-center">
          <span class="text-[10px] text-emerald-300 font-bold uppercase block">Skor Akhir</span>
          <div class="text-xl font-black font-heading text-emerald-300">{{ $selectedPengajuan->nilai_akhir_fuzzy }}</div>
          <span class="text-[10px] text-slate-300">{{ $selectedPengajuan->fuzzy_percentage ?? '86.4' }}%</span>
        </div>
        @if($dosenFinalGrade)
          <div class="border-l border-white/15 pl-3 text-center">
            <span class="text-[10px] text-slate-300 font-bold uppercase block">Grade</span>
            <span class="inline-block mt-0.5 px-2.5 py-0.5 rounded-lg border text-base font-black font-heading {{ $dosenGradeBadgeClass }}">
              {{ $dosenFinalGrade }}
            </span>
          </div>
        @endif
      </div>
    @endif
  </div>

  <div class="text-[11px] text-slate-300 bg-white/5 border border-white/10 rounded-xl px-3.5 py-2 flex flex-wrap items-center gap-x-3 gap-y-1">
    <span class="font-bold text-slate-200">Skala Grade:</span>
    <span><strong>A</strong> (81–100)</span>
    <span><strong>A-</strong> (76–80,9)</span>
    <span><strong>B+</strong> (72–75,9)</span>
    <span><strong>B</strong> (68–71,9)</span>
    <span><strong>B-</strong> (64–67,9)</span>
    <span><strong>C+</strong> (60–63,9)</span>
    <span><strong>C</strong> (56–59,9)</span>
    <span><strong>D</strong> (41–55,9)</span>
    <span><strong>E</strong> (01–40,9)</span>
  </div>

  <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
    <div class="bg-white/5 border border-white/10 p-3 rounded-xl">
      <span class="text-slate-400 block text-[10px] uppercase font-bold">1. Form F5 (Industri - 40%)</span>
      @if($evalF5)
        <strong class="text-emerald-400 font-bold block mt-0.5">Total Skor: {{ $evalF5->rata_rata_f5 }}/100</strong>
      @else
        <span class="text-rose-400 font-bold block mt-0.5">Belum Diisi</span>
      @endif
    </div>

    <div class="bg-white/5 border border-white/10 p-3 rounded-xl">
      <span class="text-slate-400 block text-[10px] uppercase font-bold">2. Form F6 (Dosen - 60%)</span>
      @if($evalF6)
        <strong class="text-emerald-400 font-bold block mt-0.5">Total Skor: {{ $evalF6->rata_rata_f6 }}/100</strong>
      @else
        <span class="text-amber-300 font-bold block mt-0.5">Belum Disimpan</span>
      @endif
    </div>

    <div class="bg-white/5 border border-white/10 p-3 rounded-xl">
      <span class="text-slate-400 block text-[10px] uppercase font-bold">3. Bimbingan F4 (Min. 8)</span>
      @if($bimbingansCount >= 8)
        <strong class="text-emerald-400 font-bold block mt-0.5">Terpenuhi ({{ $bimbingansCount }} Sesi)</strong>
      @else
        <span class="text-rose-400 font-bold block mt-0.5">Belum Memenuhi ({{ $bimbingansCount }}/8)</span>
      @endif
    </div>
  </div>

  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
    <p class="text-xs text-slate-300">
      @if(!$canTransmitFuzzy)
        <span class="text-amber-300 font-semibold">Lengkapi nilai F5, F6, dan minimal 8 sesi bimbingan F4 untuk mengaktifkan kalkulasi.</span>
      @else
        <span class="text-emerald-300 font-semibold">Semua prasyarat terpenuhi. Nilai akhir siap dikalkulasi.</span>
      @endif
    </p>

    <form method="POST" action="{{ route('dosen.kalkulasi-fuzzy', $selectedPengajuan->id) }}">
      @csrf
      <button type="submit" {{ !$canTransmitFuzzy ? 'disabled' : '' }} class="px-5 py-2.5 rounded-xl {{ $canTransmitFuzzy ? 'bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold cursor-pointer' : 'bg-slate-700 text-slate-400 cursor-not-allowed' }} text-xs inline-flex items-center gap-1.5 transition-colors">
        <span class="material-symbols-outlined text-[16px]">calculate</span>
        <span>Hitung Nilai Akhir (F7)</span>
      </button>
    </form>
  </div>
</div>
@endif

<script>
  function calculateF6Average() {
    const inputs = document.querySelectorAll('.f6-score-input');
    let total = 0;
    let count = 0;
    inputs.forEach(input => {
      const val = parseFloat(input.value);
      if (!isNaN(val)) {
        total += val;
        count++;
      }
    });
    if (count > 0) {
      const display = document.getElementById('live-average-display');
      if (display) {
        display.innerText = total.toFixed(1);
      }
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    const inputs = document.querySelectorAll('.f6-score-input');
    inputs.forEach(input => {
      input.addEventListener('input', calculateF6Average);
    });
    calculateF6Average();
  });
</script>
@endsection
