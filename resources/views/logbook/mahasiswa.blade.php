@extends('layouts.app', [
  'title' => 'Logbook Harian (Form F3) - SIM-PKL JTIK PNJ',
  'pageTitle' => 'Logbook Harian (Form F3)',
  'breadcrumbParent' => 'Portal Mahasiswa',
  'activePage' => 'logbook'
])

@section('content')
@php
  $totalLogbooksCount = isset($logbooks) ? $logbooks->count() : 0;
  $approvedLogbooksCount = isset($logbooks) ? $logbooks->where('status', 'approved')->count() : 0;
  $pendingLogbooksCount = isset($logbooks) ? $logbooks->where('status', 'pending')->count() : 0;
  $revisionLogbooksCount = isset($logbooks) ? $logbooks->where('status', 'revision')->count() : 0;
  $pengajuan = Auth::user()->pengajuanMagangAktif;
  $isEditError = $errors->any() && old('form_mode') === 'edit';
  $isCreateError = $errors->any() && old('form_mode') !== 'edit';
@endphp

@if($errors->any())
  <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
    <div class="font-bold flex items-center gap-1.5">
      <span class="material-symbols-outlined text-[16px]">error</span>
      <span>Gagal menyimpan logbook. Periksa kembali isian berikut:</span>
    </div>
    <ul class="list-disc list-inside pl-1 space-y-0.5">
      @foreach($errors->all() as $error)
        <li>{{ $error }}</li>
      @endforeach
    </ul>
  </div>
@endif

<!-- Ringkasan Statistik Logbook -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
  <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm flex items-center justify-between">
    <div>
      <span class="text-[11px] text-slate-400 font-bold block uppercase">Total Logbook</span>
      <span class="text-2xl font-extrabold text-slate-900 font-heading mt-0.5 block">{{ $totalLogbooksCount }}</span>
    </div>
    <div class="w-10 h-10 rounded-xl bg-blue-50 text-[#0056B3] flex items-center justify-center">
      <span class="material-symbols-outlined text-[22px]">menu_book</span>
    </div>
  </div>

  <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm flex items-center justify-between">
    <div>
      <span class="text-[11px] text-slate-400 font-bold block uppercase">Disetujui</span>
      <span class="text-2xl font-extrabold text-emerald-600 font-heading mt-0.5 block">{{ $approvedLogbooksCount }}</span>
    </div>
    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
      <span class="material-symbols-outlined text-[22px]">verified</span>
    </div>
  </div>

  <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm flex items-center justify-between">
    <div>
      <span class="text-[11px] text-slate-400 font-bold block uppercase">Menunggu</span>
      <span class="text-2xl font-extrabold text-amber-600 font-heading mt-0.5 block">{{ $pendingLogbooksCount }}</span>
    </div>
    <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
      <span class="material-symbols-outlined text-[22px]">pending_actions</span>
    </div>
  </div>

  <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm flex items-center justify-between">
    <div>
      <span class="text-[11px] text-slate-400 font-bold block uppercase">Revisi</span>
      <span class="text-2xl font-extrabold text-rose-600 font-heading mt-0.5 block">{{ $revisionLogbooksCount }}</span>
    </div>
    <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
      <span class="material-symbols-outlined text-[22px]">edit_note</span>
    </div>
  </div>
</div>

