@extends('layouts.app', [
  'title' => 'Form F4: Bimbingan Dosen - SIM-PKL',
  'pageTitle' => 'Bimbingan Dosen Pembimbing (Form F4)',
  'breadcrumbParent' => 'Mahasiswa',
  'activePage' => 'f4'
])

@section('content')
<!-- Header -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
  <div>
    <h2 class="text-xl font-bold font-heading text-slate-900">Form F4: Buku Bimbingan Dosen</h2>
    <p class="text-xs text-slate-500 mt-0.5">Ajukan tanggal bimbingan, lengkapi catatan &amp; foto dokumentasi pertemuan (Pengajuan → Pending → Berjalan → Selesai).</p>
  </div>

  @if($pengajuan)
    <div class="flex items-center gap-2 self-start sm:self-auto flex-wrap">
      <a href="{{ route('dokumen.f4', $pengajuan->id) }}" target="_blank" class="h-9 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 font-bold text-xs transition-colors inline-flex items-center gap-1.5 shadow-sm">
        <span class="material-symbols-outlined text-[16px]">file_download</span>
        <span>Unduh PDF F4</span>
      </a>

      @if($dosenPembimbing)
        <button type="button" onclick="openCreateBimbinganModal()" class="h-9 px-3.5 rounded-xl bg-[#0056B3] hover:bg-[#00428A] text-white font-bold text-xs transition-colors inline-flex items-center gap-1.5 shadow-sm">
          <span class="material-symbols-outlined text-[16px]">calendar_add_on</span>
          <span>Ajukan Bimbingan</span>
        </button>
      @endif
    </div>
  @endif
</div>

@if($errors->any())
  <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
    <div class="font-bold flex items-center gap-1.5">
      <span class="material-symbols-outlined text-[16px]">error</span>
      <span>Mohon periksa kembali isian formulir:</span>
    </div>
    <ul class="list-disc list-inside space-y-0.5 pl-1">
      @foreach($errors->all() as $error)
        <li>{{ $error }}</li>
      @endforeach
    </ul>
  </div>
@endif

@if($revisiCount > 0)
  <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div class="flex items-start gap-2.5">
      <span class="material-symbols-outlined text-amber-600 text-[20px] mt-0.5 shrink-0">edit_calendar</span>
      <div>
        <h3 class="text-xs sm:text-sm font-bold">Ada {{ $revisiCount }} Jadwal Bimbingan yang Perlu Direvisi</h3>
        <p class="text-xs text-amber-800 mt-0.5">Dosen pembimbing meminta penyesuaian tanggal pertemuan bimbingan. Silakan baca catatan dari dosen lalu ubah jadwal di bawah ini.</p>
      </div>
    </div>
  </div>
@endif

<!-- Ringkasan Progres Bimbingan -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4">
  <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm flex items-center gap-3.5">
    <div class="w-11 h-11 rounded-xl bg-[#0056B3] text-white flex items-center justify-center font-bold text-sm shrink-0">
      {{ strtoupper(substr($dosenPembimbing?->name ?? 'D', 0, 2)) }}
    </div>
    <div class="min-w-0">
      <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Dosen Pembimbing</span>
      <h3 class="text-sm font-bold text-slate-800 truncate">{{ $dosenPembimbing?->name ?? 'Belum Ditetapkan' }}</h3>
      <span class="text-xs text-slate-500 font-mono">NIP: {{ $dosenPembimbing?->identifier ?? $dosenPembimbing?->nip ?? '-' }}</span>
    </div>
  </div>

  <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm flex items-center justify-between">
    <div>
      <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider block">Sesi Selesai</span>
      <div class="flex items-baseline gap-1 mt-0.5">
        <span class="text-2xl font-extrabold text-[#0056B3] font-heading">{{ $totalSessions }}</span>
        <span class="text-xs text-slate-500">/ 8 Sesi</span>
      </div>
      @if($pengajuanCount > 0 || $pendingCount > 0 || $berjalanCount > 0 || $revisiCount > 0)
        <div class="text-[11px] text-slate-500 flex items-center gap-1.5 flex-wrap mt-0.5">
          @if($pengajuanCount > 0) <span>{{ $pengajuanCount }} pengajuan</span> @endif
          @if($pendingCount > 0) <span class="text-indigo-600 font-semibold">{{ $pendingCount }} pending</span> @endif
          @if($berjalanCount > 0) <span class="text-[#02796B] font-semibold">{{ $berjalanCount }} berjalan</span> @endif
          @if($revisiCount > 0) <span class="text-amber-700 font-semibold">{{ $revisiCount }} revisi</span> @endif
        </div>
      @endif
    </div>
    <div class="w-10 h-10 rounded-xl bg-blue-50 text-[#0056B3] flex items-center justify-center">
      <span class="material-symbols-outlined text-[20px]">co_present</span>
    </div>
  </div>

  <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm flex items-center justify-between">
    <div>
      <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider block">Status Evaluasi Akhir</span>
      @if($totalSessions >= 8)
        <span class="text-sm font-bold text-emerald-600 block mt-0.5">Memenuhi Syarat</span>
        <span class="text-[11px] text-slate-500">Siap penilaian akhir (F6 &amp; F7)</span>
      @else
        <span class="text-sm font-bold text-amber-700 block mt-0.5">Kurang {{ 8 - $totalSessions }} Sesi</span>
        <span class="text-[11px] text-slate-500">Wajib minimal 8 sesi bimbingan selesai</span>
      @endif
    </div>
    <div class="w-10 h-10 rounded-xl {{ $totalSessions >= 8 ? 'bg-teal-50 text-[#02796B]' : 'bg-amber-50 text-amber-700' }} flex items-center justify-center">
      <span class="material-symbols-outlined text-[20px]">{{ $totalSessions >= 8 ? 'verified' : 'hourglass_top' }}</span>
    </div>
  </div>
