# Overview Lengkap Aplikasi SIM-PKL JTIK PNJ 2026
*(Dokumen Acuan Teknis & Fungsional untuk Penyusunan Laporan)*

---

## 1. Identitas & Gambaran Umum Aplikasi

- **Nama Sistem:** Sistem Informasi Manajemen Praktik Kerja Lapangan (**SIM-PKL**)
- **Instansi:** Jurusan Teknik Informatika dan Komputer (**JTIK**), Politeknik Negeri Jakarta (**PNJ**)
- **Program Studi / Jurusan Terkelola:**
  1. **TI** — Teknik Informatika (D4)
  2. **TMJ** — Teknik Multimedia dan Jaringan (D4)
  3. **TMD** — Teknik Multimedia Digital (D4)
  4. **RKS** — Rekayasa Keamanan Siber (D4)
- **Tujuan Utama:** Mendigitalisasi seluruh siklus administrasi, pelaksanaan, bimbingan, dan evaluasi Praktik Kerja Lapangan (PKL) mahasiswa dari formulir **Surat Pengantar hingga Form F1–F7** tanpa ketergantungan tanda tangan basah, sekaligus menyediakan perhitungan nilai akhir berbasis **Fuzzy Logic Takagi-Sugeno-Kang (TSK) Orde-1**.

### Fitur Unggulan Aplikasi
1. **Multi-Role Access Control (5 Peran Eksklusif):** Admin Jurusan, Koordinator Program Studi (KPS), Dosen Pembimbing, Pembimbing Industri (DUDI), dan Mahasiswa.
2. **Isolasi Data Berbasis Jurusan (`TI`, `TMJ`, `TMD`, `RKS`):** Masing-masing Admin Jurusan hanya dapat mengelola data mahasiswa, surat pengantar, plotting F1, dan akun pada jurusannya sendiri.
3. **Progressive Disclosure 4 Tahap pada Portal Mahasiswa:** Kartu aktivitas dan menu sidebar mahasiswa terbuka bertahap mengikuti penyelesaian tahap administratif (Surat Pengantar → Perusahaan → Dosen Pembimbing → Pelaksanaan F2/F3/F4).
4. **Alur 4-Fase Plotting & Penetapan Dosen Pembimbing (Form F1):** Mendukung rekomendasi mahasiswa, plotting oleh Admin Jurusan, *approval* final oleh KPS, sistem revisi KPS ke Admin, serta batas kuota maksimal **7 mahasiswa per dosen**.
5. **Otomasi Akun Mitra Industri (DUDI):** Pengesahan perusahaan baru oleh Admin otomatis membuat 1 akun Penanggung Jawab Industri (`DUDI-XXXX`) dan mengirim kredensial via email.
6. **Logbook Harian (Form F3) dengan Deteksi *Backdate* & Dual-Review:** Menghitung keterlambatan pengisian (`hari_terlambat`) otomatis dan mendukung verifikasi dari Pembimbing Industri serta review dari Dosen Pembimbing.
7. **Buku Bimbingan Dosen (Form F4) dengan Slot Jam, Revisi Jadwal & 4-Status Lifecycle:** Mahasiswa memilih tanggal dan 4 slot jam tetap; dosen dapat meminta revisi jadwal disertai catatan ketersediaan waktu, meng-ACC waktu sambil mengirim pesan/link Zoom (`pending`), memulai sesi (`berjalan`), dan menyelesaikan sesi (`selesai`) menuju syarat minimal **8 sesi**.
8. **Evaluasi Berbasis KUK (F5 Bobot 40% & F6 Bobot 60%) + Penguncian Nilai Permanen + Engine Fuzzy Sugeno Orde-1 (Python 3):** Menjamin objektivitas penilaian dengan skala output akurat `XX.X/100`.
9. **Legalisasi Dokumen Digital (Surat Pengantar & F1–F7):** Cetak ber-KOP resmi JTIK PNJ menggunakan simbol Checklist Oval ($\checkmark$) dan Stempel Digital PNJ (`stempel-pnj.svg`).

---

## 2. Arsitektur Sistem & Stack Teknologi

### 2.1 Spesifikasi Teknologi
| Lapisan | Teknologi yang Digunakan | Keterangan |
| :--- | :--- | :--- |
| **Backend Framework** | Laravel 13 (PHP 8.3+ / 8.5) | Arsitektur MVC, Eloquent ORM, validasi & otorisasi berbasis peran dan jurusan |
| **Frontend & UI** | Laravel Blade, Tailwind CSS v4, Material Symbols Outlined, Vite 8 | Tampilan responsif berbasis komponen kartu, modal interaktif, dan sidebar dinamis per peran |
| **Engine Fuzzy Logic** | Python 3 (`scripts/compute_fuzzy.py`) | Metode **Takagi-Sugeno-Kang (TSK) Orde-1** per kategori KUK, dipanggil via Symfony `Process` dengan *fallback* pure-PHP di `FuzzyScoringService` |
| **Basis Data** | MySQL (Operasional) & SQLite `:memory:` (Testing) | 9 tabel inti relasional dengan konvensi prefix `form_f1_*` s.d. `form_f6_*` |
| **Penyimpanan Berkas** | Laravel Storage (`public` disk) | Menyimpan bukti diterima industri (`surat-keterangan-industri/`) dan lampiran surat pernyataan F1 |
| **Dokumen & Cetak PDF** | Blade HTML Print-to-PDF (`@media print`, `window.print()`) | Template cetak resmi ber-KOP JTIK PNJ + Stempel Digital SVG |
| **Pengujian & Kualitas Kode** | PHPUnit 12 & Laravel Pint | Pengujian fitur otomatis (*Feature Tests*) dan standarisasi format kode PHP |

