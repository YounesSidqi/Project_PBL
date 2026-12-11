@php
  $user = Auth::user();
  $role = $role ?? (request()->query('role') ?? (
      request()->routeIs('*admin*') ? 'admin' :
      (request()->routeIs('*kps*') ? 'kps' :
      (request()->routeIs('*industri*') ? 'industri' :
      (request()->routeIs('*dosen*') ? 'dosen' : ($user->role ?? 'mahasiswa'))))
  ));

  $tab = request()->query('tab');
  if (request()->routeIs('password.*')) {
    $active = 'change_password';
  } elseif (request()->routeIs('rekap.nilai.*')) {
    $active = 'rekap_nilai';
  } elseif ($role === 'admin') {
    $active = match ($tab) {
      'plotting' => 'admin_plotting',
      'surat' => 'admin_surat',
      'industri' => 'admin_industri',
      'mahasiswa' => 'admin_mahasiswa',
      'dosen' => 'admin_dosen',
      'users' => 'admin_users',
      default => 'admin_surat',
    };
  } elseif ($role === 'kps') {
    $kpsSection = request()->query('section');
    if (! in_array($kpsSection, ['ringkasan', 'persetujuan'], true)) {
      $kpsSection = in_array($tab, ['plotting', 'langsung'], true) ? 'persetujuan' : 'ringkasan';
    }
    $active = $kpsSection === 'persetujuan' ? 'kps_persetujuan' : 'kps_ringkasan';
  } elseif ($role === 'industri' || $role === 'dudi') {
    $active = match ($tab) {
      'f2' => 'industri_f2',
      'f3' => 'industri_f3',
      'f5' => 'industri_f5',
      default => 'industri_mahasiswa',
    };
  } elseif (!empty($activePage)) {
    $active = $activePage;
  } elseif (request()->routeIs('form.f2*')) {
    $active = 'f2';
  } elseif (request()->routeIs('form.f4*')) {
    $active = 'f4';
  } elseif (request()->routeIs('form.f5*')) {
    $active = 'industri_f5';
  } elseif (request()->routeIs('form.f6*')) {
    $active = 'f6';
  } else {
    $active = request()->routeIs('*logbook*') ? 'logbook' : (request()->routeIs('*dashboard*') ? 'dashboard' : '');
  }

  if ($role === 'admin') {
    $userName = ($user && $user->role === 'admin') ? $user->name : 'Admin Prodi';
    $userRoleLabel = 'Admin Prodi ' . ($user?->effective_jurusan ?? 'TIK');
  } elseif ($role === 'kps') {
    $userName = ($user && in_array($user->role, ['kps', 'admin'])) ? $user->name : 'KPS Teknik Informatika';
    $userRoleLabel = 'Koordinator Prodi';
  } elseif ($role === 'industri' || $role === 'dudi') {
    $userName = ($user && $user->isIndustri()) ? $user->name : 'Pembimbing DUDI';
    $userRoleLabel = 'Mitra Industri';
  } elseif ($role === 'dosen') {
    $userName = ($user && $user->role === 'dosen') ? $user->name : 'Dosen Pembimbing';
    $userRoleLabel = 'Dosen Pembimbing';
  } else {
    $userName = $user->name ?? 'Mahasiswa';
    $userRoleLabel = 'Mahasiswa PKL';
  }

  if (str_starts_with($userName, 'Dr. ')) {
    $clean = trim(substr($userName, 4));
    $parts = preg_split('/\s+/', $clean);
    $initials = strtoupper(substr($parts[0] ?? '', 0, 1) . substr($parts[1] ?? '', 0, 1));
  } else {
    $parts = preg_split('/\s+/', $userName);
    if (count($parts) >= 2) {
      $initials = strtoupper(substr($parts[0], 0, 1) . substr($parts[1], 0, 1));
    } else {
      $initials = strtoupper(substr($userName, 0, 2));
    }
  }

  $suratPendingCount = \App\Models\PengajuanMagang::forAdmin($user)
    ->where(function ($q) {
      $q->where('status_surat_pengantar', 'pending')
        ->orWhere(function ($sub) {
          $sub->whereNotNull('industri_id')->where('status_penempatan', 'pending');
        });
    })
    ->count();
  $f1PendingAdminCount = \App\Models\F1Application::forAdmin($user)
    ->whereIn('status', [
      \App\Models\F1Application::STATUS_PENDING_ADMIN,
      \App\Models\F1Application::STATUS_REVISION_REQUESTED,
      'pending',
    ])
    ->count();
  $industriPendingCount = \App\Models\Industri::where('status_verifikasi', 'pending')->count();
  $totalPendingAdmin = $suratPendingCount + $industriPendingCount;

  $adminNav = [
    [
      'id' => 'admin_surat',
      'label' => 'Verifikasi Surat & Tempat PKL',
      'sublabel' => 'Surat pengantar & bukti diterima',
      'icon' => 'mark_email_read',
      'route' => route('dashboard.admin', ['tab' => 'surat']),
      'badge' => ($totalPendingAdmin > 0 ? $totalPendingAdmin : null),
      'badgeClass' => 'bg-amber-100 text-amber-800 font-bold',
    ],
    [
      'id' => 'admin_plotting',
      'label' => 'Plotting Dosen (Form F1)',
      'sublabel' => 'Penentuan dosen pembimbing ke KPS',
      'icon' => 'assignment_ind',
      'route' => route('dashboard.admin', ['tab' => 'plotting']),
      'badge' => ($f1PendingAdminCount > 0 ? $f1PendingAdminCount : null),
      'badgeClass' => 'bg-rose-100 text-rose-800 font-bold',
    ],
    [
      'id' => 'admin_mahasiswa',
      'label' => 'Data Mahasiswa & Periode',
      'sublabel' => 'Master kelas, angkatan & import CSV',
      'icon' => 'school',
      'route' => route('dashboard.admin', ['tab' => 'mahasiswa']),
      'badge' => null,
      'badgeClass' => '',
    ],
    [
      'id' => 'admin_dosen',
      'label' => 'Data Dosen',
      'sublabel' => 'Kelola dosen pembimbing prodi',
      'icon' => 'supervisor_account',
      'route' => route('dashboard.admin', ['tab' => 'dosen']),
      'badge' => null,
      'badgeClass' => '',
    ],
    [
      'id' => 'admin_industri',
      'label' => 'Mitra Industri (DUDI)',
      'sublabel' => 'Verifikasi perusahaan & akun DUDI',
      'icon' => 'domain',
      'route' => route('dashboard.admin', ['tab' => 'industri']),
      'badge' => ($industriPendingCount > 0 ? $industriPendingCount . ' Pending' : null),
      'badgeClass' => 'bg-amber-100 text-amber-800 font-bold',
    ],
    [
      'id' => 'rekap_nilai',
      'label' => 'Rekap & Arsip Nilai PKL',
      'sublabel' => 'Evaluasi per kelas, periode & ekspor',
      'icon' => 'leaderboard',
      'route' => route('rekap.nilai.index'),
      'badge' => null,
      'badgeClass' => '',
    ],
    [
      'id' => 'admin_cetak_nilai',
      'label' => 'Export Nilai (PKLEXPORT)',
      'sublabel' => 'Jalankan aplikasi export nilai',
      'icon' => 'open_in_new',
      'route' => route('admin.pklexport.launch'),
      'method' => 'POST',
      'badge' => ($user && $user->effective_jurusan ? $user->effective_jurusan : null),
      'badgeClass' => 'bg-blue-100 text-[#0056B3] font-bold',
    ],
    [
      'id' => 'admin_users',
      'label' => 'Akun & Reset Password',
      'sublabel' => 'Manajemen kredensial pengguna',
      'icon' => 'manage_accounts',
      'route' => route('dashboard.admin', ['tab' => 'users']),
      'badge' => null,
      'badgeClass' => '',
    ],
  ];

  $pendingKpsCount = \App\Models\F1Application::where('status', \App\Models\F1Application::STATUS_PENDING_KPS)->count();

  $kpsNav = [
    [
      'id' => 'kps_ringkasan',
      'label' => 'Ringkasan Program Studi',
      'icon' => 'dashboard',
      'route' => route('dashboard.kps', ['section' => 'ringkasan']),
      'badge' => null,
      'badgeClass' => '',
    ],
    [
      'id' => 'kps_persetujuan',
      'label' => 'Persetujuan',
      'icon' => 'assignment_turned_in',
      'route' => route('dashboard.kps', ['section' => 'persetujuan']),
      'badge' => ($pendingKpsCount > 0 ? $pendingKpsCount : null),
      'badgeClass' => 'bg-amber-100 text-amber-800 font-bold',
    ],
  ];

  $industriStudentId = request()->query('student_id') ?? ($activePengajuan->mahasiswa_id ?? ($selectedPengajuan->mahasiswa_id ?? null));
  $industriParams = fn (array $extra = []) => array_filter(array_merge($extra, ['student_id' => $industriStudentId]));

  $industriNav = [
    [
      'id' => 'industri_mahasiswa',
      'label' => 'Daftar Mahasiswa Magang',
      'sublabel' => 'Mahasiswa aktif di perusahaan',
      'icon' => 'groups',
      'route' => route('dashboard.industri', $industriParams(['tab' => 'mahasiswa'])),
      'badge' => null,
      'badgeClass' => '',
    ],
    [
      'id' => 'industri_f2',
      'label' => 'Kelola Tugas Industri (Form F2)',
      'sublabel' => 'Target pekerjaan & status ACC',
      'icon' => 'task_alt',
      'route' => route('dashboard.industri', $industriParams(['tab' => 'f2'])),
      'badge' => null,
      'badgeClass' => '',
    ],
    [
      'id' => 'industri_f3',
      'label' => 'Verifikasi Logbook Harian (F3)',
      'sublabel' => 'Review & ACC aktivitas harian',
      'icon' => 'history_edu',
      'route' => route('dashboard.industri', $industriParams(['tab' => 'f3'])),
      'badge' => null,
      'badgeClass' => '',
    ],
    [
      'id' => 'industri_f5',
      'label' => 'Evaluasi Kinerja Industri (F5)',
      'sublabel' => 'Penilaian DUDI rahasia (40%)',
      'icon' => 'grade',
      'route' => route('form.f5.industri', $industriParams()),
      'badge' => '40%',
      'badgeClass' => 'bg-teal-100 text-teal-800 font-bold',
    ],
  ];

  $mhsPengajuan = ($user && $role === 'mahasiswa')
    ? \App\Models\PengajuanMagang::with('industri')->where('mahasiswa_id', $user->id)->latest()->first()
    : null;
  $mhsHasCompany = $mhsPengajuan && $mhsPengajuan->industri && $mhsPengajuan->status_verifikasi_efektif === 'acc';
  $mhsHasDosenStep = ($user && !empty($user->dosen_id))
    || ($mhsPengajuan && !empty($mhsPengajuan->dosen_id))
    || ($user && \App\Models\F1Application::where('student_id', $user->id)->whereIn('status', ['pending_admin', 'pending_kps', 'revision_requested', 'pending', 'approved'])->exists());

  $mahasiswaNav = [
    [
      'id' => 'dashboard',
      'label' => 'Dashboard & Alur PKL',
      'sublabel' => 'Surat pengantar, mitra & dosen',
      'icon' => 'dashboard',
      'route' => route('dashboard.mahasiswa'),
      'badge' => null,
      'badgeClass' => '',
      'locked' => false,
    ],
    [
      'id' => 'f2',
      'label' => 'Daftar Tugas Industri (Form F2)',
      'sublabel' => 'Target & spesifikasi kerja DUDI',
      'icon' => 'terminal',
      'route' => $mhsHasCompany ? route('form.f2.mahasiswa') : '#',
      'badge' => null,
      'badgeClass' => '',
      'locked' => !$mhsHasCompany,
    ],
    [
      'id' => 'logbook',
      'label' => 'Logbook Harian PKL (Form F3)',
      'sublabel' => 'Catatan aktivitas kerja harian',
      'icon' => 'menu_book',
      'route' => $mhsHasDosenStep ? route('logbook.mahasiswa') : '#',
      'badge' => null,
      'badgeClass' => '',
      'locked' => !$mhsHasDosenStep,
    ],
    [
      'id' => 'f4',
      'label' => 'Bimbingan Dosen (Form F4)',
      'sublabel' => 'Jadwal, catatan & foto pertemuan',
      'icon' => 'co_present',
      'route' => $mhsHasDosenStep ? route('form.f4.mahasiswa') : '#',
      'badge' => null,
      'badgeClass' => '',
      'locked' => !$mhsHasDosenStep,
    ],
  ];

  $dosenId = ($user && $user->role === 'dosen') ? $user->id : (\App\Models\User::where('role', 'dosen')->value('id') ?? 1);
  $studentCount = \App\Models\User::where('role', 'mahasiswa')->where('dosen_id', $dosenId)->count();
  $pendingCount = \App\Models\Logbook::where('dosen_id', $dosenId)->where('status', 'pending')->count();

  $dosenNav = [
    [
      'id' => 'dashboard',
      'label' => 'Mahasiswa Bimbingan',
      'sublabel' => 'Daftar bimbingan & kuota dosen',
      'icon' => 'groups',
      'route' => route('dashboard.dosen'),
      'badge' => $studentCount . '/7',
      'badgeClass' => 'bg-blue-100 text-[#0056B3] font-bold',
    ],
    [
      'id' => 'f2',
      'label' => 'Monitoring Tugas (Form F2)',
      'sublabel' => 'Pantau target pekerjaan industri',
      'icon' => 'terminal',
      'route' => route('form.f2.dosen'),
      'badge' => null,
      'badgeClass' => '',
    ],
    [
      'id' => 'logbook',
      'label' => 'Review Logbook Harian (F3)',
      'sublabel' => 'Periksa jurnal harian mahasiswa',
      'icon' => 'rate_review',
      'route' => route('logbook.dosen'),
      'badge' => ($pendingCount > 0 ? $pendingCount : null),
      'badgeClass' => 'bg-amber-100 text-amber-800 font-bold',
    ],
    [
      'id' => 'f4',
      'label' => 'Buku Bimbingan Dosen (F4)',
      'sublabel' => 'ACC jadwal, catatan & foto sesi',
      'icon' => 'co_present',
      'route' => route('form.f4.dosen'),
      'badge' => null,
      'badgeClass' => '',
    ],
    [
      'id' => 'f6',
      'label' => 'Evaluasi & Nilai Akhir (F6)',
      'sublabel' => 'Nilai dosen 60% & hitung Fuzzy',
      'icon' => 'grade',
      'route' => route('form.f6.dosen'),
      'badge' => '60%',
      'badgeClass' => 'bg-emerald-100 text-emerald-800 font-bold',
    ],
    [
      'id' => 'rekap_nilai',
      'label' => 'Rekap & Arsip Nilai PKL',
      'sublabel' => 'Evaluasi per kelas & mahasiswa',
      'icon' => 'leaderboard',
      'route' => route('rekap.nilai.index'),
      'badge' => null,
      'badgeClass' => '',
    ],
  ];

  if ($role === 'admin') {
    $navItems = $adminNav;
  } elseif ($role === 'kps') {
    $navItems = $kpsNav;
  } elseif ($role === 'industri' || $role === 'dudi') {
    $navItems = $industriNav;
  } elseif ($role === 'dosen') {
    $navItems = $dosenNav;
  } else {
    $navItems = $mahasiswaNav;
  }