</div>

<!-- Daftar Sesi Bimbingan -->
<div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm space-y-4">
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100">
    <div>
      <h3 class="text-sm font-bold font-heading text-slate-800">Riwayat &amp; Pengajuan Bimbingan</h3>
      <p class="text-[11px] text-slate-500 mt-0.5">Setiap pertemuan wajib menyertakan tanggal pertemuan, catatan pertemuan, progres laporan, dan foto dokumentasi.</p>
    </div>
    <span class="text-xs font-bold px-2.5 py-1 bg-slate-100 text-slate-700 rounded-lg self-start sm:self-auto">
      {{ $totalSessions }} Selesai / {{ $bimbingans->count() }} Total
    </span>
  </div>

  @if(!$pengajuan || !$dosenPembimbing)
    <div class="text-center py-10 bg-slate-50/60 rounded-xl border border-dashed border-slate-200">
      <span class="material-symbols-outlined text-3xl text-slate-300 mb-1.5 block">person_search</span>
      <h4 class="text-sm font-bold text-slate-700">Dosen Pembimbing Belum Ditetapkan</h4>
      <p class="text-xs text-slate-500 mt-0.5">Silakan ajukan dosen pembimbing pada Form F1 terlebih dahulu sebelum menjadwalkan sesi bimbingan.</p>
    </div>
  @elseif($bimbingans->isEmpty())
    <div class="text-center py-10 bg-slate-50/60 rounded-xl border border-dashed border-slate-200">
      <span class="material-symbols-outlined text-3xl text-slate-300 mb-1.5 block">history_edu</span>
      <h4 class="text-sm font-bold text-slate-700">Belum Ada Pengajuan atau Catatan Bimbingan</h4>
      <p class="text-xs text-slate-500 mt-0.5">Klik tombol "Ajukan Bimbingan" di atas untuk mengisi tanggal pertemuan, catatan, dan foto dokumentasi.</p>
    </div>
  @else
    <div class="space-y-3">
      @foreach($bimbingans as $sesi)
        @php
          $isSelesai = $sesi->isCompleted();
          $isBerjalan = $sesi->status === 'berjalan';
          $isPending = $sesi->status === 'pending';
          $isRevisi = $sesi->status === 'revisi';
          $canEdit = $sesi->isEditableByMahasiswa();

          $stepIndex = match (true) {
            $isSelesai => 4,
            $isBerjalan => 3,
            $isPending => 2,
            default => 1,
          };

          $badgeClass = match (true) {
            $isSelesai => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            $isBerjalan => 'bg-teal-50 text-[#02796B] border-teal-300',
            $isPending => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            $isRevisi => 'bg-amber-50 text-amber-800 border-amber-300',
            default => 'bg-blue-50 text-[#0056B3] border-blue-200',
          };

          $badgeLabel = match (true) {
            $isSelesai => 'Selesai',
            $isBerjalan => 'Berjalan',
            $isPending => 'Pending',
            $isRevisi => 'Revisi Jadwal',
            default => 'Pengajuan',
          };

          $numBg = match (true) {
            $isSelesai => 'bg-emerald-600',
            $isBerjalan => 'bg-[#02796B]',
            $isPending => 'bg-indigo-600',
            $isRevisi => 'bg-amber-600',
            default => 'bg-[#0056B3]',
          };

          $cardBorder = match (true) {
            $isBerjalan => 'border-teal-300 bg-teal-50/30',
            $isPending => 'border-indigo-200 bg-indigo-50/20',
            $isRevisi => 'border-amber-300 bg-amber-50/30',
            default => 'border-slate-200/80 bg-slate-50/70',
          };

          $linkedDeskripsi = $sesi->deskripsi_jadwal
            ? preg_replace(
                '/(https?:\/\/[^\s<]+)/i',
                '<a href="$1" target="_blank" rel="noopener noreferrer" class="underline font-semibold text-[#0056B3] hover:text-[#00428A] break-all">$1</a>',
                e($sesi->deskripsi_jadwal)
              )
            : null;
        @endphp
        <div class="p-4 rounded-xl border {{ $cardBorder }} flex gap-3.5 items-start">
          <div class="w-9 h-9 rounded-xl {{ $numBg }} text-white font-bold text-xs flex items-center justify-center shrink-0">
            #{{ $sesi->sesi_ke }}
          </div>
          <div class="flex-1 min-w-0 space-y-2.5">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2">
              <div class="space-y-1">
                <div class="flex items-center gap-2 flex-wrap">
                  <h4 class="font-bold text-slate-800 text-sm">{{ $sesi->materi_bimbingan }}</h4>
                  <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $badgeClass }} inline-flex items-center gap-1">
                    @if($isBerjalan)
                      <span class="w-1.5 h-1.5 rounded-full bg-[#02796B] animate-pulse"></span>
                    @endif
                    {{ $badgeLabel }}
                  </span>
                </div>
                <div class="flex items-center gap-2.5 flex-wrap text-xs text-slate-500">
                  <span class="inline-flex items-center gap-1 font-mono font-medium text-slate-600">
                    <span class="material-symbols-outlined text-[14px] text-slate-400">calendar_today</span>
                    {{ \Carbon\Carbon::parse($sesi->tanggal_bimbingan)->translatedFormat('d M Y') }}
                  </span>
                </div>
              </div>

              @if($canEdit)
                <div class="flex items-center gap-2 shrink-0 flex-wrap">
                  <button
                    type="button"
                    onclick="openEditBimbinganModal(this)"
                    data-action="{{ route('bimbingan_f4.update', $sesi->id) }}"
                    data-sesi="{{ $sesi->sesi_ke }}"
                    data-tanggal="{{ \Carbon\Carbon::parse($sesi->tanggal_bimbingan)->format('Y-m-d') }}"
                    data-materi="{{ $sesi->materi_bimbingan }}"
                    data-catatan-pertemuan="{{ $sesi->catatan_pertemuan ?? '' }}"
                    data-progres="{{ $sesi->progres_laporan ?? '' }}"
                    data-has-foto="{{ $sesi->foto_pertemuan ? '1' : '0' }}"
                    data-foto-url="{{ $sesi->foto_pertemuan ? route('bimbingan_f4.foto', $sesi->id) : '' }}"
                    data-catatan-revisi="{{ $sesi->catatan_revisi_jadwal ?? '' }}"
                    class="px-3 py-1.5 rounded-lg text-xs font-bold inline-flex items-center gap-1 transition-colors {{ $isRevisi ? 'bg-amber-600 hover:bg-amber-700 text-white shadow-sm' : 'bg-white hover:bg-slate-100 text-slate-700 border border-slate-200' }}"
                  >
                    <span class="material-symbols-outlined text-[14px]">edit_calendar</span>
                    <span>{{ $isRevisi ? 'Revisi Tanggal & Data' : 'Ubah Pengajuan' }}</span>
                  </button>

                  <form method="POST" action="{{ route('bimbingan_f4.destroy', $sesi->id) }}" onsubmit="return confirm('Batalkan pengajuan bimbingan sesi ke-{{ $sesi->sesi_ke }}?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-rose-600 hover:bg-rose-50 inline-flex items-center gap-0.5 transition-colors">
                      <span class="material-symbols-outlined text-[14px]">delete</span>
                      <span>Batalkan</span>
                    </button>
                  </form>
                </div>
              @endif
            </div>

            <!-- 4-Tahap Status Progress -->
            <div class="grid grid-cols-4 gap-1.5 pt-1">
              @foreach([1 => 'Pengajuan', 2 => 'Pending', 3 => 'Berjalan', 4 => 'Selesai'] as $idx => $stepName)
                @php
                  $reached = $stepIndex >= $idx;
                  $isCurrent = $stepIndex === $idx;
                  $barColor = match (true) {
                    $idx === 1 && $isRevisi => 'bg-amber-500',
                    $reached && $isSelesai => 'bg-emerald-500',
                    $reached && $isBerjalan => 'bg-[#02796B]',
                    $reached && $isPending => 'bg-indigo-500',
                    $reached => 'bg-[#0056B3]',
                    default => 'bg-slate-200',
                  };
                  $textColor = $isCurrent ? 'text-slate-800 font-bold' : ($reached ? 'text-slate-600 font-semibold' : 'text-slate-400');
                @endphp
                <div class="space-y-1">
                  <div class="h-1.5 rounded-full {{ $barColor }}"></div>
                  <span class="text-[10px] block truncate {{ $textColor }}">{{ $stepName }}</span>
                </div>
              @endforeach
            </div>

            @if($isRevisi && $sesi->catatan_revisi_jadwal)
              <div class="p-3 rounded-xl bg-amber-100/70 border border-amber-300 text-amber-950 text-xs space-y-1">
                <div class="font-bold flex items-center gap-1.5 text-amber-900">
                  <span class="material-symbols-outlined text-[16px]">event_busy</span>
                  <span>Catatan Ketersediaan Jadwal dari Dosen:</span>
                </div>
                <p class="leading-relaxed whitespace-pre-line">{{ $sesi->catatan_revisi_jadwal }}</p>
              </div>
            @endif

            @if($linkedDeskripsi)
              <div class="p-3 rounded-xl bg-indigo-50/80 border border-indigo-200 text-slate-800 text-xs space-y-1">
                <div class="font-bold flex items-center gap-1.5 text-indigo-800">
                  <span class="material-symbols-outlined text-[16px]">videocam</span>
                  <span>Pesan / Link Bimbingan dari Dosen:</span>
                </div>
                <div class="leading-relaxed whitespace-pre-line">{!! $linkedDeskripsi !!}</div>
              </div>
            @endif

            @if($sesi->catatan_pertemuan)
              <div class="text-xs text-slate-700 bg-white px-3 py-2.5 rounded-lg border border-slate-200/70 space-y-1">
                <span class="font-bold text-slate-800 block">Catatan Pertemuan:</span>
                <p class="whitespace-pre-line leading-relaxed text-slate-600">{{ $sesi->catatan_pertemuan }}</p>
              </div>
            @endif

            @if($sesi->foto_pertemuan)
              <div class="bg-white p-3 rounded-xl border border-slate-200/70 space-y-2">
                <div class="flex items-center justify-between gap-2">
                  <span class="text-xs font-bold text-slate-700 inline-flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[15px] text-[#0056B3]">photo_camera</span>
                    <span>Foto Dokumentasi Pertemuan</span>
                  </span>
                  <a href="{{ route('bimbingan_f4.foto', $sesi->id) }}" target="_blank" class="text-[11px] font-bold text-[#0056B3] hover:underline inline-flex items-center gap-1">
                    <span class="material-symbols-outlined text-[14px]">open_in_new</span>
                    <span>Lihat Ukuran Penuh</span>
                  </a>
                </div>
                <a href="{{ route('bimbingan_f4.foto', $sesi->id) }}" target="_blank" class="block w-full max-w-xs overflow-hidden rounded-lg border border-slate-200 hover:opacity-95 transition-opacity">
                  <img src="{{ route('bimbingan_f4.foto', $sesi->id) }}" alt="Dokumentasi Bimbingan Sesi #{{ $sesi->sesi_ke }}" class="w-full h-40 object-cover">
                </a>
              </div>
            @endif

            @if($sesi->progres_laporan)
              <p class="text-xs text-slate-600 bg-white px-3 py-2 rounded-lg border border-slate-200/60">
                <span class="font-semibold text-slate-700">Progres:</span> {{ $sesi->progres_laporan }}
              </p>
            @endif

            @if($sesi->catatan_dosen)
              <p class="text-xs text-slate-600 bg-white px-3 py-2 rounded-lg border border-slate-200/60">
                <span class="font-semibold text-slate-700">Arahan Dosen:</span> {{ $sesi->catatan_dosen }}
              </p>
            @endif
          </div>
        </div>
      @endforeach
    </div>
  @endif