### 2.2 Struktur Direktori Utama Aplikasi
```text
Project_PBL/
├── app/
│   ├── Http/Controllers/
│   │   ├── AuthController.php          # Login multi-identifier (NIM/NIP/DUDI-ID/Email), validasi tab peran & DUDI pending
│   │   ├── AdminController.php         # Dashboard Admin terisolasi jurusan, CRUD mahasiswa/industri, surat pengantar, plotting F1, reset password
│   │   ├── KpsController.php           # Dashboard KPS, approve/revisi F1, monitoring kuota 7 mhs/dosen, direct plot, reassign, unassign
│   │   ├── F1Controller.php            # Pengajuan rekomendasi dosen F1 oleh mahasiswa & pembatalan
│   │   ├── IndustriController.php      # Dashboard DUDI, CRUD tugas F2, ACC/revisi logbook F3, input & kunci evaluasi F5
│   │   ├── LogbookController.php       # CRUD logbook F3 mahasiswa (hitung backdate) & review status/feedback oleh dosen
│   │   ├── BimbinganF4Controller.php   # Penjadwalan F4 mahasiswa, revisi jadwal dosen, ACC + link Zoom, mulai & selesai bimbingan
│   │   ├── PenilaianController.php     # Request surat pengantar & tempat PKL, input & kunci evaluasi F6, eksekusi kalkulasi Fuzzy
│   │   ├── FormController.php          # Halaman dedikasi Form F2, F4, F5, dan F6 per peran
│   │   └── DokumenController.php       # Render halaman cetak Surat Pengantar, bukti diterima, dan Form F1–F7
│   ├── Models/
│   │   ├── User.php                    # Model pengguna terpusat + normalisasi & scope isolasi jurusan (TI, TMJ, TMD, RKS)
│   │   ├── Industri.php                # Profil perusahaan mitra DUDI & status verifikasi
│   │   ├── PengajuanMagang.php         # Transaksi inti PKL (surat pengantar, penempatan, dosen, nilai fuzzy)
│   │   ├── F1Application.php           # Pengajuan & riwayat 4-fase Form F1
│   │   ├── TugasF2.php                 # Item tugas & spesifikasi industri (Form F2)
│   │   ├── Logbook.php                 # Jurnal harian PKL (Form F3)
│   │   ├── BimbinganF4.php             # Sesi, jadwal, slot jam, dan status bimbingan (Form F4)
│   │   ├── EvaluasiF5.php              # 10 KUK penilaian industri + lock status (Form F5)
│   │   └── EvaluasiF6.php              # 9 KUK penilaian dosen + lock status (Form F6)
│   └── Services/
│       └── FuzzyScoringService.php     # Bridge Laravel <-> Python Fuzzy Sugeno + fallback PHP
├── scripts/
│   └── compute_fuzzy.py                # Engine Python Fuzzy Sugeno Orde-1 berbasis KUK
├── resources/views/
│   ├── auth/login.blade.php            # Halaman autentikasi berbasis tab peran
│   ├── layouts/                        # Layout utama & sidebar dinamis per peran
│   ├── dashboard/                      # Dashboard Admin, KPS, Industri, Dosen, dan Mahasiswa
│   ├── form/                           # Halaman dedikasi F2, F4, F5, dan F6
│   ├── logbook/                        # Halaman logbook F3 Mahasiswa & Dosen
│   └── dokumen/                        # Template cetak Surat Pengantar & Form F1–F7
├── database/
│   ├── migrations/                     # 19 file migrasi skema basis data
│   └── seeders/DatabaseSeeder.php      # Akun awal 4 Admin jurusan, KPS, Dosen, Mitra DUDI, Mahasiswa
├── routes/web.php                      # Seluruh definisi routing aplikasi
└── tests/Feature/                      # Suite pengujian otomatis PHPUnit
```

---

## 3. Aktor, Autentikasi, Navigasi Menu & Isolasi Data

### 3.1 Mekanisme Autentikasi (`AuthController`)
- Login dapat menggunakan **Email** atau **Identifier** (`NIM` untuk mahasiswa, `NIP` untuk dosen/admin/KPS, `DUDI-XXXX` untuk mitra industri).
- Halaman login menyediakan pemilihan tab peran: **Mahasiswa**, **Dosen Pembimbing**, **Mitra DUDI**, dan **Admin / KPS** (Admin dan KPS digabung pada satu tab login dan diarahkan otomatis ke dashboard masing-masing berdasarkan kolom `role`).
- **Validasi Akun DUDI Pending:** Jika email PJ perusahaan yang belum di-Accept Admin mencoba login pada tab Mitra DUDI, sistem menampilkan pesan bahwa perusahaan masih berstatus *Pending* dan menunggu verifikasi Admin.
- **Keamanan Kata Sandi:** Fitur *Forgot Password* mandiri sengaja ditiadakan; reset kata sandi hanya dilakukan secara manual oleh Admin Jurusan.

### 3.2 Peran, Navigasi Sidebar & Hak Akses
| Peran | Menu Navigasi Sidebar | Wewenang Utama |
| :--- | :--- | :--- |
| **Admin Jurusan (`admin`)** | 1. Verifikasi Pengajuan *(badge antrean)*<br>2. Plotting Dosen (F1) *(badge antrean)*<br>3. Data Mahasiswa & PKL<br>4. Mitra Industri (DUDI) *(badge pending)*<br>5. Dosen & Akun Pengguna | CRUD & Import CSV mahasiswa (terisolasi jurusan), terbitkan/tolak/reset Surat Pengantar, verifikasi & *forward* tempat PKL, CRUD & ACC/Reject mitra industri + auto-generate akun DUDI, plotting F1 ke KPS, manual reset password. |
| **KPS (`kps`)** | 1. Ringkasan KPS<br>2. Penetapan F1 *(badge pending KPS)*<br>3. Kuota Dosen *(badge jumlah dosen)*<br>4. Rekap Mahasiswa | Approve final plotting F1 dari Admin, minta revisi plotting ke Admin, monitoring kapasitas 7 mahasiswa/dosen, plotting langsung, *reassign* dosen, dan *unassign* mahasiswa. |
| **Pembimbing Industri (`industri`/`dudi`)** | 1. Mahasiswa Magang<br>2. Matriks Tugas (F2)<br>3. Logbook Harian (F3)<br>4. Evaluasi Kinerja (F5) *(badge 40%)* | CRUD & ubah status tugas F2 (`todo`, `in_progress`, `acc`), ACC/revisi logbook F3 mahasiswa yang magang di perusahaannya, input & kunci permanen evaluasi F5 (rahasia). |
| **Dosen Pembimbing (`dosen`)** | 1. Mahasiswa Bimbingan *(badge kuota `X/7`)*<br>2. Matriks Tugas (F2)<br>3. Logbook Harian (F3) *(badge pending)*<br>4. Buku Bimbingan (F4)<br>5. Evaluasi Akademik (F6) *(badge 60%)* | Monitor tugas F2 (*Read-Only*), review & beri feedback logbook F3, kelola pengajuan & pelaksanaan bimbingan F4 (revisi jadwal, ACC + link Zoom, mulai, selesai, catat langsung), input & kunci permanen evaluasi F6, eksekusi kalkulasi Fuzzy Logic. |
| **Mahasiswa (`mahasiswa`)** | 1. Dashboard & Penempatan<br>2. Matriks Tugas (F2) *(terkunci hingga Tahap 2 ACC)*<br>3. Logbook Harian (F3) *(terkunci hingga Tahap 3)*<br>4. Bimbingan Dosen (F4) *(terkunci hingga Tahap 3)* | Ajukan Surat Pengantar, ajukan perusahaan + upload Bukti Diterima, pilih rekomendasi dosen F1 (jurusan sama, kuota < 7), isi logbook F3, ajukan & revisi jadwal bimbingan F4, lihat nilai akhir Fuzzy, cetak Surat Pengantar & F1–F7. |