@endphp

<!-- Sidebar Navigation Component -->
<aside id="main-sidebar" class="fixed top-0 bottom-0 left-0 w-64 sm:w-72 bg-white border-r border-slate-200/80 z-50 flex flex-col justify-between -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out">
  <div class="flex flex-col flex-1 overflow-y-auto">

    <!-- Brand Header -->
    <div class="h-16 px-5 border-b border-slate-100 flex items-center justify-between">
      <a href="{{ $role === 'admin' ? route('dashboard.admin') : ($role === 'kps' ? route('dashboard.kps') : ($role === 'industri' || $role === 'dudi' ? route('dashboard.industri') : ($role === 'dosen' ? route('dashboard.dosen') : route('dashboard.mahasiswa')))) }}" class="flex items-center gap-3 group">
        <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-[#0056B3] to-[#009688] flex items-center justify-center text-white shadow-sm flex-shrink-0">
          <span class="material-symbols-outlined text-[20px]">
            {{ $role === 'admin' ? 'admin_panel_settings' : ($role === 'kps' ? 'gavel' : ($role === 'industri' || $role === 'dudi' ? 'domain' : ($role === 'dosen' ? 'supervisor_account' : 'school'))) }}
          </span>
        </div>
        <div class="flex flex-col min-w-0">
          <div class="flex items-center gap-1.5">
            <span class="font-heading font-extrabold text-sm tracking-tight text-slate-900">SIM-PKL</span>
            <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-blue-50 text-[#0056B3] tracking-wide uppercase">
              {{ $role === 'admin' ? 'ADMIN' : ($role === 'kps' ? 'KPS' : ($role === 'industri' || $role === 'dudi' ? 'DUDI' : ($role === 'dosen' ? 'DOSEN' : 'MHS'))) }}
            </span>
          </div>
          <span class="text-[10px] text-slate-400 font-medium truncate">JTIK Politeknik Negeri Jakarta</span>
        </div>
      </a>
      <button onclick="toggleSidebar()" class="p-1 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 lg:hidden" aria-label="Tutup menu">
        <span class="material-symbols-outlined text-[20px]">close</span>
      </button>
    </div>

    <!-- Navigation Links -->
    <div class="px-3 py-4 flex-1">
      <div class="px-3 mb-2 text-[10px] font-bold uppercase tracking-wider text-slate-400">Menu Utama</div>
      <nav class="space-y-1">
        @foreach($navItems as $item)
          @php
            $isSelected = ($active === $item['id']);
            $isLocked = !empty($item['locked']);
          @endphp

          @if($isLocked)
            <div title="Selesaikan tahapan sebelumnya di Dashboard untuk membuka menu ini"
                 class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs text-slate-400 bg-slate-50/50 cursor-not-allowed select-none opacity-65">
              <span class="material-symbols-outlined text-[19px] text-slate-300 shrink-0">
                {{ $item['icon'] }}
              </span>
              <div class="min-w-0 flex-1">
                <span class="truncate block font-semibold">{{ $item['label'] }}</span>
              </div>
              <span class="material-symbols-outlined text-[15px] text-slate-400 shrink-0">lock</span>
            </div>
          @elseif(($item['method'] ?? 'GET') === 'POST')
            <form method="POST" action="{{ $item['route'] }}" class="m-0">
              @csrf
              <button type="submit"
                      data-nav-item="{{ $item['id'] }}"
                      class="w-full text-left sidebar-nav-link group flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs transition-all relative text-slate-700 hover:text-[#0056B3] hover:bg-slate-50 font-medium">
                <span class="material-symbols-outlined sidebar-nav-icon text-[19px] transition-colors shrink-0 text-slate-400 group-hover:text-[#0056B3]">
                  {{ $item['icon'] }}
                </span>
                <div class="min-w-0 flex-1">
                  <span class="truncate block font-semibold leading-snug">{{ $item['label'] }}</span>
                </div>
                @if(!empty($item['badge']))
                  <span class="sidebar-nav-badge text-[10px] font-bold px-2 py-0.5 rounded-full whitespace-nowrap shrink-0 {{ $item['badgeClass'] }}">
                    {{ $item['badge'] }}
                  </span>
                @endif
              </button>
            </form>
          @else
            <a href="{{ $item['route'] }}"
               data-nav-item="{{ $item['id'] }}"
               @if(!empty($item['onclick'])) onclick="{!! $item['onclick'] !!}" @endif
               class="sidebar-nav-link group flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs transition-all relative
                      {{ $isSelected
                         ? 'bg-[#0056B3] text-white font-semibold shadow-sm'
                         : 'text-slate-700 hover:text-[#0056B3] hover:bg-slate-50 font-medium' }}">

              <span class="material-symbols-outlined sidebar-nav-icon text-[19px] transition-colors shrink-0
                           {{ $isSelected ? 'text-white material-symbols-fill' : 'text-slate-400 group-hover:text-[#0056B3]' }}">
                {{ $item['icon'] }}
              </span>

              <div class="min-w-0 flex-1">
                <span class="truncate block font-semibold leading-snug">{{ $item['label'] }}</span>
              </div>

              @if(!empty($item['badge']))
                <span data-original-badge="{{ $item['badgeClass'] }}"
                      class="sidebar-nav-badge text-[10px] font-bold px-2 py-0.5 rounded-full whitespace-nowrap shrink-0
                             {{ $isSelected ? 'bg-white/20 text-white' : $item['badgeClass'] }}">
                  {{ $item['badge'] }}
                </span>
              @endif
            </a>
          @endif
        @endforeach
      </nav>
    </div>

  </div>

  <!-- User Account Footer Profile -->
  <div class="p-3.5 border-t border-slate-100 bg-slate-50/60 space-y-2.5">
    <a href="{{ route('password.edit') }}"
       class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold transition-all {{ $active === 'change_password' ? 'bg-[#0056B3] text-white shadow-sm' : 'bg-white text-slate-700 hover:text-[#0056B3] hover:bg-blue-50/60 border border-slate-200/80' }}">
      <span class="material-symbols-outlined text-[17px] {{ $active === 'change_password' ? 'text-white' : 'text-slate-400' }}">key</span>
      <span>Ubah Password</span>
    </a>

    <div class="flex items-center justify-between gap-2">
      <div class="flex items-center gap-2.5 min-w-0">
        <div class="w-8 h-8 rounded-lg bg-gradient-to-tr from-[#0056B3] to-[#02796B] text-white flex items-center justify-center font-bold text-xs flex-shrink-0">
          {{ $initials }}
        </div>
        <div class="flex flex-col min-w-0">
          <span class="text-xs font-bold text-slate-800 truncate">{{ $userName }}</span>
          <span class="text-[10px] text-slate-400 truncate">{{ $userRoleLabel }}</span>
        </div>
      </div>
      <form method="POST" action="{{ route('logout') }}" class="m-0">
        @csrf
        <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors" title="Keluar">
          <span class="material-symbols-outlined text-[18px]">logout</span>
        </button>
      </form>
    </div>
  </div>
</aside>
