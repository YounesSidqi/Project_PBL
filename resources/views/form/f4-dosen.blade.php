@extends('layouts.app', [
  'title' => 'Form F4: Buku Bimbingan - SIM-PKL',
  'pageTitle' => 'Form F4: Buku Bimbingan',
  'breadcrumbParent' => 'Dosen Pembimbing',
  'activePage' => 'f4'
])

@section('content')
<!-- Header -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
  <div>
    <h2 class="text-xl font-bold font-heading text-slate-900">Form F4: Buku Bimbingan Akademik</h2>
    <p class="text-xs text-slate-500 mt-0.5">Kelola pengajuan jadwal, kirim link Zoom/deskripsi, mulai, dan selesaikan bimbingan (Pengajuan → Pending → Berjalan → Selesai).</p>
  </div>

  @if($selectedPengajuan)
    <div class="flex items-center gap-2">
      <a href="{{ route('dokumen.f4', $selectedPengajuan->id) }}" target="_blank" class="h-9 px-3.5 rounded-xl bg-white border border-slate-200 text-slate-700 text-xs font-bold hover:bg-slate-50 transition-colors inline-flex items-center gap-1.5 shadow-sm">
        <span class="material-symbols-outlined text-[16px]">file_download</span>
        <span>Unduh PDF</span>
      </a>

      <button type="button" onclick="document.getElementById('modalAddBimbinganF4').classList.remove('hidden')" class="h-9 px-3.5 rounded-xl bg-[#0056B3] hover:bg-[#00428A] text-white font-bold text-xs transition-colors inline-flex items-center gap-1.5 shadow-sm">
        <span class="material-symbols-outlined text-[16px]">add</span>
        <span>Catat Sesi Bimbingan</span>
      </button>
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

<!-- Pemilih Mahasiswa -->
<div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
  <div class="flex items-center gap-3.5">
    <div class="w-11 h-11 rounded-xl bg-[#0056B3] text-white flex items-center justify-center font-bold text-sm shrink-0">
      {{ strtoupper(substr($selectedPengajuan?->mahasiswa?->name ?? 'M', 0, 2)) }}
    </div>
    <div>
      <div class="flex items-center gap-2 flex-wrap">
        <h3 class="text-sm font-bold text-slate-800">{{ $selectedPengajuan?->mahasiswa?->name ?? 'Belum Ada Mahasiswa Bimbingan' }}</h3>
        @if($selectedPengajuan)
          <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[11px] font-mono font-semibold">
            NIM: {{ $selectedPengajuan->mahasiswa?->identifier ?? $selectedPengajuan->mahasiswa?->nim ?? '-' }}
          </span>
        @endif
      </div>
      <p class="text-xs text-slate-500 mt-0.5">
        {{ $selectedPengajuan?->industri?->nama_perusahaan ?? $selectedPengajuan?->nama_perusahaan ?? '-' }}
      </p>
    </div>
  </div>

  <div class="flex items-center gap-3 w-full md:w-auto justify-between md:justify-end flex-wrap">
    @if($students->count() > 1)
      <select onchange="window.location.href='{{ route('form.f4.dosen') }}?pengajuan_id=' + this.value" class="h-9 px-3 rounded-xl border border-slate-200 text-xs font-semibold bg-slate-50 text-slate-700">
        @foreach($students as $st)
          @php
            $stPengajuanBimb = $st->bimbingans->where('status', 'pengajuan')->count();
            $stBerjalanBimb = $st->bimbingans->where('status', 'berjalan')->count();
          @endphp
          <option value="{{ $st->id }}" {{ ($selectedPengajuan && $selectedPengajuan->id == $st->id) ? 'selected' : '' }}>
            {{ $st->mahasiswa->name }} ({{ $st->industri?->nama_perusahaan ?? $st->nama_perusahaan ?? 'PKL' }}){{ $stPengajuanBimb > 0 ? " — {$stPengajuanBimb} Pengajuan" : '' }}{{ $stBerjalanBimb > 0 ? ' — Berjalan' : '' }}
          </option>
        @endforeach
      </select>
    @endif

    <div class="px-3.5 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-center shrink-0">
      <span class="text-[10px] text-slate-400 font-bold uppercase block">Progres Selesai</span>
      <span class="text-xs font-extrabold {{ $totalSessions >= 8 ? 'text-emerald-600' : 'text-amber-700' }}">{{ $totalSessions }}/8 Sesi</span>
    </div>
  </div>