### 3.3 Aturan Isolasi Jurusan & Kuota Pembimbing
- Setiap akun internal (`admin`, `mahasiswa`, `dosen`, `kps`) memiliki kolom `jurusan` yang dinormalisasi otomatis oleh `User::resolveJurusanCode()` ke salah satu kode: **`TI`**, **`TMJ`**, **`TMD`**, atau **`RKS`**.
- **Admin Jurusan** hanya melihat dan memproses mahasiswa, surat pengantar, plotting F1, dan daftar dosen dari jurusannya sendiri (`User::scopeSameJurusan`, `PengajuanMagang::scopeForAdmin`, `F1Application::scopeForAdmin`, `AdminController::authorizeJurusan`). Upaya manipulasi data jurusan lain langsung ditolak dengan HTTP **403 Forbidden**.
- **Kuota Bimbingan Dosen:** Setiap dosen dibatasi maksimal **7 mahasiswa bimbingan** aktif. Validasi kuota ditegakkan pada tahap pemilihan mahasiswa (F1), plotting oleh Admin, approval oleh KPS, direct plot, maupun *reassign*.

---

## 4. Alur Kerja Lengkap Aplikasi (End-to-End Flow)

### 4.1 Diagram Alur Utama Siklus PKL

```mermaid
flowchart TD
    A["Tahap 0: Admin Jurusan<br/>Tambah / Import Mahasiswa"] --> B["Tahap 1: Mahasiswa Ajukan<br/>Surat Pengantar PKL (status: pending)"]
    B --> C{"Verifikasi Admin Jurusan"}
    C -- "Ditolak + Catatan" --> B
    C -- "Diterbitkan + Nomor Surat" --> D["Tahap 2: Mahasiswa Pilih/Input Perusahaan<br/>& Upload Bukti Diterima (status_penempatan: pending)"]
    D --> E{"Verifikasi Industri & Penempatan (Admin)"}
    E -- "Tolak / Reset ke Draft" --> D
    E -- "ACC Industri Baru (Auto Akun DUDI)<br/>atau Forward Industri Terdaftar" --> F["Tahap 3 (Fase 1): Mahasiswa Pilih<br/>Rekomendasi Dosen F1 (pending_admin)"]
    F --> G["Tahap 3 (Fase 2): Admin Jurusan<br/>Plotting Dosen Jurusan Sama (pending_kps)"]
    G --> H{"Tahap 3 (Fase 3 & 4): Review KPS"}
    H -- "Minta Revisi + Catatan (revision_requested)" --> G
    H -- "Approve Final (approved + SHA-256)<br/>dosen_id ditetapkan & acc_kps" --> I["Tahap 4: Pelaksanaan PKL"]
    I --> I1["Form F2: DUDI Kelola Tugas<br/>(todo -> in_progress -> acc)"]
    I --> I2["Form F3: Mahasiswa Isi Logbook<br/>(Backdate + Review DUDI & Dosen)"]
    I --> I3["Form F4: Bimbingan Dosen<br/>(pengajuan -> pending -> berjalan -> selesai, min. 8 sesi)"]
    I1 & I2 & I3 --> J["Tahap 5: Evaluasi Akhir"]
    J --> J1["Form F5: DUDI Input 10 KUK (40%) & Kunci Nilai"]
    J --> J2["Form F6: Dosen Input 9 KUK (60%) & Kunci Nilai"]
    J1 & J2 --> K{"Validasi Syarat Fuzzy:<br/>F4 Selesai >= 8, F5 & F6 Ada"}
    K -- "Memenuhi Syarat" --> L["Eksekusi Python Fuzzy Sugeno Orde-1<br/>Skor Akhir XX.X/100 + Cetak F1-F7"]
```

### 4.2 Penjelasan Detail Setiap Tahap

#### Tahap 1 — Pengajuan & Penerbitan Surat Pengantar PKL
1. Mahasiswa login ke `/dashboard/mahasiswa`. Pada awal proses, hanya kartu **Tahap 1 (Surat Pengantar)** yang aktif.
2. Mahasiswa melengkapi data diri (Nama, NIM, Prodi, No. HP), nama & alamat perusahaan tujuan surat, posisi magang, dan rencana periode PKL (`tanggal_mulai` – `tanggal_selesai`), lalu mengirim permohonan (`POST /mahasiswa/request-surat-pengantar` dengan `tahap = surat_pengantar`).
3. Record tersimpan pada `pengajuan_magangs` dengan `status_surat_pengantar = pending`.
4. Admin Jurusan membuka tab **Verifikasi Pengajuan**, kemudian:
   - **Accept & Terbitkan:** Sistem membuat nomor surat otomatis `B/{ID}/PL3.TIK/PKL/{TAHUN}` dan mengubah status menjadi `diterbitkan`. Mahasiswa dapat mencetak Surat Pengantar ber-KOP resmi di `/dokumen/surat-pengantar/{pengajuan}`.
   - **Tolak:** Admin mengisi `catatan_penolakan` wajib; status menjadi `ditolak` dan form mahasiswa terbuka kembali untuk perbaikan.

#### Tahap 2 — Pengajuan Perusahaan / Tempat PKL & Verifikasi Mitra DUDI
1. Setelah Surat Pengantar `diterbitkan`, kartu **Tahap 2 (Pengajuan Perusahaan)** otomatis terbuka.
2. Mahasiswa memilih salah satu dari dua opsi:
   - **Memilih Mitra Industri Terdaftar** (`industri_id` dari daftar industri `status_verifikasi = acc`), atau
   - **Menginput Perusahaan Baru** (nama perusahaan, bidang usaha, alamat, kota, kontak person, email PJ, telepon) yang otomatis dicatat di tabel `industris` berstatus `pending`.