<!-- Toolbar & Tabel Logbook -->
<div class="space-y-4">
  <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200/80 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-2.5">
      <select id="filter-status" onchange="filterLogbookTable()" class="h-9 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 font-semibold focus:outline-none">
        <option value="all">Semua Status ({{ $totalLogbooksCount }})</option>
        <option value="pending">Menunggu ({{ $pendingLogbooksCount }})</option>
        <option value="approved">Disetujui ({{ $approvedLogbooksCount }})</option>
        <option value="revision">Revisi ({{ $revisionLogbooksCount }})</option>
      </select>

      <div class="relative flex-1 md:w-64">
        <input id="search-logbook" onkeyup="filterLogbookTable()" class="w-full h-9 pl-9 pr-3 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 focus:outline-none focus:border-[#0056B3]" placeholder="Cari topik atau uraian..." type="text">
        <span class="material-symbols-outlined absolute left-2.5 top-2 text-slate-400 text-[17px]">search</span>
      </div>
    </div>

    <div class="flex items-center gap-2">
      @if($pengajuan)
        <a href="{{ route('dokumen.f3', $pengajuan->id) }}" target="_blank" class="h-9 px-3.5 rounded-xl bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 font-bold text-xs flex items-center gap-1.5">
          <span class="material-symbols-outlined text-[16px]">print</span>
          <span>Cetak F3</span>
        </a>
      @endif
      <button type="button" class="h-9 px-4 rounded-xl bg-[#0056B3] hover:bg-[#00428A] text-white font-bold text-xs flex items-center gap-1.5 shadow-sm" onclick="toggleModal('modal-add-log')">
        <span class="material-symbols-outlined text-[16px]">add</span>
        <span>Tambah Logbook</span>
      </button>
    </div>
  </div>

  <div class="bg-white rounded-2xl shadow-card border border-slate-200/80 overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse" id="table-logbooks">
        <thead>
          <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 text-[11px] font-bold uppercase tracking-wider">
            <th class="py-3 px-4 w-12 text-center">No</th>
            <th class="py-3 px-4 w-40">Tanggal</th>
            <th class="py-3 px-4">Topik &amp; Uraian Aktivitas</th>
            <th class="py-3 px-4 w-44">Status</th>
            <th class="py-3 px-4 w-28 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 text-xs">
          @php $rowNum = 1; @endphp
          @forelse($logbooks ?? [] as $lb)
            <tr class="logbook-row hover:bg-slate-50/70 transition-colors" data-status="{{ $lb->status }}">
              <td class="py-3.5 px-4 text-center font-bold text-slate-400 font-mono">{{ sprintf('%02d', $rowNum++) }}</td>
              
              <td class="py-3.5 px-4">
                <span class="font-bold text-slate-800 block">{{ $lb->tanggal->translatedFormat('d M Y') }}</span>
                <span class="text-[11px] text-slate-400">{{ $lb->tanggal->translatedFormat('l') }}</span>
              </td>

              <td class="py-3.5 px-4">
                <div class="space-y-1">
                  <h4 class="font-bold text-slate-900 text-xs sm:text-sm">{{ $lb->subject }}</h4>
                  <p class="text-xs text-slate-600 leading-relaxed whitespace-pre-line">{{ $lb->content }}</p>

                  @if($lb->status === 'revision')
                    <div class="p-2.5 bg-rose-50 border border-rose-200 rounded-lg text-xs text-rose-800 flex items-center justify-between gap-2 mt-1">
                      <div>
                        <strong>Catatan Revisi Dosen:</strong> {{ $lb->feedback ?? 'Perbaiki sesuai arahan dosen.' }}
                      </div>
                      <button type="button" onclick="openEditLogbookModal({{ $lb->id }}, '{{ addslashes($lb->subject) }}', '{{ $lb->tanggal->format('Y-m-d') }}', {{ json_encode($lb->content) }})" class="px-2.5 py-1 bg-rose-600 text-white rounded text-[11px] font-bold shrink-0">
                        Perbaiki
                      </button>
                    </div>
                  @elseif($lb->feedback)
                    <div class="p-2 bg-blue-50/80 border border-blue-200/80 rounded-lg text-xs text-[#0056B3] mt-1">
                      <strong>Catatan Dosen:</strong> <span class="text-slate-700">{{ $lb->feedback }}</span>
                    </div>
                  @endif

                  @if($lb->status_industri === 'revisi')
                    <div class="p-2.5 bg-rose-50 border border-rose-200 rounded-lg text-xs text-rose-800 flex items-center justify-between gap-2 mt-1">
                      <div>
                        <strong>Catatan Revisi DUDI:</strong> {{ $lb->catatan_industri ?? 'Perbaiki sesuai arahan pembimbing industri.' }}
                      </div>
                      <button type="button" onclick="openEditLogbookModal({{ $lb->id }}, '{{ addslashes($lb->subject) }}', '{{ $lb->tanggal->format('Y-m-d') }}', {{ json_encode($lb->content) }})" class="px-2.5 py-1 bg-rose-600 text-white rounded text-[11px] font-bold shrink-0">
                        Perbaiki
                      </button>
                    </div>
                  @elseif($lb->catatan_industri)
                    <div class="p-2 bg-teal-50/80 border border-teal-200/80 rounded-lg text-xs text-[#02796B] mt-1">
                      <strong>Catatan DUDI:</strong> <span class="text-slate-700">{{ $lb->catatan_industri }}</span>
                    </div>
                  @endif
                </div>
              </td>

              <td class="py-3.5 px-4">
                <div class="flex flex-col items-start gap-1">
                  @if($lb->status === 'approved')
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold">
                      <span class="material-symbols-outlined text-[13px]">check_circle</span>
                      <span>Disetujui</span>
                    </span>
                  @elseif($lb->status === 'revision')
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-[11px] font-bold">
                      <span class="material-symbols-outlined text-[13px]">error</span>
                      <span>Revisi</span>
                    </span>
                  @else
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-[11px] font-bold">
                      <span class="material-symbols-outlined text-[13px]">hourglass_top</span>
                      <span>Menunggu</span>
                    </span>
                  @endif

                  @if($lb->status_industri === 'acc')
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-teal-50 text-[#02796B] border border-teal-200">
                      ACC DUDI
                    </span>
                  @elseif($lb->status_industri === 'revisi')
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                      Revisi DUDI
                    </span>
                  @endif
                </div>
              </td>

              <td class="py-3.5 px-4 text-right">
                <div class="flex items-center justify-end gap-1">
                  <button type="button" onclick="viewLogbookDetail('{{ addslashes($lb->subject) }}', '{{ $lb->tanggal->translatedFormat('d F Y') }}', {{ json_encode($lb->content) }}, '{{ $lb->status }}', '{{ addslashes($lb->feedback ?? '') }}')" class="p-1.5 rounded-lg hover:bg-blue-50 text-slate-500 hover:text-[#0056B3]" title="Detail">
                    <span class="material-symbols-outlined text-[17px]">visibility</span>
                  </button>

                  @if($lb->status !== 'approved')
                    <button type="button" onclick="openEditLogbookModal({{ $lb->id }}, '{{ addslashes($lb->subject) }}', '{{ $lb->tanggal->format('Y-m-d') }}', {{ json_encode($lb->content) }})" class="p-1.5 rounded-lg hover:bg-amber-50 text-slate-500 hover:text-amber-700" title="Edit">
                      <span class="material-symbols-outlined text-[17px]">edit</span>
                    </button>
                    <button type="button" onclick="openDeleteLogbookModal({{ $lb->id }}, '{{ addslashes($lb->subject) }}')" class="p-1.5 rounded-lg hover:bg-rose-50 text-slate-500 hover:text-rose-600" title="Hapus">
                      <span class="material-symbols-outlined text-[17px]">delete</span>
                    </button>
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="py-10 px-4 text-center text-slate-400">
                Belum ada catatan logbook harian.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- MODAL: Tambah Logbook -->
<div class="fixed inset-0 z-50 {{ $isCreateError ? 'flex' : 'hidden' }} items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm" id="modal-add-log">
  <div class="bg-white w-full max-w-lg rounded-2xl shadow-2xl border border-slate-200 overflow-hidden animate-scale-up">
    <div class="px-5 py-4 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
      <h3 class="text-sm sm:text-base font-bold font-heading text-slate-800">Tambah Logbook Harian</h3>
      <button type="button" class="text-slate-400 hover:text-slate-700" onclick="toggleModal('modal-add-log')">
        <span class="material-symbols-outlined text-[20px]">close</span>
      </button>
    </div>

    <form action="{{ route('logbooks.store') }}" method="POST" class="p-5 space-y-3.5" onsubmit="return checkLogbookWordLimit('add-logbook-content', 'add-word-limit-error')">
      @csrf
      <input type="hidden" name="form_mode" value="create">

      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Kegiatan <span class="text-rose-500">*</span></label>
        <input name="tanggal" required type="date" value="{{ $isCreateError ? old('tanggal', date('Y-m-d')) : date('Y-m-d') }}" class="w-full h-9 px-3 bg-slate-50 border {{ $isCreateError && $errors->has('tanggal') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-200' }} rounded-xl text-xs">
        @if($isCreateError)
          @error('tanggal')
            <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
          @enderror
        @endif
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Topik Kegiatan <span class="text-rose-500">*</span></label>
        <input name="subject" required type="text" value="{{ $isCreateError ? old('subject') : '' }}" placeholder="Contoh: Pengujian endpoint REST API" class="w-full h-9 px-3 bg-slate-50 border {{ $isCreateError && $errors->has('subject') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-200' }} rounded-xl text-xs">
        @if($isCreateError)
          @error('subject')
            <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
          @enderror
        @endif
      </div>

      <div>
        <div class="flex items-center justify-between mb-1">
          <label class="block text-xs font-bold text-slate-700">Uraian Aktivitas <span class="text-rose-500">*</span></label>
          <span id="add-content-word-counter" class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-500">0 / 200 kata</span>
        </div>
        <textarea name="content" id="add-logbook-content" required rows="4" oninput="updateWordCounter('add-logbook-content', 'add-content-word-counter', 'btn-submit-add-log', 'add-word-limit-error')" placeholder="Tuliskan detail pekerjaan dan capaian hari ini (10 – 200 kata)..." class="w-full p-3 bg-slate-50 border {{ $isCreateError && $errors->has('content') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-200' }} rounded-xl text-xs">{{ $isCreateError ? old('content') : '' }}</textarea>
        <p id="add-word-limit-error" class="hidden mt-1 text-[11px] font-semibold text-rose-600"></p>
        @if($isCreateError)
          @error('content')
            <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
          @enderror
        @endif
      </div>

      <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
        <button type="button" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100" onclick="toggleModal('modal-add-log')">Batal</button>
        <button type="submit" id="btn-submit-add-log" class="px-4 py-2 rounded-xl bg-[#0056B3] hover:bg-[#00428A] disabled:bg-slate-300 disabled:cursor-not-allowed text-white font-bold text-xs">Simpan</button>
      </div>
    </form>
  </div>
</div>

<!-- MODAL: Detail Logbook -->
<div class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm" id="modal-view-logbook">
  <div class="bg-white w-full max-w-lg rounded-2xl shadow-2xl border border-slate-200 overflow-hidden animate-scale-up">
    <div class="px-5 py-4 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
      <h3 id="detail-logbook-subject" class="text-sm sm:text-base font-bold font-heading text-slate-800"></h3>
      <button type="button" class="text-slate-400 hover:text-slate-700" onclick="toggleModal('modal-view-logbook')">
        <span class="material-symbols-outlined text-[20px]">close</span>
      </button>
    </div>
    <div class="p-5 space-y-3">
      <div>
        <span class="text-[11px] text-slate-400 block">Tanggal</span>
        <span id="detail-logbook-tanggal" class="text-xs font-bold text-slate-700"></span>
      </div>
      <div>
        <span class="text-[11px] text-slate-400 block mb-1">Uraian Aktivitas</span>
        <div id="detail-logbook-content" class="p-3 bg-slate-50 rounded-xl border border-slate-200 text-xs text-slate-700 whitespace-pre-line max-h-56 overflow-y-auto"></div>
      </div>
      <div id="detail-feedback-box" class="hidden p-3 bg-blue-50 border border-blue-200 rounded-xl text-xs text-[#0056B3]">
        <strong class="font-bold block">Catatan Dosen:</strong>
        <p id="detail-logbook-feedback" class="mt-0.5 text-slate-700"></p>
      </div>
    </div>
  </div>
</div>

<!-- MODAL: Edit Logbook -->
<div class="fixed inset-0 z-50 {{ $isEditError ? 'flex' : 'hidden' }} items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm" id="modal-edit-log">
  <div class="bg-white w-full max-w-lg rounded-2xl shadow-2xl border border-slate-200 overflow-hidden animate-scale-up">
    <div class="px-5 py-4 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
      <h3 class="text-sm sm:text-base font-bold font-heading text-slate-800">Edit Logbook Harian</h3>
      <button type="button" class="text-slate-400 hover:text-slate-700" onclick="toggleModal('modal-edit-log')">
        <span class="material-symbols-outlined text-[20px]">close</span>
      </button>
    </div>

    <form id="form-edit-log" method="POST" action="{{ $isEditError && old('edit_logbook_id') ? url('/logbooks/' . old('edit_logbook_id')) : '' }}" class="p-5 space-y-3.5" onsubmit="return checkLogbookWordLimit('edit-logbook-content', 'edit-word-limit-error')">
      @csrf
      @method('PUT')
      <input type="hidden" name="form_mode" value="edit">
      <input type="hidden" name="edit_logbook_id" id="edit-logbook-id" value="{{ $isEditError ? old('edit_logbook_id') : '' }}">

      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal <span class="text-rose-500">*</span></label>
        <input name="tanggal" id="edit-logbook-tanggal" required type="date" value="{{ $isEditError ? old('tanggal') : '' }}" class="w-full h-9 px-3 bg-slate-50 border {{ $isEditError && $errors->has('tanggal') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-200' }} rounded-xl text-xs">
        @if($isEditError)
          @error('tanggal')
            <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
          @enderror
        @endif
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Topik Kegiatan <span class="text-rose-500">*</span></label>
        <input name="subject" id="edit-logbook-subject" required type="text" value="{{ $isEditError ? old('subject') : '' }}" class="w-full h-9 px-3 bg-slate-50 border {{ $isEditError && $errors->has('subject') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-200' }} rounded-xl text-xs">
        @if($isEditError)
          @error('subject')
            <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
          @enderror
        @endif
      </div>

      <div>
        <div class="flex items-center justify-between mb-1">
          <label class="block text-xs font-bold text-slate-700">Uraian Aktivitas <span class="text-rose-500">*</span></label>
          <span id="edit-content-word-counter" class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-500">0 / 200 kata</span>
        </div>
        <textarea name="content" id="edit-logbook-content" required rows="4" oninput="updateWordCounter('edit-logbook-content', 'edit-content-word-counter', 'btn-submit-edit-log', 'edit-word-limit-error')" class="w-full p-3 bg-slate-50 border {{ $isEditError && $errors->has('content') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-200' }} rounded-xl text-xs">{{ $isEditError ? old('content') : '' }}</textarea>
        <p id="edit-word-limit-error" class="hidden mt-1 text-[11px] font-semibold text-rose-600"></p>
        @if($isEditError)
          @error('content')
            <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
          @enderror
        @endif
      </div>

      <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
        <button type="button" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100" onclick="toggleModal('modal-edit-log')">Batal</button>
        <button type="submit" id="btn-submit-edit-log" class="px-4 py-2 rounded-xl bg-[#0056B3] hover:bg-[#00428A] disabled:bg-slate-300 disabled:cursor-not-allowed text-white font-bold text-xs">Simpan</button>
      </div>
    </form>
  </div>
</div>

<!-- MODAL: Hapus Logbook -->
<div class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm" id="modal-delete-log">
  <div class="bg-white w-full max-w-sm rounded-2xl shadow-2xl border border-slate-200 overflow-hidden animate-scale-up">
    <div class="px-5 py-4 bg-rose-50 border-b border-rose-100 flex items-center justify-between">
      <h3 class="text-sm font-bold text-rose-800">Hapus Logbook</h3>
      <button type="button" class="text-slate-400" onclick="toggleModal('modal-delete-log')">
        <span class="material-symbols-outlined text-[20px]">close</span>
      </button>
    </div>

    <form id="form-delete-log" method="POST" action="" class="p-5 space-y-3.5">
      @csrf
      @method('DELETE')
      <p class="text-xs text-slate-600">Hapus logbook <strong id="delete-logbook-subject" class="text-slate-900"></strong>?</p>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100" onclick="toggleModal('modal-delete-log')">Batal</button>
        <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 text-white font-bold text-xs">Hapus</button>
      </div>
    </form>
  </div>
</div>
@endsection

@push('scripts')
<script>
  function toggleModal(id) {
    const modal = document.getElementById(id);
    if (modal) {
      const isHidden = modal.classList.toggle('hidden');
      if (isHidden) modal.classList.remove('flex');
      else modal.classList.add('flex');
    }
  }

  function viewLogbookDetail(subject, tanggal, content, status, feedback) {
    document.getElementById('detail-logbook-subject').innerText = subject;
    document.getElementById('detail-logbook-tanggal').innerText = tanggal;
    document.getElementById('detail-logbook-content').innerText = content;
    const feedbackBox = document.getElementById('detail-feedback-box');
    if (feedback && feedback.trim() !== '') {
      document.getElementById('detail-logbook-feedback').innerText = feedback;
      feedbackBox.classList.remove('hidden');
    } else {
      feedbackBox.classList.add('hidden');
    }
    toggleModal('modal-view-logbook');
  }

  function countWords(text) {
    const matches = (text || '').trim().match(/[A-Za-z]+(?:['-][A-Za-z]+)*/g);
    return matches ? matches.length : 0;
  }

  function updateWordCounter(textareaId, counterId, submitBtnId, errorId, minWords = 10, maxWords = 200) {
    const textarea = document.getElementById(textareaId);
    const counter = document.getElementById(counterId);
    const submitBtn = submitBtnId ? document.getElementById(submitBtnId) : null;
    const errorEl = errorId ? document.getElementById(errorId) : null;
    if (!textarea || !counter) return;

    const count = countWords(textarea.value);
    if (count > maxWords) {
      counter.textContent = `${count} / ${maxWords} kata (Melebihi batas!)`;
      counter.className = 'text-[11px] font-bold px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-300';
      if (submitBtn) submitBtn.disabled = true;
      if (errorEl) {
        errorEl.textContent = `Uraian aktivitas maksimal ${maxWords} kata (saat ini ${count} kata). Kurangi ${count - maxWords} kata agar dapat dikirim.`;
        errorEl.classList.remove('hidden');
      }
    } else if (count >= minWords) {
      counter.textContent = `${count} / ${maxWords} kata ✓`;
      counter.className = 'text-[11px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200';
      if (submitBtn) submitBtn.disabled = false;
      if (errorEl) {
        errorEl.textContent = '';
        errorEl.classList.add('hidden');
      }
    } else if (count > 0) {
      counter.textContent = `${count} / ${maxWords} kata (Min. ${minWords})`;
      counter.className = 'text-[11px] font-bold px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200';
      if (submitBtn) submitBtn.disabled = false;
      if (errorEl) {
        errorEl.textContent = '';
        errorEl.classList.add('hidden');
      }
    } else {
      counter.textContent = `0 / ${maxWords} kata`;
      counter.className = 'text-[11px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-500';
      if (submitBtn) submitBtn.disabled = false;
      if (errorEl) {
        errorEl.textContent = '';
        errorEl.classList.add('hidden');
      }
    }
  }

  function checkLogbookWordLimit(textareaId, errorId, maxWords = 200) {
    const textarea = document.getElementById(textareaId);
    const errorEl = document.getElementById(errorId);
    if (!textarea) return true;
    const count = countWords(textarea.value);
    if (count > maxWords) {
      if (errorEl) {
        errorEl.textContent = `Uraian aktivitas maksimal ${maxWords} kata (saat ini ${count} kata).`;
        errorEl.classList.remove('hidden');
      }
      return false;
    }
    return true;
  }

  function openEditLogbookModal(id, subject, tanggal, content) {
    document.getElementById('form-edit-log').action = `/logbooks/${id}`;
    document.getElementById('edit-logbook-id').value = id;
    document.getElementById('edit-logbook-tanggal').value = tanggal;
    document.getElementById('edit-logbook-subject').value = subject;
    document.getElementById('edit-logbook-content').value = content;
    updateWordCounter('edit-logbook-content', 'edit-content-word-counter', 'btn-submit-edit-log', 'edit-word-limit-error');
    toggleModal('modal-edit-log');
  }

  document.addEventListener('DOMContentLoaded', () => {
    updateWordCounter('add-logbook-content', 'add-content-word-counter', 'btn-submit-add-log', 'add-word-limit-error');
    updateWordCounter('edit-logbook-content', 'edit-content-word-counter', 'btn-submit-edit-log', 'edit-word-limit-error');
  });

  function openDeleteLogbookModal(id, subject) {
    document.getElementById('form-delete-log').action = `/logbooks/${id}`;
    document.getElementById('delete-logbook-subject').innerText = subject;
    toggleModal('modal-delete-log');
  }

  function filterLogbookTable() {
    const query = document.getElementById('search-logbook').value.toLowerCase();
    const status = document.getElementById('filter-status').value;
    document.querySelectorAll('.logbook-row').forEach(row => {
      const text = row.innerText.toLowerCase();
      const rowStatus = row.getAttribute('data-status');
      const matchesQuery = text.includes(query);
      const matchesStatus = (status === 'all') || (rowStatus === status);
      row.style.display = (matchesQuery && matchesStatus) ? '' : 'none';
    });
  }
</script>
@endpush