</div>

<!-- Daftar Sesi Bimbingan -->
<div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm space-y-4">
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100">
    <div class="flex items-center gap-2 flex-wrap">
      <h3 class="text-sm font-bold font-heading text-slate-800">Riwayat &amp; Pengajuan Bimbingan (Form F4)</h3>
      @if($pengajuanCount > 0)
        <span class="px-2 py-0.5 rounded-full bg-blue-50 text-[#0056B3] border border-blue-200 text-[11px] font-bold">
          {{ $pengajuanCount }} Pengajuan
        </span>
      @endif
      @if($pendingCount > 0)
        <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 text-[11px] font-bold">
          {{ $pendingCount }} Pending
        </span>
      @endif
      @if($berjalanCount > 0)
        <span class="px-2 py-0.5 rounded-full bg-teal-50 text-[#02796B] border border-teal-200 text-[11px] font-bold">
          {{ $berjalanCount }} Berjalan
        </span>
      @endif
      @if($revisiCount > 0)
        <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-[11px] font-bold">
          {{ $revisiCount }} Revisi Jadwal
        </span>
      @endif
    </div>
    <span class="text-xs font-bold px-2.5 py-1 {{ $totalSessions >= 8 ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }} rounded-lg self-start sm:self-auto">
      {{ $totalSessions >= 8 ? 'Syarat 8 Sesi Terpenuhi' : 'Kurang ' . (8 - $totalSessions) . ' Sesi Selesai' }}
    </span>
  </div>

  @if($bimbingans->isEmpty())
    <div class="text-center py-10 bg-slate-50/60 rounded-xl border border-dashed border-slate-200">
      <span class="material-symbols-outlined text-3xl text-slate-300 mb-1.5 block">history_edu</span>
      <h4 class="text-sm font-bold text-slate-700">Belum Ada Sesi Bimbingan</h4>
      <p class="text-xs text-slate-500 mt-0.5">Pengajuan bimbingan dari mahasiswa akan muncul di sini, atau klik "Catat Sesi Bimbingan" untuk mencatat langsung.</p>
    </div>
  @else
    <div class="space-y-3">
      @foreach($bimbingans as $sesi)
        @php
          $isSelesai = $sesi->isCompleted();
          $isBerjalan = $sesi->status === 'berjalan';
          $isPending = $sesi->status === 'pending';
          $isRevisi = $sesi->status === 'revisi';
          $isPengajuan = $sesi->status === 'pengajuan';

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

          $cardBg = match (true) {
            $isBerjalan => 'bg-teal-50/30 border-teal-300',
            $isPending => 'bg-indigo-50/25 border-indigo-200',
            $isRevisi => 'bg-amber-50/30 border-amber-200',
            $isPengajuan => 'bg-blue-50/30 border-blue-200',
            default => 'bg-slate-50/70 border-slate-200/80',
          };

          $linkedDeskripsi = $sesi->deskripsi_jadwal
            ? preg_replace(
                '/(https?:\/\/[^\s<]+)/i',
                '<a href="$1" target="_blank" rel="noopener noreferrer" class="underline font-semibold text-[#0056B3] hover:text-[#00428A] break-all">$1</a>',
                e($sesi->deskripsi_jadwal)
              )
            : null;
        @endphp
        <div class="{{ $cardBg }} p-4 rounded-xl border flex gap-3.5 items-start">
          <div class="w-9 h-9 rounded-xl {{ $numBg }} text-white font-bold text-xs flex items-center justify-center shrink-0">
            #{{ $sesi->sesi_ke }}
          </div>
          <div class="flex-1 min-w-0 space-y-2.5">
            <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-2">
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
                  @if($sesi->jam_bimbingan)
                    <span class="inline-flex items-center gap-1 font-mono font-semibold text-[#0056B3] bg-blue-50 px-2 py-0.5 rounded-md border border-blue-100">
                      <span class="material-symbols-outlined text-[14px]">schedule</span>
                      {{ $sesi->jam_bimbingan }} WIB
                    </span>
                  @endif
                </div>
              </div>

              <div class="flex items-center gap-2 shrink-0 flex-wrap">
                @if($isPengajuan || $isRevisi)
                  <button
                    type="button"
                    onclick="openApproveBimbinganModal(this)"
                    data-action="{{ route('bimbingan_f4.approve', $sesi->id) }}"
                    data-sesi="{{ $sesi->sesi_ke }}"
                    data-tanggal="{{ \Carbon\Carbon::parse($sesi->tanggal_bimbingan)->translatedFormat('d M Y') }}"
                    data-jam="{{ $sesi->jam_bimbingan ? $sesi->jam_bimbingan . ' WIB' : '-' }}"
                    data-materi="{{ $sesi->materi_bimbingan }}"
                    class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold inline-flex items-center gap-1 shadow-sm transition-colors"
                  >
                    <span class="material-symbols-outlined text-[15px]">event_available</span>
                    <span>ACC Waktu</span>
                  </button>

                  <button
                    type="button"
                    onclick="openRevisiJadwalModal(this)"
                    data-action="{{ route('bimbingan_f4.revisi_jadwal', $sesi->id) }}"
                    data-sesi="{{ $sesi->sesi_ke }}"
                    data-tanggal="{{ \Carbon\Carbon::parse($sesi->tanggal_bimbingan)->translatedFormat('d M Y') }}"
                    data-jam="{{ $sesi->jam_bimbingan ? $sesi->jam_bimbingan . ' WIB' : 'Belum dipilih' }}"
                    data-materi="{{ $sesi->materi_bimbingan }}"
                    data-catatan-revisi="{{ $sesi->catatan_revisi_jadwal ?? '' }}"
                    class="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold inline-flex items-center gap-1 shadow-sm transition-colors"
                  >
                    <span class="material-symbols-outlined text-[15px]">edit_calendar</span>
                    <span>Minta Revisi Jadwal</span>
                  </button>
                @elseif($isPending)
                  <form method="POST" action="{{ route('bimbingan_f4.mulai', $sesi->id) }}">
                    @csrf
                    <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-[#02796B] hover:bg-[#026155] text-white text-xs font-bold inline-flex items-center gap-1 shadow-sm transition-colors">
                      <span class="material-symbols-outlined text-[15px]">play_arrow</span>
                      <span>Mulai Bimbingan</span>
                    </button>
                  </form>
                @elseif($isBerjalan)
                  <button
                    type="button"
                    onclick="openSelesaiBimbinganModal(this)"
                    data-action="{{ route('bimbingan_f4.selesai', $sesi->id) }}"
                    data-sesi="{{ $sesi->sesi_ke }}"
                    data-tanggal="{{ \Carbon\Carbon::parse($sesi->tanggal_bimbingan)->translatedFormat('d M Y') }}"
                    data-jam="{{ $sesi->jam_bimbingan ? $sesi->jam_bimbingan . ' WIB' : '-' }}"
                    data-materi="{{ $sesi->materi_bimbingan }}"
                    data-progres="{{ $sesi->progres_laporan ?? '' }}"
                    class="px-3.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold inline-flex items-center gap-1 shadow-sm transition-colors"
                  >
                    <span class="material-symbols-outlined text-[15px]">task_alt</span>
                    <span>Selesai Bimbingan</span>
                  </button>
                @endif

                <form method="POST" action="{{ route('bimbingan_f4.destroy', $sesi->id) }}" onsubmit="return confirm('Hapus sesi bimbingan ke-{{ $sesi->sesi_ke }}?');">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="px-2.5 py-1.5 rounded-lg text-xs text-rose-600 hover:bg-rose-50 font-semibold inline-flex items-center gap-0.5 transition-colors">
                    <span class="material-symbols-outlined text-[14px]">delete</span>
                    <span>Hapus</span>
                  </button>
                </form>
              </div>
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
                  <span>Catatan Ketersediaan Jadwal Anda ke Mahasiswa:</span>
                </div>
                <p class="leading-relaxed whitespace-pre-line">{{ $sesi->catatan_revisi_jadwal }}</p>
              </div>
            @endif

            @if($linkedDeskripsi)
              <div class="p-3 rounded-xl bg-indigo-50/80 border border-indigo-200 text-slate-800 text-xs space-y-1">
                <div class="font-bold flex items-center gap-1.5 text-indigo-800">
                  <span class="material-symbols-outlined text-[16px]">videocam</span>
                  <span>Pesan / Link Bimbingan Terkirim:</span>
                </div>
                <div class="leading-relaxed whitespace-pre-line">{!! $linkedDeskripsi !!}</div>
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

<!-- Modal Catat Sesi Bimbingan F4 (Dosen) -->
@if($selectedPengajuan)
  <div id="modalAddBimbinganF4" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-5 shadow-2xl border border-slate-100 animate-scale-up">
      <div class="flex items-center justify-between pb-3 border-b border-slate-100">
        <h3 class="text-sm font-bold text-slate-800">Catat Sesi Bimbingan (Form F4)</h3>
        <button type="button" onclick="document.getElementById('modalAddBimbinganF4').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">
          <span class="material-symbols-outlined text-[18px]">close</span>
        </button>
      </div>

      <form method="POST" action="{{ route('bimbingan_f4.store', $selectedPengajuan->id) }}" class="space-y-3.5 mt-4">
        @csrf
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Bimbingan</label>
          <input type="date" name="tanggal_bimbingan" value="{{ date('Y-m-d') }}" required class="w-full text-xs rounded-xl border border-slate-300 p-2.5 shadow-sm focus:border-blue-500 focus:ring-blue-500">
        </div>

        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Jam Bimbingan</label>
          <select name="jam_bimbingan" class="w-full text-xs rounded-xl border border-slate-300 p-2.5 shadow-sm focus:border-blue-500 focus:ring-blue-500 bg-white">
            <option value="">-- Pilih Jam Bimbingan (Opsional) --</option>
            @foreach($jamSlots as $slotValue => $slotLabel)
              <option value="{{ $slotValue }}">{{ $slotLabel }}</option>
            @endforeach
          </select>
        </div>

        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Materi Bimbingan</label>
          <input type="text" name="materi_bimbingan" placeholder="Contoh: Asistensi Bab III Metodologi" required class="w-full text-xs rounded-xl border border-slate-300 p-2.5 shadow-sm focus:border-blue-500 focus:ring-blue-500">
        </div>

        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Progres Laporan</label>
          <input type="text" name="progres_laporan" placeholder="Contoh: Bab III selesai 70%" class="w-full text-xs rounded-xl border border-slate-300 p-2.5 shadow-sm focus:border-blue-500 focus:ring-blue-500">
        </div>

        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Catatan &amp; Arahan Dosen</label>
          <textarea name="catatan_dosen" rows="3" placeholder="Arahan revisi atau target berikutnya..." class="w-full text-xs rounded-xl border border-slate-300 p-2.5 shadow-sm focus:border-blue-500 focus:ring-blue-500"></textarea>
        </div>

        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
          <button type="button" onclick="document.getElementById('modalAddBimbinganF4').classList.add('hidden')" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">
            Batal
          </button>
          <button type="submit" class="px-4 py-2 rounded-xl bg-[#0056B3] hover:bg-[#00428A] text-white text-xs font-bold shadow-sm">
            Simpan Sesi
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal ACC Waktu & Kirim Pesan / Link Zoom (Status -> Pending) -->
  <div id="modalApproveBimbinganF4" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-5 shadow-2xl border border-slate-100 animate-scale-up">
      <div class="flex items-center justify-between pb-3 border-b border-slate-100">
        <div>
          <h3 class="text-sm font-bold text-slate-800">ACC Jadwal Bimbingan (<span id="approveSesiLabel">Sesi #1</span>)</h3>
          <p class="text-[11px] text-slate-500 mt-0.5">Kirim deskripsi / link Zoom ke mahasiswa. Status akan menjadi Pending.</p>
        </div>
        <button type="button" onclick="closeApproveBimbinganModal()" class="text-slate-400 hover:text-slate-600">
          <span class="material-symbols-outlined text-[18px]">close</span>
        </button>
      </div>

      <div class="mt-3.5 p-3 rounded-xl bg-indigo-50/80 border border-indigo-200 text-xs space-y-1">
        <div class="font-bold text-slate-800" id="approveMateriText"></div>
        <div class="text-slate-600 font-mono">
          Jadwal: <span id="approveTanggalText" class="font-semibold"></span> • <span id="approveJamText" class="font-semibold text-[#0056B3]"></span>
        </div>
      </div>

      <form id="formApproveBimbinganF4" method="POST" action="#" class="space-y-3.5 mt-4">
        @csrf
        <div>
          <label for="approve_deskripsi_jadwal" class="block text-xs font-bold text-slate-700 mb-1">Deskripsi Pesan / Link Zoom</label>
          <textarea
            id="approve_deskripsi_jadwal"
            name="deskripsi_jadwal"
            rows="4"
            placeholder="Contoh: Jadwal disetujui. Silakan join Zoom melalui https://zoom.us/j/123456789 (Passcode: 12345) tepat waktu."
            class="w-full text-xs rounded-xl border border-slate-300 p-2.5 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
          ></textarea>
          <p class="text-[11px] text-slate-500 mt-1">Link Zoom / Google Meet akan otomatis bisa diklik oleh mahasiswa.</p>
        </div>

        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
          <button type="button" onclick="closeApproveBimbinganModal()" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">
            Batal
          </button>
          <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm inline-flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[15px]">event_available</span>
            <span>ACC Waktu &amp; Kirim</span>
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Selesai Bimbingan (Status Berjalan -> Selesai) -->
  <div id="modalSelesaiBimbinganF4" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-5 shadow-2xl border border-slate-100 animate-scale-up">
      <div class="flex items-center justify-between pb-3 border-b border-slate-100">
        <div>
          <h3 class="text-sm font-bold text-slate-800">Selesaikan Bimbingan (<span id="selesaiSesiLabel">Sesi #1</span>)</h3>
          <p class="text-[11px] text-slate-500 mt-0.5">Tambahkan catatan/arahan hasil bimbingan sebelum menandai Selesai.</p>
        </div>
        <button type="button" onclick="closeSelesaiBimbinganModal()" class="text-slate-400 hover:text-slate-600">
          <span class="material-symbols-outlined text-[18px]">close</span>
        </button>
      </div>

      <div class="mt-3.5 p-3 rounded-xl bg-emerald-50/70 border border-emerald-200 text-xs space-y-1">
        <div class="font-bold text-slate-800" id="selesaiMateriText"></div>
        <div class="text-slate-600 font-mono">
          Jadwal: <span id="selesaiTanggalText" class="font-semibold"></span> • <span id="selesaiJamText" class="font-semibold text-[#0056B3]"></span>
        </div>
      </div>

      <form id="formSelesaiBimbinganF4" method="POST" action="#" class="space-y-3.5 mt-4">
        @csrf
        <div>
          <label for="selesai_progres_laporan" class="block text-xs font-bold text-slate-700 mb-1">Progres Laporan (Opsional)</label>
          <input id="selesai_progres_laporan" type="text" name="progres_laporan" placeholder="Contoh: Bab III disetujui, lanjut ke Bab IV" class="w-full text-xs rounded-xl border border-slate-300 p-2.5 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
        </div>

        <div>
          <label for="selesai_catatan_dosen" class="block text-xs font-bold text-slate-700 mb-1">Catatan &amp; Arahan Dosen (Opsional)</label>
          <textarea id="selesai_catatan_dosen" name="catatan_dosen" rows="3" placeholder="Tuliskan hasil evaluasi atau target untuk bimbingan berikutnya..." class="w-full text-xs rounded-xl border border-slate-300 p-2.5 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"></textarea>
        </div>

        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
          <button type="button" onclick="closeSelesaiBimbinganModal()" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">
            Batal
          </button>
          <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm inline-flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[15px]">task_alt</span>
            <span>Selesaikan Bimbingan</span>
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Minta Revisi Tanggal & Jam (Dosen) -->
  <div id="modalRevisiJadwalF4" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-5 shadow-2xl border border-slate-100 animate-scale-up">
      <div class="flex items-center justify-between pb-3 border-b border-slate-100">
        <div>
          <h3 class="text-sm font-bold text-slate-800">Minta Revisi Tanggal &amp; Jam (<span id="revisiSesiLabel">Sesi #1</span>)</h3>
          <p class="text-[11px] text-slate-500 mt-0.5">Sampaikan kapan Anda tersedia agar mahasiswa dapat mengubah jadwal.</p>
        </div>
        <button type="button" onclick="closeRevisiJadwalModal()" class="text-slate-400 hover:text-slate-600">
          <span class="material-symbols-outlined text-[18px]">close</span>
        </button>
      </div>

      <div class="mt-3.5 p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs space-y-1">
        <span class="text-[10px] font-bold uppercase tracking-wider text-amber-700 block">Jadwal yang Diajukan Mahasiswa</span>
        <div class="font-bold text-slate-800" id="revisiMateriText"></div>
        <div class="text-slate-700 font-mono">
          <span id="revisiTanggalText" class="font-semibold"></span> • <span id="revisiJamText" class="font-semibold text-[#0056B3]"></span>
        </div>
      </div>

      <form id="formRevisiJadwalF4" method="POST" action="#" class="space-y-3.5 mt-4">
        @csrf
        <div>
          <label for="revisi_catatan_jadwal" class="block text-xs font-bold text-slate-700 mb-1">
            Catatan Ketersediaan Tanggal &amp; Jam Dosen <span class="text-rose-500">*</span>
          </label>
          <textarea
            id="revisi_catatan_jadwal"
            name="catatan_revisi_jadwal"
            rows="4"
            required
            placeholder="Contoh: Maaf saya ada agenda rapat pada jam tersebut. Saya bisa bimbingan besok di jam 13:00 - 14:00 atau 15:00 - 16:00 WIB."
            class="w-full text-xs rounded-xl border border-slate-300 p-2.5 shadow-sm focus:border-amber-500 focus:ring-amber-500"
          ></textarea>
          <p class="text-[11px] text-slate-500 mt-1">Pesan ini akan tampil langsung di halaman bimbingan mahasiswa.</p>
        </div>

        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
          <button type="button" onclick="closeRevisiJadwalModal()" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">
            Batal
          </button>
          <button type="submit" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold shadow-sm inline-flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[15px]">send</span>
            <span>Kirim Permintaan Revisi</span>
          </button>
        </div>
      </form>
    </div>
  </div>
@endif
@endsection

@push('scripts')
<script>
  function openApproveBimbinganModal(button) {
    const modal = document.getElementById('modalApproveBimbinganF4');
    const form = document.getElementById('formApproveBimbinganF4');
    if (!modal || !form) return;

    form.action = button.getAttribute('data-action') || '#';
    document.getElementById('approveSesiLabel').textContent = 'Sesi #' + (button.getAttribute('data-sesi') || '');
    document.getElementById('approveMateriText').textContent = button.getAttribute('data-materi') || '';
    document.getElementById('approveTanggalText').textContent = button.getAttribute('data-tanggal') || '';
    document.getElementById('approveJamText').textContent = button.getAttribute('data-jam') || '';
    document.getElementById('approve_deskripsi_jadwal').value = '';

    modal.classList.remove('hidden');
  }

  function closeApproveBimbinganModal() {
    document.getElementById('modalApproveBimbinganF4')?.classList.add('hidden');
  }

  function openSelesaiBimbinganModal(button) {
    const modal = document.getElementById('modalSelesaiBimbinganF4');
    const form = document.getElementById('formSelesaiBimbinganF4');
    if (!modal || !form) return;

    form.action = button.getAttribute('data-action') || '#';
    document.getElementById('selesaiSesiLabel').textContent = 'Sesi #' + (button.getAttribute('data-sesi') || '');
    document.getElementById('selesaiMateriText').textContent = button.getAttribute('data-materi') || '';
    document.getElementById('selesaiTanggalText').textContent = button.getAttribute('data-tanggal') || '';
    document.getElementById('selesaiJamText').textContent = button.getAttribute('data-jam') || '';
    document.getElementById('selesai_progres_laporan').value = button.getAttribute('data-progres') || '';
    document.getElementById('selesai_catatan_dosen').value = '';

    modal.classList.remove('hidden');
  }

  function closeSelesaiBimbinganModal() {
    document.getElementById('modalSelesaiBimbinganF4')?.classList.add('hidden');
  }

  function openRevisiJadwalModal(button) {
    const modal = document.getElementById('modalRevisiJadwalF4');
    const form = document.getElementById('formRevisiJadwalF4');
    if (!modal || !form) return;

    form.action = button.getAttribute('data-action') || '#';
    document.getElementById('revisiSesiLabel').textContent = 'Sesi #' + (button.getAttribute('data-sesi') || '');
    document.getElementById('revisiMateriText').textContent = button.getAttribute('data-materi') || '';
    document.getElementById('revisiTanggalText').textContent = button.getAttribute('data-tanggal') || '';
    document.getElementById('revisiJamText').textContent = button.getAttribute('data-jam') || '';
    document.getElementById('revisi_catatan_jadwal').value = button.getAttribute('data-catatan-revisi') || '';

    modal.classList.remove('hidden');
  }

  function closeRevisiJadwalModal() {
    document.getElementById('modalRevisiJadwalF4')?.classList.add('hidden');
  }
</script>
@endpush