3. Mahasiswa dapat mengunggah **Bukti Diterima / Surat Keterangan Industri** (`PDF/JPG/JPEG/PNG`, maks 5 MB) yang dapat dilihat kembali oleh Admin via `/dokumen/surat-keterangan/{pengajuan}`.
4. **Proteksi Anti-Spam:** Selama penempatan berstatus `pending` atau sudah `acc`, mahasiswa tidak dapat mengirim pengajuan ganda.
5. **Tindakan Admin Jurusan:**
   - **ACC Industri Baru / Terbitkan Penempatan:** Status industri menjadi `acc`, `status_penempatan` menjadi `acc`, dan bila industri belum memiliki akun DUDI, sistem otomatis membuat **1 akun DUDI** (`role = industri`, `identifier = DUDI-XXXX`, password `password123`) serta mengirim email kredensial.
   - **Forward ke Industri Terdaftar:** Memindahkan penempatan mahasiswa ke perusahaan mitra yang sudah terverifikasi (`acc`) dan membersihkan record usulan duplikat.
   - **Tolak / Reset ke Draft:** Jika perusahaan menolak mahasiswa, Admin dapat menekan *Reset ke Draft* (`status_surat_pengantar = draft`, `status_penempatan = null`) atau *Hapus Tempat PKL* agar mahasiswa dapat mengajukan perusahaan baru.

#### Tahap 3 — Alur 4-Fase Plotting & Penetapan Dosen Pembimbing (Form F1)
1. **Fase 1 (Usulan Mahasiswa):** Setelah tempat PKL disahkan, kartu **Tahap 3 (Form F1)** terbuka. Sistem hanya menampilkan dosen dengan **jurusan sama** dan **kuota < 7 mahasiswa**. Mahasiswa mengirim rekomendasi dosen beserta nama perusahaan dan judul magang (`POST /f1/select-dosen`) → `form_f1_pengajuan.status = pending_admin`. Mahasiswa dapat membatalkan selama masih `pending_admin`.
2. **Fase 2 (Plotting oleh Admin Jurusan):** Pada tab **Plotting Dosen (F1)**, Admin meninjau rekomendasi mahasiswa (atau melakukan *direct plot* mahasiswa–dosen dari jurusan yang sama) lalu meneruskannya ke KPS (`POST /admin/f1/{application}/plot`) → `status = pending_kps`, `plotted_by` & `plotted_at` tercatat.
3. **Fase 3 (Approval oleh KPS):** Pada `/dashboard/kps`, KPS menyetujui hasil plotting Admin (`POST /kps/f1/{application}/approve`) → sistem memeriksa ulang kuota < 7, menghasilkan `signature_hash` (SHA-256), menetapkan `users.dosen_id`, mengubah `form_f1_pengajuan.status = approved`, dan menyinkronkan `pengajuan_magangs.status_dosen = acc_kps`.
4. **Fase 4 (Sistem Revisi KPS → Admin):** Bila KPS tidak setuju, KPS mengirim permintaan revisi (`POST /kps/f1/{application}/revisi`) dengan `revision_notes` wajib → status kembali ke `revision_requested` di antrean Admin untuk di-plot ulang.
5. **Kontrol Tambahan KPS:** KPS dapat melakukan **Plotting Langsung** (`kps.student.plot`), **Reassign** pemindahan dosen (`kps.student.reassign`), dan **Unassign** pembatalan penempatan (`kps.student.unassign`) untuk menjaga keseimbangan beban bimbingan.

#### Tahap 4A — Matriks Tugas & User Requirement (Form F2)
- **Pembimbing Industri (DUDI)** mengelola daftar tugas mahasiswa di tab **Matriks Tugas (F2)**: tambah tugas (`modul_pekerjaan`, `spesifikasi_kebutuhan`, `target_minggu`), ubah status (`todo` → `in_progress` → `acc`) beserta `catatan_industri`, dan hapus tugas.
- **Mahasiswa** (`/form/f2/mahasiswa`) dan **Dosen Pembimbing** (`/form/f2/dosen`) hanya memiliki akses **Read-Only** untuk memantau progres tugas berdasarkan kategori status serta mencetak rekap PDF F2.

#### Tahap 4B — Logbook Harian Industri & Deteksi *Backdate* (Form F3)
- **Mahasiswa** (`/logbook/mahasiswa` atau dashboard) mencatat aktivitas harian (`subject`, `tanggal`, `content`). Jika `tanggal` < hari ini, sistem menghitung selisih hari ke kolom `hari_terlambat` dan memberi label **Terlambat N Hari**.
- **Pembimbing Industri (DUDI)** memberikan **ACC** (`status_industri = acc`, `status = approved`) atau **Revisi** (`status_industri = revisi`, `status = revision`) disertai `catatan_industri`.
- **Dosen Pembimbing** (`/logbook/dosen`) dapat memfilter logbook per mahasiswa bimbingan dan memberikan status review (`approved` / `pending` / `revision`) beserta arahan (`feedback`).
- Jika mahasiswa mengedit logbook yang diminta revisi, status otomatis kembali ke `pending` untuk ditinjau ulang.

#### Tahap 4C — Buku Bimbingan Dosen (Form F4): Penjadwalan Slot Jam, Revisi Jadwal & 4-Status Lifecycle

```mermaid
sequenceDiagram
    actor Mhs as Mahasiswa
    participant Sys as SIM-PKL (Form F4)
    actor Dsn as Dosen Pembimbing

    Mhs->>Sys: Ajukan Bimbingan (Tanggal + 1 dari 4 Slot Jam + Materi)
    Note right of Sys: Status = pengajuan

    alt Dosen Berhalangan pada Jadwal Diajukan
        Dsn->>Sys: Minta Revisi Jadwal + Isi Text Box Ketersediaan Waktu
        Note right of Sys: Status = revisi (catatan_revisi_jadwal tersimpan)
        Mhs->>Sys: Lihat Pesan Dosen & Ubah Tanggal/Jam
        Note right of Sys: Status kembali = pengajuan
    end

    Dsn->>Sys: ACC Waktu + Kirim Deskripsi / Link Zoom
    Note right of Sys: Status = pending (deskripsi_jadwal tampil & clickable)
    Dsn->>Sys: Klik "Mulai Bimbingan"
    Note right of Sys: Status = berjalan (mulai_at tercatat)
    Dsn->>Sys: Klik "Selesai Bimbingan" (+ Opsional Progres & Arahan Dosen)
    Note right of Sys: Status = selesai (selesai_at tercatat, dihitung ke syarat 8 sesi)
```