</div>

<!-- Modal Ajukan Bimbingan (Mahasiswa) -->
@if($pengajuan && $dosenPembimbing)
  <div id="modalAjukanBimbinganF4" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-lg w-full p-5 shadow-2xl border border-slate-100 animate-scale-up max-h-[90vh] overflow-y-auto">
      <div class="flex items-center justify-between pb-3 border-b border-slate-100">
        <div>
          <h3 class="text-sm font-bold text-slate-800">Ajukan Bimbingan Dosen (Form F4)</h3>
          <p class="text-[11px] text-slate-500 mt-0.5">Kepada: {{ $dosenPembimbing->name }}</p>
        </div>
        <button type="button" onclick="closeCreateBimbinganModal()" class="text-slate-400 hover:text-slate-600">
          <span class="material-symbols-outlined text-[18px]">close</span>
        </button>
      </div>

      <form method="POST" action="{{ route('bimbingan_f4.store', $pengajuan->id) }}" enctype="multipart/form-data" class="space-y-3.5 mt-4">
        @csrf
        <div>
          <label for="create_tanggal_bimbingan" class="block text-xs font-bold text-slate-700 mb-1">Tanggal Pertemuan <span class="text-rose-500">*</span></label>
          <input id="create_tanggal_bimbingan" type="date" name="tanggal_bimbingan" value="{{ old('tanggal_bimbingan', date('Y-m-d')) }}" required class="w-full text-xs rounded-xl border border-slate-300 p-2.5 shadow-sm focus:border-[#0056B3] focus:ring-[#0056B3]">
        </div>

        <div>
          <label for="create_materi_bimbingan" class="block text-xs font-bold text-slate-700 mb-1">Materi / Topik Bimbingan <span class="text-rose-500">*</span></label>
          <input id="create_materi_bimbingan" type="text" name="materi_bimbingan" value="{{ old('materi_bimbingan') }}" placeholder="Contoh: Asistensi Bab III Metodologi" required class="w-full text-xs rounded-xl border border-slate-300 p-2.5 shadow-sm focus:border-[#0056B3] focus:ring-[#0056B3]">
        </div>

        <div>
          <label for="create_catatan_pertemuan" class="block text-xs font-bold text-slate-700 mb-1">Catatan Pertemuan <span class="text-rose-500">*</span></label>
          <textarea id="create_catatan_pertemuan" name="catatan_pertemuan" rows="3" required placeholder="Tuliskan ringkasan bahasan, pertanyaan, atau hasil diskusi pertemuan bimbingan..." class="w-full text-xs rounded-xl border border-slate-300 p-2.5 shadow-sm focus:border-[#0056B3] focus:ring-[#0056B3]">{{ old('catatan_pertemuan') }}</textarea>
        </div>

        <div>
          <label for="create_progres_laporan" class="block text-xs font-bold text-slate-700 mb-1">Progres Laporan <span class="text-rose-500">*</span></label>
          <textarea id="create_progres_laporan" name="progres_laporan" rows="2" required placeholder="Contoh: Draft Bab III selesai 70%, siap direview" class="w-full text-xs rounded-xl border border-slate-300 p-2.5 shadow-sm focus:border-[#0056B3] focus:ring-[#0056B3]">{{ old('progres_laporan') }}</textarea>
        </div>

        <div>
          <label for="create_foto_pertemuan" class="block text-xs font-bold text-slate-700 mb-1">Foto Dokumentasi Pertemuan <span class="text-rose-500">*</span></label>
          <input id="create_foto_pertemuan" type="file" name="foto_pertemuan" accept="image/jpeg,image/png,image/webp" required onchange="previewSelectedImage(this, 'create_foto_preview_wrap', 'create_foto_preview')" class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-[#0056B3] hover:file:bg-blue-100 border border-slate-300 rounded-xl p-1.5 bg-slate-50">
          <span class="text-[11px] text-slate-400 mt-1 block">Format: JPG, PNG, atau WEBP (Maks. 5MB).</span>
          <div id="create_foto_preview_wrap" class="hidden mt-2">
            <img id="create_foto_preview" src="" alt="Pratinjau Foto Pertemuan" class="w-full max-h-44 object-cover rounded-xl border border-slate-200">
          </div>
        </div>

        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
          <button type="button" onclick="closeCreateBimbinganModal()" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">
            Batal
          </button>
          <button type="submit" class="px-4 py-2 rounded-xl bg-[#0056B3] hover:bg-[#00428A] text-white text-xs font-bold shadow-sm inline-flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[15px]">send</span>
            <span>Kirim Pengajuan</span>
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Revisi / Ubah Bimbingan (Mahasiswa) -->
  <div id="modalEditBimbinganF4" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-lg w-full p-5 shadow-2xl border border-slate-100 animate-scale-up max-h-[90vh] overflow-y-auto">
      <div class="flex items-center justify-between pb-3 border-b border-slate-100">
        <div>
          <h3 class="text-sm font-bold text-slate-800">Ubah Pengajuan Bimbingan (<span id="editBimbinganSesiLabel">Sesi #1</span>)</h3>
          <p class="text-[11px] text-slate-500 mt-0.5">Sesuaikan tanggal pertemuan, catatan, dan dokumentasi lalu ajukan ulang ke dosen.</p>
        </div>
        <button type="button" onclick="closeEditBimbinganModal()" class="text-slate-400 hover:text-slate-600">
          <span class="material-symbols-outlined text-[18px]">close</span>
        </button>
      </div>

      <div id="editCatatanRevisiBox" class="hidden mt-3.5 p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs space-y-1">
        <div class="font-bold flex items-center gap-1.5 text-amber-800">
          <span class="material-symbols-outlined text-[15px]">info</span>
          <span>Pesan Ketersediaan dari Dosen:</span>
        </div>
        <p id="editCatatanRevisiText" class="leading-relaxed whitespace-pre-line"></p>
      </div>

      <form id="formEditBimbinganF4" method="POST" action="#" enctype="multipart/form-data" class="space-y-3.5 mt-4">
        @csrf
        @method('PUT')

        <div>
          <label for="edit_tanggal_bimbingan" class="block text-xs font-bold text-slate-700 mb-1">Tanggal Pertemuan Baru <span class="text-rose-500">*</span></label>
          <input id="edit_tanggal_bimbingan" type="date" name="tanggal_bimbingan" required class="w-full text-xs rounded-xl border border-slate-300 p-2.5 shadow-sm focus:border-[#0056B3] focus:ring-[#0056B3]">
        </div>

        <div>
          <label for="edit_materi_bimbingan" class="block text-xs font-bold text-slate-700 mb-1">Materi / Topik Bimbingan <span class="text-rose-500">*</span></label>
          <input id="edit_materi_bimbingan" type="text" name="materi_bimbingan" required class="w-full text-xs rounded-xl border border-slate-300 p-2.5 shadow-sm focus:border-[#0056B3] focus:ring-[#0056B3]">
        </div>

        <div>
          <label for="edit_catatan_pertemuan" class="block text-xs font-bold text-slate-700 mb-1">Catatan Pertemuan <span class="text-rose-500">*</span></label>
          <textarea id="edit_catatan_pertemuan" name="catatan_pertemuan" rows="3" required class="w-full text-xs rounded-xl border border-slate-300 p-2.5 shadow-sm focus:border-[#0056B3] focus:ring-[#0056B3]"></textarea>
        </div>

        <div>
          <label for="edit_progres_laporan" class="block text-xs font-bold text-slate-700 mb-1">Progres Laporan <span class="text-rose-500">*</span></label>
          <textarea id="edit_progres_laporan" name="progres_laporan" rows="2" required class="w-full text-xs rounded-xl border border-slate-300 p-2.5 shadow-sm focus:border-[#0056B3] focus:ring-[#0056B3]"></textarea>
        </div>

        <div>
          <label for="edit_foto_pertemuan" class="block text-xs font-bold text-slate-700 mb-1">Foto Dokumentasi Pertemuan <span id="edit_foto_req_mark" class="text-rose-500">*</span></label>
          <input id="edit_foto_pertemuan" type="file" name="foto_pertemuan" accept="image/jpeg,image/png,image/webp" required onchange="previewSelectedImage(this, 'edit_foto_preview_wrap', 'edit_foto_preview')" class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-[#0056B3] hover:file:bg-blue-100 border border-slate-300 rounded-xl p-1.5 bg-slate-50">
          <span id="edit_foto_help" class="text-[11px] text-slate-400 mt-1 block">Format: JPG, PNG, atau WEBP (Maks. 5MB).</span>
          <div id="edit_foto_preview_wrap" class="hidden mt-2">
            <img id="edit_foto_preview" src="" alt="Pratinjau Foto Pertemuan" class="w-full max-h-44 object-cover rounded-xl border border-slate-200">
          </div>
        </div>

        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
          <button type="button" onclick="closeEditBimbinganModal()" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">
            Batal
          </button>
          <button type="submit" class="px-4 py-2 rounded-xl bg-[#0056B3] hover:bg-[#00428A] text-white text-xs font-bold shadow-sm inline-flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[15px]">send</span>
            <span>Ajukan Ulang Jadwal</span>
          </button>
        </div>
      </form>
    </div>
  </div>
@endif
@endsection

@push('scripts')
<script>
  function previewSelectedImage(input, wrapId, imgId) {
    const wrap = document.getElementById(wrapId);
    const img = document.getElementById(imgId);
    if (!wrap || !img) return;

    if (input.files && input.files[0]) {
      const reader = new FileReader();
      reader.onload = function (e) {
        img.src = e.target.result;
        wrap.classList.remove('hidden');
      };
      reader.readAsDataURL(input.files[0]);
    }
  }

  function openCreateBimbinganModal() {
    document.getElementById('modalAjukanBimbinganF4')?.classList.remove('hidden');
  }

  function closeCreateBimbinganModal() {
    document.getElementById('modalAjukanBimbinganF4')?.classList.add('hidden');
  }

  function openEditBimbinganModal(button) {
    const modal = document.getElementById('modalEditBimbinganF4');
    const form = document.getElementById('formEditBimbinganF4');
    if (!modal || !form) return;

    form.action = button.getAttribute('data-action') || '#';
    document.getElementById('editBimbinganSesiLabel').textContent = 'Sesi #' + (button.getAttribute('data-sesi') || '');
    document.getElementById('edit_tanggal_bimbingan').value = button.getAttribute('data-tanggal') || '';
    document.getElementById('edit_materi_bimbingan').value = button.getAttribute('data-materi') || '';
    document.getElementById('edit_catatan_pertemuan').value = button.getAttribute('data-catatan-pertemuan') || '';
    document.getElementById('edit_progres_laporan').value = button.getAttribute('data-progres') || '';

    const hasFoto = button.getAttribute('data-has-foto') === '1';
    const fotoUrl = button.getAttribute('data-foto-url') || '';
    const fotoInput = document.getElementById('edit_foto_pertemuan');
    const fotoWrap = document.getElementById('edit_foto_preview_wrap');
    const fotoImg = document.getElementById('edit_foto_preview');
    const fotoHelp = document.getElementById('edit_foto_help');

    fotoInput.value = '';
    if (hasFoto && fotoUrl) {
      fotoInput.removeAttribute('required');
      fotoImg.src = fotoUrl;
      fotoWrap.classList.remove('hidden');
      fotoHelp.textContent = 'Foto dokumentasi saat ini sudah tersimpan. Pilih file baru jika ingin menggantinya (JPG/PNG/WEBP, maks. 5MB).';
    } else {
      fotoInput.setAttribute('required', 'required');
      fotoImg.src = '';
      fotoWrap.classList.add('hidden');
      fotoHelp.textContent = 'Wajib mengunggah foto dokumentasi pertemuan (JPG/PNG/WEBP, maks. 5MB).';
    }

    const catatanRevisi = (button.getAttribute('data-catatan-revisi') || '').trim();
    const catatanBox = document.getElementById('editCatatanRevisiBox');
    const catatanText = document.getElementById('editCatatanRevisiText');
    if (catatanRevisi) {
      catatanText.textContent = catatanRevisi;
      catatanBox.classList.remove('hidden');
    } else {
      catatanText.textContent = '';
      catatanBox.classList.add('hidden');
    }

    modal.classList.remove('hidden');
  }

  function closeEditBimbinganModal() {
    document.getElementById('modalEditBimbinganF4')?.classList.add('hidden');
  }
</script>
@endpush