- **4 Slot Jam Bimbingan Tetap:**
  1. `09:00 - 10:00 WIB`
  2. `10:00 - 11:00 WIB`
  3. `13:00 - 14:00 WIB`
  4. `15:00 - 16:00 WIB`
- **Rincian Status Bimbingan F4:**
  - **`pengajuan`:** Mahasiswa baru mengajukan tanggal & jam (mahasiswa masih boleh mengedit atau membatalkan).
  - **`revisi`:** Dosen tidak bisa di jadwal tersebut dan mengirim catatan ketersediaan waktu (`catatan_revisi_jadwal`); mahasiswa diminta mengubah tanggal & jam lalu mengajukan ulang.
  - **`pending`:** Dosen sudah ACC jadwal dan mengirimkan pesan/deskripsi jadwal (`deskripsi_jadwal`), misalnya link Zoom/Google Meet yang otomatis dapat diklik mahasiswa. Mahasiswa tidak lagi dapat mengubah/membatalkan.
  - **`berjalan`:** Dosen menekan tombol **Mulai Bimbingan** (`mulai_at` terekam).
  - **`selesai`:** Dosen menekan tombol **Selesai Bimbingan** (`selesai_at` terekam, opsional menambahkan progres laporan dan `catatan_dosen`). Hanya status `selesai` (serta alias historis `acc`) yang dihitung menuju syarat minimum **8 sesi bimbingan** dan dicetak pada PDF Form F4.
- Dosen juga tetap dapat mencatat sesi bimbingan secara langsung (*Catat Sesi Bimbingan*) yang otomatis tersimpan dengan status `selesai`.

#### Tahap 5 — Evaluasi F5 & F6, Penguncian Nilai, Kalkulasi Fuzzy & Form F7
1. **Form F5 (`/form/f5/industri`):** Pembimbing Industri menginput 10 nilai KUK (rentang 5–10, total maks 100) + saran industri. Nilai dapat diedit berulang kali selama belum dikunci, lalu dikunci permanen dengan tombol **Kunci Nilai** (`is_locked = true`).
2. **Form F6 (`/form/f6/dosen`):** Dosen Pembimbing menginput 9 nilai KUK (total maks 100) + catatan dosen, dan mengunci permanen melalui tombol **Kunci Nilai**.
3. **Kalkulasi & Transmisi Nilai Fuzzy (`POST /dosen/pengajuan/{pengajuan}/kalkulasi-fuzzy`):**
   - Memvalidasi 3 prasyarat: **(a)** minimal 8 sesi bimbingan F4 berstatus `selesai`, **(b)** Evaluasi F5 tersedia, dan **(c)** Evaluasi F6 tersedia.
   - Menjalankan `FuzzyScoringService::calculate()` → `scripts/compute_fuzzy.py`, menyimpan `nilai_akhir_fuzzy` (contoh: `86.6/100`), `fuzzy_score_num`, dan `fuzzy_percentage`, lalu menampilkannya di dashboard mahasiswa.
4. **Cetak Dokumen Akhir:** Form F4, F5, F6, dan Surat Pernyataan Selesai PKL (**Form F7**) tersedia untuk dicetak/diunduh sebagai PDF resmi.

---

## 5. Spesifikasi Evaluasi KUK & Engine Fuzzy Logic Sugeno Orde-1

### 5.1 Tabel Kriteria Unjuk Kerja (KUK) & Bobot Penilaian

#### A. Form F5 — Evaluasi Pembimbing Industri / DUDI (Bobot Akhir: **40%**, Total Maksimal: **100**)
| Kategori | Kode KUK | Indikator Penilaian | Nama Kolom DB | Rentang Nilai | Maks Kategori |
| :--- | :---: | :--- | :--- | :---: | :---: |
| **Softskill** | 1.1 | Komunikasi | `skor_komunikasi` | 5 – 10 | **50** |
| | 1.2 | Berpikir Kritis | `skor_berpikir_kritis` | 5 – 10 | |
| | 1.3 | Kerjasama Tim | `skor_kerjasama` | 5 – 10 | |
| | 1.4 | Inisiatif | `skor_inisiatif` | 5 – 10 | |
| | 1.5 | Literasi Digital | `skor_literasi` | 5 – 10 | |
| **Hardskill** | 2.1 | Deskripsi Produk | `skor_deskripsi_produk` | 5 – 10 | **50** |
| | 2.2 | Spesifikasi Teknis | `skor_spesifikasi` | 5 – 10 | |
| | 2.3 | Desain Sistem/Produk | `skor_desain` | 5 – 10 | |
| | 2.4 | Implementasi | `skor_implementasi` | 5 – 10 | |
| | 2.5 | Pengujian | `skor_pengujian` | 5 – 10 | |

#### B. Form F6 — Evaluasi Akademik Dosen Pembimbing PNJ (Bobot Akhir: **60%**, Total Maksimal: **100**)
| Kategori | Kode KUK | Indikator Penilaian | Nama Kolom DB | Rentang Nilai | Maks Kategori |
| :--- | :---: | :--- | :--- | :---: | :---: |
| **Pelaporan** | 1.1 | Kesesuaian Judul | `skor_kesesuaian_judul` | 5 – 10 | **30** |
| | 1.2 | Tata Bahasa | `skor_tata_bahasa` | 5 – 10 | |
| | 1.3 | Format Laporan | `skor_format_laporan` | 5 – 10 | |
| **Presentasi** | 2.1 | Penguasaan Pengetahuan | `skor_pengetahuan` | 5 – 10 | **40** |
| | 2.2 | Kemampuan Tanya Jawab | `skor_tanya_jawab` | 5 – 10 | |
| | 2.3 | Etika Presentasi | `skor_etika` | 5 – 10 | |
| | 2.4 | Justifikasi Argumen | `skor_justifikasi` | 5 – 10 | |
| **Bimbingan** | 3.1 | Rutinitas Bimbingan | `skor_rutinitas_bimbingan` | 5 – 15 | **30** |
| | 3.2 | Progres Pelaksanaan | `skor_progres` | 5 – 15 | |

### 5.2 Formulasi Matematis Metode Fuzzy Takagi-Sugeno-Kang (TSK) Orde-1
Engine `scripts/compute_fuzzy.py` memproses setiap kategori secara terpisah (2 kategori pada F5 dan 3 kategori pada F6):

1. **Akumulasi Skor Mentah Kategori:**
   $$\text{raw\_cat\_score} = \sum_{j} \text{KUK}_j, \quad \text{max\_cat\_score} = N_{\text{KUK}} \times \text{max\_point}$$
2. **Fuzzifikasi Proporsional** terhadap batas domain $M = \text{max\_cat\_score}$:
   - `kurang`: Trapesium Bahu Kiri $[0,\ 0,\ 0.50M,\ 0.65M]$
   - `cukup`: Segitiga $[0.50M,\ 0.65M,\ 0.80M]$
   - `baik`: Segitiga $[0.65M,\ 0.80M,\ 0.92M]$
   - `sangat_baik`: Trapesium Bahu Kanan $[0.80M,\ 0.92M,\ M,\ M]$
3. **Rule Base Sugeno Orde-1 (4 Aturan per Kategori)** dengan fungsi konsekuen linear $z_i = \text{clamp}(p_i \cdot x + r_i,\ 0,\ M)$:
   - **R1 (`kurang`):** $z_1 = 0.92x - 0.02M$
   - **R2 (`cukup`):** $z_2 = 0.97x - 0.01M$
   - **R3 (`baik`):** $z_3 = 1.00x + 0.01M$
   - **R4 (`sangat_baik`):** $z_4 = 1.00x + 0.02M$
4. **Defuzzifikasi Rata-rata Terbobot (*Weighted Average*) per Kategori:**
   $$Z_{\text{cat}} = \frac{\sum_{i=1}^{4} \alpha_i \cdot z_i}{\sum_{i=1}^{4} \alpha_i}$$
5. **Agregasi Total Form, Nilai Akhir (0–100) & Konversi Grade:**
   $$\text{Total F5} = Z_{\text{softskill}} + Z_{\text{hardskill}}, \qquad \text{Total F6} = Z_{\text{pelaporan}} + Z_{\text{presentasi}} + Z_{\text{bimbingan}}$$
   $$\text{Nilai Akhir} = \text{round}\big(0.40 \times \text{Total F5} + 0.60 \times \text{Total F6},\ 1\big)$$
   Hasil ditampilkan dalam format **`XX.X/100`** beserta **Grade (Nilai Huruf)** sesuai skala PNJ:
   `81–100 = A` | `76–80,9 = A-` | `72–75,9 = B+` | `68–71,9 = B` | `64–67,9 = B-` | `60–63,9 = C+` | `56–59,9 = C` | `41–55,9 = D` | `01–40,9 = E`.
6. **Keandalan (*Fault Tolerance*):** Jika eksekusi `python3` pada server gagal atau mengeluarkan JSON tidak valid, `FuzzyScoringService` otomatis menjalankan implementasi identik *fallback* Fuzzy Sugeno Orde-1 dalam bahasa PHP dan mencatat peringatan pada log Laravel.

---

## 6. Sistem Legalisasi & Dokumen Digital (Surat Pengantar & F1–F7)

Seluruh dokumen resmi menghilangkan tanda tangan basah dan menggunakan **Simbol Checklist Oval ($\checkmark$)** + **Stempel Digital PNJ (`public/images/stempel-pnj.svg`)** pada template cetak HTML Print-to-PDF:

| Dokumen | Route | Template Blade | Keterangan Isi & Pengesahan |
| :--- | :--- | :--- | :--- |
| **Surat Pengantar PKL** | `/dokumen/surat-pengantar/{pengajuan}` | `dokumen/surat-pengantar.blade.php` | KOP resmi JTIK PNJ, nomor surat otomatis, identitas mahasiswa, perusahaan tujuan, rencana periode |
| **Bukti Diterima Industri** | `/dokumen/surat-keterangan/{pengajuan}` | File upload (`storage/app/public/...`) | Lampiran PDF/gambar resmi dari perusahaan tempat PKL |
| **Form F1** | `/dokumen/f1/{application}` | `dokumen/f1-pdf.blade.php` | Penetapan Dosen Pembimbing oleh KPS + hash SHA-256 + checklist & stempel PNJ |
| **Form F2** | `/dokumen/f2/{pengajuan}` | `dokumen/f2-pdf.blade.php` | Daftar spesifikasi tugas & status pengerjaan dari Pembimbing Industri |
| **Form F3** | `/dokumen/f3/{pengajuan}` | `dokumen/f3-pdf.blade.php` | Rekap logbook harian beserta penanda keterlambatan (*backdate*) & status verifikasi |
| **Form F4** | `/dokumen/f4/{pengajuan}` | `dokumen/f4-pdf.blade.php` | Rekap sesi bimbingan berstatus **Selesai** (tanggal, slot jam, materi, progres, arahan dosen) |
| **Form F5** | `/dokumen/f5/{pengajuan}` | `dokumen/f5-pdf.blade.php` | Lembar evaluasi 10 KUK Pembimbing Industri (bobot 40%) |
| **Form F6** | `/dokumen/f6/{pengajuan}` | `dokumen/f6-pdf.blade.php` | Lembar evaluasi 9 KUK Akademik Dosen (bobot 60%) & rekap nilai Fuzzy |
| **Form F7** | `/dokumen/f7/{pengajuan}` | `dokumen/f7-pdf.blade.php` | Surat Pernyataan Selesai PKL tervalidasi digital |

---

## 7. Perancangan Basis Data (Skema 9 Tabel Inti)

### 7.1 Ringkasan Tabel Database
| No | Nama Tabel | Fungsi Utama | Kolom Kunci & Catatan Penting |
| :-: | :--- | :--- | :--- |
| 1 | `users` | Akun terpusat seluruh 5 peran | `role`, `identifier` (NIM/NIP/DUDI-ID), `prodi`, `jurusan` (`TI`/`TMJ`/`TMD`/`RKS`), `dosen_id` (self-FK) |
| 2 | `industris` | Master perusahaan mitra DUDI | `user_id` (akun DUDI), `nama_perusahaan`, `status_verifikasi` (`pending`/`acc`/`reject`), `catatan_admin` |
| 3 | `pengajuan_magangs` | Entitas transaksi utama PKL | `mahasiswa_id`, `industri_id`, `dosen_id`, `status_surat_pengantar`, `status_penempatan`, `status_dosen`, `nomor_surat_pengantar`, `file_surat_keterangan`, `nilai_akhir_fuzzy`, `fuzzy_score_num`, `fuzzy_percentage`, `grade_akhir` |
| 4 | `form_f1_pengajuan` | Siklus 4-fase penetapan dosen | `student_id`, `recommended_dosen_id`, `dosen_id`, `plotted_by`, `plotted_at`, `status` (`pending_admin`, `pending_kps`, `revision_requested`, `approved`, `cancelled`), `signature_hash`, `revision_notes` |
| 5 | `form_f2_tugas` | Daftar tugas industri | `pengajuan_magang_id`, `modul_pekerjaan`, `spesifikasi_kebutuhan`, `target_minggu`, `status` (`todo`, `in_progress`, `acc`), `catatan_industri` |
| 6 | `form_f3_logbook` | Logbook harian PKL | `user_id`, `dosen_id`, `pengajuan_magang_id`, `subject`, `tanggal`, `hari_terlambat`, `content`, `status` (dosen), `status_industri` (DUDI), `feedback`, `catatan_industri` |
| 7 | `form_f4_bimbingan` | Jadwal & sesi bimbingan dosen | `pengajuan_magang_id`, `sesi_ke`, `tanggal_bimbingan`, `jam_bimbingan`, `deskripsi_jadwal`, `catatan_revisi_jadwal`, `materi_bimbingan`, `progres_laporan`, `catatan_dosen`, `status` (`pengajuan`, `revisi`, `pending`, `berjalan`, `selesai`, `acc`), `mulai_at`, `selesai_at` |
| 8 | `form_f5_evaluasi` | Evaluasi industri (40%) | `pengajuan_magang_id` (unique), 10 kolom skor KUK (`5–10`), `rata_rata_f5`, `saran_industri`, `is_locked`, `locked_at` |
| 9 | `form_f6_evaluasi` | Evaluasi akademik dosen (60%) | `pengajuan_magang_id` (unique), 9 kolom skor KUK (7 kolom `5–10`, 2 kolom `5–15`), `rata_rata_f6`, `catatan_dosen`, `is_locked`, `locked_at` |

### 7.2 Diagram Relasi Entitas (ERD)

```mermaid
erDiagram
    users ||--o{ users : "dosen_membimbing"
    users ||--o| industris : "akun_dudi"
    users ||--o{ pengajuan_magangs : "mahasiswa_mengajukan"
    users ||--o{ pengajuan_magangs : "dosen_membimbing"
    industris ||--o{ pengajuan_magangs : "menerima"
    users ||--o{ form_f1_pengajuan : "pengajuan_f1"
    users ||--o{ form_f3_logbook : "menulis_logbook"

    pengajuan_magangs ||--o{ form_f2_tugas : "memiliki"
    pengajuan_magangs ||--o{ form_f3_logbook : "merekam"
    pengajuan_magangs ||--o{ form_f4_bimbingan : "menjadwalkan"
    pengajuan_magangs ||--o| form_f5_evaluasi : "dinilai_dudi"
    pengajuan_magangs ||--o| form_f6_evaluasi : "dinilai_dosen"
```

---

## 8. Daftar Grup Endpoint / Routing Utama (`routes/web.php`)

| Modul / Peran | Method & URI | Nama Route | Fungsi |
| :--- | :--- | :--- | :--- |
| **Autentikasi** | `GET/POST /login`, `POST /logout`, `GET /dashboard` | `login`, `logout`, `dashboard` | Autentikasi multi-role & pengalihan portal sesuai peran |
| **Admin Jurusan** | `GET /dashboard/admin` | `dashboard.admin` | Dashboard terisolasi jurusan (5 tab manajemen) |
| | `POST/PUT/DELETE /admin/mahasiswa...` | `admin.mahasiswa.*` | Tambah, import CSV, edit full control, hapus tempat PKL, hapus mahasiswa |
| | `POST /admin/surat-pengantar/{pengajuan}/terbitkan\|tolak` | `admin.surat.*` | Penerbitan & penolakan Surat Pengantar / penempatan |
| | `POST/PUT/DELETE /admin/industri...` | `admin.industri.*` | CRUD, ACC (auto akun DUDI), dan Reject mitra industri |
| | `POST /admin/pengajuan/{pengajuan}/forward\|reset-to-draft` | `admin.pengajuan.*` | Forward ke industri terdaftar & reset ke Draft |
| | `POST /admin/f1/{application}/plot`, `POST /admin/students/plot` | `admin.f1.plot`, `admin.student.plot` | Plotting dosen F1 & plotting langsung ke KPS |
| | `POST /admin/users/{user}/reset-password` | `admin.users.reset-password` | Reset kata sandi manual |
| **KPS** | `GET /dashboard/kps` | `dashboard.kps` | Ringkasan, Penetapan F1, Kuota Dosen, Rekap Mahasiswa |
| | `POST /kps/f1/{application}/approve\|revisi\|reject` | `kps.f1.*` | Approval final & permintaan revisi F1 ke Admin |
| | `POST/DELETE /kps/students/plot\|reassign\|unassign` | `kps.student.*` | Direct plot, pindah dosen, dan pembatalan penempatan |
| **Industri (DUDI)** | `GET /dashboard/industri`, `GET /form/f5/industri` | `dashboard.industri`, `form.f5.industri` | Portal mitra industri & form evaluasi F5 |
| | `POST/PUT/DELETE /industri/.../tugas-f2` | `industri.tugas_f2.*` | CRUD & pembaruan status tugas F2 |
| | `POST /industri/logbooks/{logbook}/acc\|revisi` | `industri.logbooks.*` | Verifikasi logbook harian F3 |
| | `POST /industri/pengajuan/{pengajuan}/evaluasi-f5[/lock]` | `industri.evaluasi_f5.*` | Simpan & kunci permanen nilai F5 |
| **Mahasiswa & Dosen** | `GET /dashboard/mahasiswa`, `GET /dashboard/dosen` | `dashboard.mahasiswa`, `dashboard.dosen` | Dashboard utama masing-masing peran |
| | `POST /mahasiswa/request-surat-pengantar` | `mahasiswa.request-surat` | Pengajuan Tahap 1 (Surat Pengantar) & Tahap 2 (Perusahaan + Bukti) |
| | `POST /f1/select-dosen`, `DELETE /f1/{application}/cancel` | `f1.select-dosen`, `f1.cancel` | Pengajuan & pembatalan rekomendasi dosen F1 |
| | `GET /form/f2/*`, `GET /form/f4/*`, `GET /form/f6/dosen` | `form.f2.*`, `form.f4.*`, `form.f6.*` | Halaman dedikasi Form F2, F4, dan F6 |
| | `GET/POST/PUT/DELETE /logbook*`, `POST /logbooks/{logbook}/status` | `logbook.*`, `logbooks.*` | CRUD logbook F3 mahasiswa & review dosen |
| | `POST /pengajuan/{pengajuan}/bimbingan-f4`, `PUT/DELETE /bimbingan-f4/{bimbingan}` | `bimbingan_f4.store\|update\|destroy` | Ajukan, ubah/revisi jadwal, catat langsung, & hapus bimbingan F4 |
| | `POST /bimbingan-f4/{bimbingan}/approve\|mulai\|selesai\|revisi-jadwal` | `bimbingan_f4.approve\|mulai\|selesai\|revisi_jadwal` | Transisi 4-status F4 & permintaan revisi jadwal dosen |
| | `POST /dosen/pengajuan/{pengajuan}/evaluasi-f6[/lock]` | `dosen.evaluasi_f6.*` | Simpan & kunci permanen nilai F6 |
| | `POST /dosen/pengajuan/{pengajuan}/kalkulasi-fuzzy` | `dosen.kalkulasi-fuzzy` | Eksekusi engine Python Fuzzy Sugeno Orde-1 |
| **Dokumen Cetak** | `GET /dokumen/surat-pengantar\|surat-keterangan\|f1..f7/{id}` | `dokumen.*` | Cetak HTML-to-PDF seluruh berkas resmi PKL |

---

## 9. Keamanan, Validasi & Penanganan Edge Cases

1. **Otorisasi Ketat Lintas Jurusan & Lintas Pemilik:**
   - Admin diblokir (`403`) saat mencoba menyentuh mahasiswa/dosen/pengajuan jurusan lain.
   - Mahasiswa hanya bisa mengubah/menghapus logbook dan pengajuan bimbingan miliknya sendiri (dan bimbingan hanya boleh diubah/dibatalkan selama berstatus `pengajuan` atau `revisi`).
   - Dosen hanya bisa menyetujui, memulai, menyelesaikan, atau merevisi jadwal bimbingan mahasiswa bimbingannya sendiri.
2. **Validasi Transisi Status F4:** Sistem menolak lompatan status ilegal (misal menekan *Mulai* saat masih `pengajuan` atau *Selesai* sebelum `berjalan`).
3. **Penguncian Permanen Evaluasi (Immutability):** Setelah `is_locked = true` pada Form F5 atau F6, permintaan `POST` penyimpanan ulang otomatis ditolak dengan pesan error.
4. **Proteksi Anti-Spam Pengajuan Perusahaan:** Mencegah mahasiswa membuat duplikasi record perusahaan/pengajuan saat antrean verifikasi Admin masih berlangsung.
5. **Proteksi XSS pada Pesan Jadwal/Link Zoom:** Seluruh teks `deskripsi_jadwal` di-escape menggunakan `e()` sebelum pola URL `http(s)://` dikonversi menjadi tag `<a>` yang aman (`rel="noopener noreferrer"`).

---

## 10. Pengujian Otomatis & Akun Demo Default

### 10.1 Ringkasan Pengujian Otomatis (PHPUnit 12)
Seluruh alur kritis aplikasi telah terverifikasi menggunakan pengujian otomatis (`php artisan test --compact` — **35 tests, 311 assertions, 100% lulus**):

| File Test | Fokus Pengujian |
| :--- | :--- |
| `tests/Feature/PrdCompleteFlowTest.php` | End-to-end seluruh siklus PKL: isolasi 4 jurusan Admin, Progressive Disclosure 4 tahap mahasiswa, upload bukti diterima, anti-spam, auto-generate akun DUDI, 4-fase F1, F2, F3 backdate, F5/F6 berbasis KUK + lock permanen, kalkulasi Fuzzy Sugeno Python (syarat 8 sesi), dan render seluruh dokumen F1–F7. |
| `tests/Feature/KpsDashboardTest.php` | Dashboard KPS, batas kuota 7 mahasiswa/dosen, approval/revisi F1, plotting langsung, reassign/unassign dosen, dan tampilan mahasiswa bimbingan di dashboard dosen. |
| `tests/Feature/LogbookTest.php` | Pembuatan, pembaruan, penghapusan, serta alur revisi & persetujuan logbook F3. |
| `tests/Feature/BimbinganF4ScheduleTest.php` | Pengajuan bimbingan F4 dengan tanggal & 4 slot jam, validasi slot tidak valid, permintaan revisi jadwal oleh dosen dengan catatan ketersediaan, pengubahan jadwal oleh mahasiswa, ACC + kirim link Zoom (`pending`), tombol Mulai (`berjalan`), tombol Selesai (`selesai`), cetak PDF F4, dan otorisasi `403`. |

### 10.2 Daftar Akun Default (`DatabaseSeeder` — Password Default: `password123`)
| Peran | Nama | Email | Identifier | Jurusan / Instansi |
| :--- | :--- | :--- | :--- | :--- |
| **Admin** | Admin Jurusan TI | `admin.ti@pnj.ac.id` | `198001012005011001` | TI |
| **Admin** | Admin Jurusan TMJ | `admin.tmj@pnj.ac.id` | `198001012005011002` | TMJ |
| **Admin** | Admin Jurusan TMD | `admin.tmd@pnj.ac.id` | `198001012005011003` | TMD |
| **Admin** | Admin Jurusan RKS | `admin.rks@pnj.ac.id` | `198001012005011004` | RKS |
| **KPS** | Dr. Eng. Nur Aisyah, S.Kom., M.T. (KPS) | `kps.ti@pnj.ac.id` | `197508102000031001` | TI (Koordinator Prodi) |
| **Dosen** | Dr. Bambang Sutrisno, M.T. *(+ 5 dosen lain di TI/TMJ/TMD/RKS)* | `bambang.sutrisno@pnj.ac.id` | `198503152010121002` | TI |
| **Industri** | Bagas Wicaksono, S.T. | `pembimbing.telkomsel@mitra.pnj.ac.id` | `DUDI-0001` | PT Telekomunikasi Seluler (Telkomsel) |
| **Industri** | Rian Pratama, S.Kom. | `pembimbing.tokopedia@mitra.pnj.ac.id` | `DUDI-0002` | PT Tokopedia (GoTo Group) |
| **Mahasiswa** | Ahmad Fauzi *(+ Budi TMJ, Siti TMD, Dimas RKS)* | `2107411002@stu.pnj.ac.id` | `2107411002` | TI |

