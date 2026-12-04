# Product Requirements Document (PRD)
# Sistem Informasi Manajemen PKL/Magang JTIK PNJ 2026

---

## 1. Metadata Dokumen
- **Nama Produk:** Sistem Informasi Manajemen Praktik Kerja Lapangan (SIM-PKL) JTIK PNJ
- **Departemen / Instansi:** Jurusan Teknik Informatika dan Komputer (JTIK), Politeknik Negeri Jakarta (PNJ)
- **Cakupan Program Studi / Jurusan:** Teknik Informatika (`TI`), Teknik Multimedia dan Jaringan (`TMJ`), Teknik Multimedia Digital (`TMD`), dan Rekayasa Keamanan Siber (`RKS`)
- **Tahun Panduan Acuan:** 2026
- **Status Dokumen:** Implemented & Synchronized with Current Application
- **Bahasa Output:** Bahasa Indonesia

---

## 2. Ringkasan Eksekutif & Visi Produk

### 2.1 Latar Belakang
Praktik Kerja Lapangan (PKL) merupakan mata kuliah wajib di Jurusan Teknik Informatika dan Komputer (JTIK) PNJ yang bertujuan memberikan pengalaman kerja industri bagi mahasiswa. Proses administrasi PKL—mulai dari pengajuan surat pengantar, verifikasi perusahaan mitra beserta bukti diterima, plotting dan penetapan dosen pembimbing berbasis kuota serta jurusan, pencatatan tugas dan logbook harian, penjadwalan hingga pelaksanaan bimbingan dosen, sampai evaluasi akhir—memerlukan digitalisasi menyeluruh. SIM-PKL hadir sebagai sistem berbasis web terintegrasi untuk menggantikan seluruh proses berbasis kertas.

### 2.2 Visi Produk
Menyediakan platform manajemen PKL yang efisien, transparan, terisolasi antar jurusan, dan terstruktur bagi seluruh pemangku kepentingan (**Admin Jurusan**, **Mahasiswa**, **Koordinator Program Studi / KPS**, **Dosen Pembimbing PNJ**, dan **Pembimbing Industri / DUDI**) melalui digitalisasi formulir **F1–F7**, otorisasi berbasis peran (RBAC) dan jurusan, penjadwalan bimbingan 4-tahap, penguncian nilai evaluasi, serta modul perhitungan nilai akhir berbasis kecerdasan buatan (**Fuzzy Logic Takagi-Sugeno-Kang Orde-1**).

### 2.3 Indikator Keberhasilan (KPIs)
- Reduksi waktu pemrosesan Surat Pengantar, verifikasi tempat PKL, dan penetapan Dosen Pembimbing dari hitungan hari menjadi hitungan jam.
- 100% digitalisasi formulir F1–F7 dan Surat Pengantar ber-KOP resmi dengan verifikasi checklist oval dan stempel digital tanpa tanda tangan basah.
- Isolasi data 100% antar 4 jurusan (`TI`, `TMJ`, `TMD`, `RKS`) pada portal Admin Jurusan dan pembatasan kuota bimbingan maksimal 7 mahasiswa per dosen.
- Transparansi dan auditabilitas penuh pada pencatatan logbook harian industri (F3 dengan penanda *backdate*) dan siklus penjadwalan bimbingan dosen (F4 dengan minimal 8 sesi selesai).

---

## 3. User Personas, Role-Based Access Control (RBAC) & Isolasi Jurusan

Sistem menerapkan arsitektur *Role-Based Access Control* (RBAC) dengan prinsip **Single-Role per Akun** (autentikasi menggunakan **NIM / NIP / ID DUDI / Email** serta validasi tab peran pada halaman login). Selain RBAC, sistem menerapkan **Isolasi Data Berbasis Jurusan** untuk 4 jurusan di JTIK PNJ: `TI`, `TMJ`, `TMD`, dan `RKS`.

| Peran (Role) | Hak Akses Utama (Key Privileges) |
| :--- | :--- |
| **Admin Jurusan (`admin`)** *(Tersedia per Jurusan: TI, TMJ, TMD, RKS)* | • **Isolasi Jurusan Ketat:** Hanya dapat melihat & memproses mahasiswa, surat pengantar, plotting F1, dan reset password dari jurusannya sendiri (`403 Forbidden` jika lintas jurusan).<br>• **Full Control Mahasiswa:** Tambah manual, import CSV/Excel text, edit data/penempatan/dosen/status PKL, hapus tempat PKL, dan hapus akun mahasiswa.<br>• **Verifikasi Surat Pengantar & Penempatan:** Menerbitkan Surat Pengantar bernomor otomatis, menolak pengajuan dengan alasan, *forward* pengajuan ke industri terdaftar, atau *reset ke Draft* bila ditolak perusahaan.<br>• **Manajemen Mitra Industri (Lintas Jurusan):** Tambah industri langsung, edit/hapus industri, ACC/Reject usulan industri baru (otomatis membuat 1 akun DUDI `DUDI-XXXX` dan mengirim email kredensial).<br>• **Plotting Dosen Pembimbing (Fase 2 F1):** Melakukan plotting dosen dari jurusan yang sama (kuota < 7) untuk usulan mahasiswa maupun plotting langsung, lalu meneruskannya ke KPS (`pending_kps`), serta memproses permintaan revisi dari KPS.<br>• **Manual Reset Password** akun pengguna pada jurusannya dan mitra industri. |
| **Mahasiswa (`mahasiswa`)** | • Mengikuti alur **Progressive Disclosure 4 Tahap** di dashboard:<br>&nbsp;&nbsp;1. Ajukan Surat Pengantar PKL (data diri, perusahaan tujuan, posisi, periode).<br>&nbsp;&nbsp;2. Ajukan Perusahaan / Tempat PKL (pilih mitra terdaftar atau input perusahaan baru) + unggah **Bukti Diterima / Surat Keterangan Industri**.<br>&nbsp;&nbsp;3. Ajukan rekomendasi Dosen Pembimbing (Form F1) khusus dosen satu jurusan yang kuotanya < 7 (dapat dibatalkan selama `pending_admin`).<br>&nbsp;&nbsp;4. Akses aktif Logbook Harian (F3), Penjadwalan Bimbingan (F4), dan pantau Tugas Industri (F2 *Read-Only*).<br>• Mengajukan jadwal bimbingan F4 (tanggal + 4 slot jam), merevisi jadwal saat diminta dosen, melihat link Zoom/pesan jadwal dosen, dan memantau progres 4 status bimbingan.<br>• Melihat hasil nilai akhir Fuzzy Logic (`XX.X/100`) dan mencetak/mengunduh berkas Surat Pengantar serta F1–F7 ber-KOP resmi. |
| **Koordinator Program Studi (`kps`)** | • Memeriksa hasil plotting dosen pembimbing dari Admin (`pending_kps`) dan memberikan **Approve final** (menetapkan `dosen_id`, `status_dosen = acc_kps`, dan `signature_hash` SHA-256).<br>• Meminta **Revisi Plotting** ke Admin Jurusan (`revision_requested`) disertai catatan revisi wajib.<br>• Memantau kuota bimbingan seluruh dosen (maks. 7 mahasiswa/dosen).<br>• Melakukan **Plotting Langsung**, **Reassign** (pemindahan dosen), dan **Unassign** (pembatalan penempatan) mahasiswa tanpa menghapus histori logbook. |
| **Dosen Pembimbing (`dosen`)** | • Memantau daftar mahasiswa bimbingan yang telah ditetapkan KPS beserta indikator logbook perlu review dan pengajuan bimbingan aktif.<br>• Memantau progres tugas F2 (*Read-Only*).<br>• Meninjau Logbook Harian F3 mahasiswa bimbingan (memberi status `approved` / `pending` / `revision` dan catatan `feedback`).<br>• Mengelola Buku Bimbingan F4: **Minta Revisi Jadwal** (dengan text box ketersediaan waktu), **ACC Waktu & Kirim Deskripsi/Link Zoom** (`pending`), **Mulai Bimbingan** (`berjalan`), **Selesai Bimbingan** (`selesai`), atau mencatat sesi langsung.<br>• Mengisi & mengunci permanen **Form Evaluasi Akademik F6 (Bobot 60%)** berbasis KUK.<br>• Menjalankan **Kalkulasi & Transmisi Nilai Akhir Fuzzy Logic** (syarat min. 8 sesi F4 selesai, F5 & F6 lengkap) serta mencetak F4, F6, dan F7. |
| **Pembimbing Industri / DUDI (`industri` / `dudi`)** | • 1 Akun Penanggung Jawab per Perusahaan Mitra (`DUDI-XXXX`, tidak dapat login bila status perusahaan masih `pending`).<br>• Otoritas penuh CRUD & pembaruan status **Tugas F2** (`todo`, `in_progress`, `acc`) beserta target minggu dan catatan industri.<br>• Meninjau, meng-ACC, atau meminta revisi **Logbook Harian F3** (`status_industri` & `catatan_industri`).<br>• Mengisi & mengunci permanen **Form Evaluasi Industri F5 (Bobot 40%)** berbasis KUK secara rahasia (*confidential*). |

---

## 4. Arsitektur Sistem & Spesifikasi Teknologi

- **Backend:** Framework **Laravel 13** (PHP 8.3+ / 8.5, pola MVC, Eloquent ORM, validasi & otorisasi berbasis peran dan jurusan).
- **Frontend:** **Laravel Blade + Tailwind CSS + Material Symbols Outlined**, dengan halaman dedikasi per peran dan per formulir (`F2`, `F3`, `F4`, `F5`, `F6`) serta *Progressive Disclosure* di dashboard mahasiswa.
- **Engine Perhitungan Penilaian:** Script **Python 3** eksternal (`scripts/compute_fuzzy.py`) berbasis metode **Fuzzy Logic Takagi-Sugeno-Kang (TSK) Orde-1 per Kategori KUK**, dieksekusi oleh `App\Services\FuzzyScoringService` via Symfony `Process` (dengan *fallback* kalkulasi Sugeno murni di PHP apabila proses Python gagal).
- **Database:** **MySQL** untuk lingkungan operasional/lokal, dan **SQLite (`:memory:`)** untuk pengujian otomatis menggunakan **PHPUnit 12**.
- **Penyimpanan Berkas:** Laravel `Storage` (`public` disk) untuk berkas Bukti Diterima / Surat Keterangan Industri (`surat-keterangan-industri/`) dan lampiran surat pernyataan F1.
- **Notifikasi Email:** Trigger pengiriman kredensial akun DUDI baru melalui Laravel `Mail` (SMTP / Log driver pada lokal).
- **Document Generation & Cetak PDF:** Template HTML Blade cetak resmi (`resources/views/dokumen/*.blade.php`) dengan CSS `@media print` dan pemicu cetak browser (`window.print()`) ber-KOP Resmi JTIK PNJ, simbol checklist oval ($\checkmark$), dan stempel digital `public/images/stempel-pnj.svg`.

---

## 5. Ruang Lingkup Sistem & Lifecycle PKL

### 5.1 Tahap 1: Onboarding & Pengajuan Surat Pengantar PKL
1. **Manajemen Data Mahasiswa (Admin Jurusan):** Admin Jurusan mendaftarkan mahasiswa secara manual atau melalui fitur *Import CSV/Excel Text* (mendukung pemisah `,` maupun `;`) dengan kata sandi default `password123`. Data otomatis terikat ke jurusan Admin terkait (`TI`, `TMJ`, `TMD`, atau `RKS`).
2. **Pengajuan Surat Pengantar (Mahasiswa):** Mahasiswa mengisi/memperbarui data diri (Nama, NIM, Prodi, No. HP), nama & alamat perusahaan tujuan surat (`nama_perusahaan_surat`, `alamat_perusahaan_surat`), posisi magang, serta rencana tanggal mulai–selesai PKL. Status berubah menjadi `pending`.
3. **Verifikasi & Penerbitan Surat (Admin Jurusan):** Admin memverifikasi permohonan, lalu:
   - **Terbitkan Surat:** Status menjadi `diterbitkan` dengan nomor surat otomatis `B/{ID}/PL3.TIK/PKL/{TAHUN}`. Mahasiswa dapat mencetak/mengunduh Surat Pengantar ber-KOP resmi.
   - **Tolak Surat:** Status menjadi `ditolak` disertai `catatan_penolakan` wajib agar mahasiswa dapat mengajukan ulang.

### 5.2 Tahap 2: Pengajuan Perusahaan / Tempat PKL & Verifikasi Industri
*(Terbuka otomatis di dashboard mahasiswa setelah Surat Pengantar berstatus `diterbitkan`)*
1. **Input Tempat PKL & Bukti Diterima (Mahasiswa):**
   - Mahasiswa dapat memilih **Mitra Industri yang sudah terdaftar (`acc`)** atau menginput **data perusahaan baru** (nama, bidang usaha, alamat, kota, kontak person, email PJ, telepon).
   - Mahasiswa dapat mengunggah **Bukti Diterima / Surat Keterangan Industri** (`PDF/JPG/JPEG/PNG`, maks 5 MB) yang disimpan di `file_surat_keterangan`.
   - Sistem menerapkan **Proteksi Anti-Spam** sehingga mahasiswa tidak dapat mengirim ulang selama penempatan masih `pending` atau sudah disahkan (`acc`), kecuali ditolak atau di-reset ke `draft` oleh Admin.
2. **Verifikasi Industri & Penempatan oleh Admin:**
   - **ACC Industri Baru:** Admin mengesahkan perusahaan (boleh melengkapi/mengoreksi datanya), sistem otomatis membuat **1 Akun Penanggung Jawab Industri (`DUDI-XXXX`)** dengan password awal `password123`, mengirim email kredensial, serta menyetujui pengajuan mahasiswa terkait (`status_penempatan = acc`).
   - **Forward ke Industri Terdaftar:** Admin dapat meneruskan (*forward*) penempatan mahasiswa ke perusahaan mitra yang sudah ada (`status_penempatan = acc`) dan membersihkan entri usulan duplikat.
   - **Tolak Industri / Penempatan:** Admin menolak dengan catatan wajib (`status_penempatan = reject` / `status_verifikasi = reject`) agar form pengajuan mahasiswa terbuka kembali.
   - **Pendaftaran Industri Langsung:** Admin juga dapat mendaftarkan perusahaan mitra secara langsung dari dashboard Admin (otomatis terverifikasi dan dibuatkan akun DUDI).

### 5.3 Tahap 3: Alur 4-Fase Plotting & Penetapan Dosen Pembimbing (Form F1)
*(Terbuka setelah Tahap 2 disahkan Admin)*
1. **Fase 1 — Usulan Rekomendasi Mahasiswa:** Mahasiswa memilih rekomendasi dosen pembimbing dari daftar dosen **jurusan yang sama** yang masih memiliki kuota **< 7 mahasiswa**, mengisi nama perusahaan dan judul magang (`status = pending_admin`, `recommended_dosen_id` tercatat). Mahasiswa dapat membatalkan usulan selama belum di-plot Admin.
2. **Fase 2 — Plotting oleh Admin Jurusan:** Admin Jurusan meninjau usulan mahasiswa (atau melakukan plotting langsung mahasiswa–dosen dari jurusan sama dengan validasi kuota < 7), menetapkan dosen plot (`plotted_by`, `plotted_at`), dan meneruskannya ke KPS (`status = pending_kps`).
3. **Fase 3 — Approval Final oleh KPS:** KPS memeriksa hasil plotting Admin dan memberikan **Approve** (`status = approved`, `approved_at`, `signature_hash` SHA-256). Sistem menyinkronkan `users.dosen_id` dan `pengajuan_magangs.status_dosen = acc_kps`. KPS juga berwenang melakukan plotting langsung, *reassign* dosen, dan *unassign* mahasiswa.
4. **Fase 4 — Sistem Revisi KPS ke Admin:** Jika KPS tidak menyetujui hasil plotting Admin, KPS mengembalikan pengajuan ke Admin (`status = revision_requested`) beserta `revision_notes` wajib, lalu Admin melakukan plotting ulang.
5. **Cetak Form F1:** Dokumen resmi Form F1 dapat dicetak dengan checklist oval dan stempel digital PNJ.

### 5.4 Tahap 4: Pelaksanaan Magang (Form F2, F3, F4)
1. **Form F2 (User Requirement & To-Do List Industri):**
   - Pembimbing Industri (DUDI) memiliki hak penuh menambah, memperbarui status (`todo`, `in_progress`, `acc`), memberi catatan industri, target minggu, dan menghapus daftar tugas mahasiswa.
   - Mahasiswa (`/form/f2/mahasiswa`) dan Dosen Pembimbing (`/form/f2/dosen`) memiliki akses *Read-Only* terstruktur berdasarkan status pengerjaan dan dapat mencetak rekap PDF F2.
2. **Form F3 (Logbook Harian Industri):**
   - Mahasiswa mengisi jurnal kegiatan harian (`subject`, `tanggal`, `content`), serta dapat mengedit atau menghapus entri miliknya.
   - **Fitur Backdate:** Jika tanggal kegiatan lebih lampau daripada tanggal hari ini, sistem otomatis menghitung `hari_terlambat` dan menampilkan penanda keterlambatan (`Terlambat N Hari`).
   - **Verifikasi Ganda (Industri & Dosen):** Pembimbing Industri dapat memberi `acc` atau `revisi` (`status_industri`, `catatan_industri`). Dosen Pembimbing juga dapat memantau dan memberikan status review (`approved`, `pending`, `revision`) beserta arahan (`feedback`) melalui `/logbook/dosen`. Jika mahasiswa memperbarui logbook yang berstatus revisi, status kembali menjadi `pending`.
3. **Form F4 (Buku Bimbingan Dosen PNJ — Penjadwalan & 4-Status Lifecycle):**
   - **Pengajuan Jadwal oleh Mahasiswa:** Mahasiswa mengajukan sesi bimbingan baru dengan memilih **Tanggal Bimbingan**, **1 dari 4 Slot Jam tetap** (`09:00 - 10:00`, `10:00 - 11:00`, `13:00 - 14:00`, `15:00 - 16:00` WIB), materi bimbingan, dan progres laporan (opsional).
   - **Permintaan Revisi Tanggal & Jam oleh Dosen (`revisi`):** Bila dosen berhalangan pada jadwal yang diajukan, dosen menekan **Minta Revisi Jadwal** dan wajib mengisi **text box ketersediaan waktu (`catatan_revisi_jadwal`)** untuk menginformasikan tanggal/jam kapan dosen bersedia. Mahasiswa menerima catatan tersebut di halaman Form F4 dan dapat menekan **Revisi Tanggal & Jam** untuk mengajukan ulang (status kembali ke `pengajuan`).
   - **4 Status Utama Siklus Bimbingan:**
     1. **`pengajuan`** — Mahasiswa mengajukan tanggal & jam bimbingan (mahasiswa masih dapat mengubah jadwal atau membatalkan pengajuan pada status `pengajuan` dan `revisi`).
     2. **`pending`** — Dosen menekan **ACC Waktu** dan mengisi **deskripsi / pesan jadwal (`deskripsi_jadwal`)** misalnya **link Zoom / Google Meet** (ditampilkan otomatis sebagai tautan yang bisa diklik mahasiswa) atau lokasi ruangan. Setelah `pending`, jadwal tidak dapat diubah/dibatalkan mahasiswa.
     3. **`berjalan`** — Dosen menekan tombol **Mulai Bimbingan** saat sesi dimulai (`mulai_at` tercatat).
     4. **`selesai`** — Dosen menekan tombol **Selesai Bimbingan** (`selesai_at` tercatat) sekaligus dapat menambahkan progres laporan dan catatan/arahan dosen (`catatan_dosen`).
   - Dosen tetap dapat mencatat sesi bimbingan secara langsung (*Catat Sesi Bimbingan*) yang langsung tercatat berstatus `selesai`.
   - **Syarat Minimum 8 Sesi:** Hanya sesi berstatus **`selesai`** (termasuk alias historis `acc`) yang dihitung menuju syarat wajib **minimal 8 kali bimbingan**, tampil pada PDF Form F4 resmi, dan membuka syarat kalkulasi nilai akhir Fuzzy Logic.

### 5.5 Tahap 5: Evaluasi Akhir, Penguncian Nilai & Penilaian Fuzzy Logic (Form F5, F6, F7)
1. **Form F5 (Evaluasi Pembimbing Industri / DUDI — Bobot 40%):**
   - Pembimbing Industri menilai 10 item KUK pada rentang **5–10** per item (total maks **100**):
     - **Softskill (Maks 50):** Komunikasi (`1.1`), Berpikir Kritis (`1.2`), Kerjasama (`1.3`), Inisiatif (`1.4`), Literasi Digital (`1.5`).
     - **Hardskill (Maks 50):** Deskripsi Produk (`2.1`), Spesifikasi (`2.2`), Desain (`2.3`), Implementasi (`2.4`), Pengujian (`2.5`).
   - Dilengkapi kolom `saran_industri`. Nilai F5 bersifat rahasia (*confidential*) dari mahasiswa.
   - **Kunci Nilai Permanen:** Selama belum dikunci, Pembimbing Industri dapat memperbarui nilai; setelah menekan tombol **Kunci Nilai** (`is_locked = true`, `locked_at`), nilai F5 terkunci permanen.
2. **Form F6 (Evaluasi Akademik Dosen PNJ — Bobot 60%):**
   - Dosen Pembimbing menilai 9 item KUK (total maks **100**):
     - **Pelaporan (Maks 30, rentang 5–10):** Kesesuaian Judul (`1.1`), Tata Bahasa (`1.2`), Format Laporan (`1.3`).
     - **Presentasi (Maks 40, rentang 5–10):** Pengetahuan (`2.1`), Tanya Jawab (`2.2`), Etika (`2.3`), Justifikasi (`2.4`).
     - **Bimbingan (Maks 30, rentang 5–15):** Rutinitas Bimbingan (`3.1`), Progres (`3.2`).
   - Dilengkapi kolom `catatan_dosen` dan mekanisme **Kunci Nilai Permanen** (`is_locked`, `locked_at`) yang sama dengan F5.
3. **Kalkulasi Nilai Akhir Berbasis Python Fuzzy Sugeno Orde-1:**
   - Dapat dieksekusi oleh Dosen Pembimbing apabila **minimal 8 sesi bimbingan F4 telah berstatus `selesai`**, serta **Form F5 dan Form F6 telah terisi**.
   - Laravel menjalankan `scripts/compute_fuzzy.py`, memperoleh skor akhir skala **0–100** (format display: `XX.X/100`), dan menyimpannya ke `pengajuan_magangs` untuk ditampilkan di portal mahasiswa.
4. **Form F7 (Surat Pernyataan Selesai PKL):** Dicetak melalui `/dokumen/f7/{pengajuan}` ber-KOP resmi dengan verifikasi checklist oval dan stempel digital PNJ.

---

## 6. Spesifikasi Formulir Digital (Surat Pengantar & F1 – F7)

| Kode Form | Nama Formulir | Pengisi (Actor) | Otoritas Validasi | Output Berkas |
| :---: | :--- | :--- | :--- | :--- |
| **SP** | Surat Pengantar PKL | Mahasiswa | Admin Jurusan | HTML Print-to-PDF Ber-KOP Resmi + Nomor Surat |
| **F1** | Surat Kesediaan / Penetapan Dosen Pembimbing | Mahasiswa (Usulan) & Admin (Plot) | KPS | HTML Print-to-PDF Ber-KOP Resmi + Checklist & Stempel Digital |
| **F2** | Spesifikasi Tugas & User Requirement | Pembimbing Industri | Pembimbing Industri | Dashboard Dedikasi (`todo`/`in_progress`/`acc`) & Cetak PDF |
| **F3** | Logbook Harian Industri | Mahasiswa | Pembimbing Industri & Review Dosen | Cetak PDF Rekap Logbook (dengan Penanda Backdate) |
| **F4** | Buku Catatan Bimbingan Dosen PNJ | Mahasiswa (Jadwal) & Dosen (ACC/Mulai/Selesai) | Dosen Pembimbing | Cetak PDF Catatan Bimbingan Selesai (Min. 8 Sesi + Jam) |
| **F5** | Evaluasi Nilai Pembimbing Industri (Bobot 40%) | Pembimbing Industri | Pembimbing Industri (Lock Permanen) | Data KUK Rahasia (Maks 100) & Cetak PDF |
| **F6** | Evaluasi Akademik Dosen PNJ (Bobot 60%) | Dosen Pembimbing | Dosen Pembimbing (Lock Permanen) | Form Evaluasi KUK (Maks 100) & Cetak PDF |
| **F7** | Surat Pernyataan Selesai PKL | Sistem / Dosen Pembimbing | Dosen Pembimbing | HTML Print-to-PDF Surat Pernyataan Resmi |

---

## 7. Kebutuhan Fungsional & Acceptance Criteria

### 7.1 Manajemen & Import Mahasiswa Terisolasi Jurusan (Admin)
- **Given** Admin Jurusan (misal Admin `TI`) berada di halaman Manajemen Mahasiswa,
- **When** Admin menambah mahasiswa manual atau mengunggah file CSV/Excel text,
- **Then** sistem memvalidasi kesesuaian jurusan, menyimpan data mahasiswa pada tabel `users` dengan `role = mahasiswa` dan `jurusan` yang sesuai, serta menolak akses lintas jurusan (`403 Forbidden`).

### 7.2 Pengajuan Surat Pengantar & Penempatan Perusahaan Bertahap (Mahasiswa & Admin)
- **Given** Mahasiswa belum memiliki Surat Pengantar diterbitkan,
- **When** Mahasiswa mengajukan Surat Pengantar (Tahap 1) dan Admin menerbitkannya,
- **Then** Tahap 2 (Pengajuan Perusahaan + upload Bukti Diterima) terbuka; mahasiswa dapat memilih industri terdaftar atau mengusulkan perusahaan baru, dengan proteksi anti-spam saat status masih `pending`.

### 7.3 Otomasi Pendaftaran Akun Industri (Admin)
- **Given** Mahasiswa mengusulkan perusahaan baru yang belum memiliki akun DUDI (atau Admin menambah industri langsung),
- **When** Admin menekan tombol *Accept/ACC Industri*,
- **Then** sistem mengubah `status_verifikasi = acc`, otomatis membuat 1 akun penanggung jawab industri (`role = industri`, `identifier = DUDI-XXXX`, password `password123`), mengirim email notifikasi kredensial, dan mengaktifkan penempatan mahasiswa terkait.

### 7.4 Alur 4-Fase Plotting & Penetapan Dosen Pembimbing (Mahasiswa, Admin, KPS)
- **Given** Mahasiswa memilih rekomendasi dosen dari jurusan yang sama dengan kuota < 7 (`pending_admin`),
- **When** Admin Jurusan melakukan plotting (`pending_kps`) dan KPS menekan *Approve*,
- **Then** status Form F1 menjadi `approved` dengan `signature_hash` SHA-256, `users.dosen_id` ditetapkan, dan `pengajuan_magangs.status_dosen` menjadi `acc_kps`. Apabila KPS meminta revisi, status kembali ke `revision_requested` disertai `revision_notes` untuk di-plot ulang oleh Admin.

### 7.5 Logbook Harian & Keterlambatan Backdate (Mahasiswa, Industri & Dosen)
- **Given** Mahasiswa menginput kegiatan harian F3 untuk tanggal yang sudah berlalu $N$ hari,
- **When** Mahasiswa menyimpan logbook tersebut,
- **Then** sistem menghitung `hari_terlambat = N`, menyimpan logbook berstatus `pending`, dan menampilkan penanda `"Terlambat N Hari"` pada portal Pembimbing Industri serta Dosen Pembimbing.

### 7.6 Penjadwalan Bimbingan F4, Revisi Jadwal & 4-Status Lifecycle (Mahasiswa & Dosen)
- **Given** Mahasiswa telah memiliki dosen pembimbing dan membuka Form F4,
- **When** Mahasiswa mengajukan bimbingan dengan tanggal dan 1 dari 4 slot jam (`09:00 - 10:00`, `10:00 - 11:00`, `13:00 - 14:00`, `15:00 - 16:00`),
- **Then** pengajuan tersimpan berstatus `pengajuan`:
  - Jika dosen tidak bisa, dosen menekan **Minta Revisi Jadwal** dengan mengisi text box `catatan_revisi_jadwal` (status → `revisi`), lalu mahasiswa dapat mengubah tanggal & jam untuk mengajukan ulang (status → `pengajuan`).
  - Jika dosen menyetujui waktu, dosen menekan **ACC Waktu** sambil mengisi `deskripsi_jadwal` (misal link Zoom) sehingga status → `pending`.
  - Saat bimbingan dimulai, dosen menekan **Mulai Bimbingan** (status → `berjalan`).
  - Saat bimbingan berakhir, dosen menekan **Selesai Bimbingan** (status → `selesai`), dan sesi dihitung menuju syarat minimum 8 sesi.

### 7.7 Penguncian Nilai F5/F6 & Evaluasi Fuzzy Sugeno Orde-1
- **Given** Pembimbing Industri telah mengisi Form F5 (Bobot 40%, 10 KUK) dan Dosen Pembimbing telah mengisi Form F6 (Bobot 60%, 9 KUK), masing-masing dapat dikunci permanen (`is_locked = true`), serta minimal 8 sesi bimbingan F4 berstatus `selesai`,
- **When** Dosen Pembimbing menekan tombol *Kalkulasi & Transmit Nilai*,
- **Then** Laravel menjalankan `scripts/compute_fuzzy.py`, menerima output skor numerik skala 100 (contoh: `86.6/100`), dan menyimpannya ke `nilai_akhir_fuzzy`, `fuzzy_score_num`, serta `fuzzy_percentage`.

---

## 8. Desain Legalisasi Berkas & Tanda Tangan Digital

1. **Eliminasi TTD Basah:** Sistem **tidak** menggunakan tanda tangan basah, scan TTD, maupun Digital Certificate eksternal.
2. **Visual Checklist Oval:** Setiap area pengesahan pada halaman cetak Surat Pengantar dan Form F1–F7 digantikan dengan elemen grafis **Simbol Checklist ($\checkmark$) di dalam lingkaran/oval berwarna** beserta badge status persetujuan digital.
3. **Stempel Digital Automatis:** Template cetak HTML/PDF secara otomatis menyisipkan aset vektor **Stempel Resmi PNJ (`public/images/stempel-pnj.svg`)** pada bagian pengesahan dokumen, didukung hash verifikasi SHA-256 pada penetapan Form F1.

---

## 9. Modul Perhitungan Nilai Berbasis Python (Fuzzy Logic Sugeno Orde-1)

### 9.1 Spesifikasi Komponen & Bobot KUK
- **Form F5 — Pembimbing DUDI (Bobot Akhir 40%, Maksimal Total 100):**
  - **Softskill (Maks 50):** 5 KUK (`1.1`–`1.5`), rentang nilai `5–10`.
  - **Hardskill (Maks 50):** 5 KUK (`2.1`–`2.5`), rentang nilai `5–10`.
- **Form F6 — Pembimbing PNJ (Bobot Akhir 60%, Maksimal Total 100):**
  - **Pelaporan (Maks 30):** 3 KUK (`1.1`–`1.3`), rentang nilai `5–10`.
  - **Presentasi (Maks 40):** 4 KUK (`2.1`–`2.4`), rentang nilai `5–10`.
  - **Bimbingan (Maks 30):** 2 KUK (`3.1`–`3.2`), rentang nilai `5–15`.

### 9.2 Alur Integrasi Laravel & Python
```
[ Laravel Backend (FuzzyScoringService) ]
       │
       ├─► Mengambil rincian KUK Form F5 (10 item) & Form F6 (9 item) dari MySQL
       │
       ├─► Mengeksekusi Process Command:
       │   python3 scripts/compute_fuzzy.py --f5-json='{...}' --f6-json='{...}'
       │   (Fallback otomatis ke perhitungan Sugeno Orde-1 pure-PHP jika Python gagal)
       │
[ Python Script (Fuzzy Sugeno Orde-1 Engine) ]
       │
       ├─► Validasi rentang KUK & akumulasi raw_cat_score per kategori
       ├─► Fuzzifikasi proporsional terhadap max_cat_score:
       │     • kurang      : Trapesium [0%, 0%, 50%, 65%]
       │     • cukup       : Segitiga  [50%, 65%, 80%]
       │     • baik        : Segitiga  [65%, 80%, 92%]
       │     • sangat_baik : Trapesium [80%, 92%, 100%, 100%]
       ├─► Inferensi 4 Aturan Sugeno Orde-1 per kategori (z_i = p_i * raw_cat_score + r_i)
       │   & Defuzzifikasi Weighted Average
       ├─► Agregasi Akhir: Final Score = (0.40 * total_f5) + (0.60 * total_f6)
       │
       └─► Output JSON:
           {"status": "success", "method": "Fuzzy Sugeno Orde-1",
            "bobot_f5": 40, "bobot_f6": 60, "total_f5": ..., "total_f6": ...,
            "score_num": 86.6, "max_score": 100, "percentage": 86.6, "display": "86.6/100"}
       │
[ Dashboard Mahasiswa & Form F6 Dosen ] ◄── Menampilkan format "86.6/100"
```

### 9.3 Spesifikasi Output & Konversi Grade (Nilai Huruf)
- Nilai akhir ditampilkan dalam rasio numerik skala 100 akurat (contoh: **`86.6/100`**) **beserta Grade (Nilai Huruf)** pada dashboard mahasiswa, halaman Form F6 dosen, dan Form F7 PDF, serta tersimpan pada kolom `nilai_akhir_fuzzy`, `fuzzy_score_num`, `fuzzy_percentage`, dan `grade_akhir`.

| Rentang Nilai Akhir | Grade |
| :---: | :---: |
| `81 – 100` | **A** |
| `76 – 80,9` | **A-** |
| `72 – 75,9` | **B+** |
| `68 – 71,9` | **B** |
| `64 – 67,9` | **B-** |
| `60 – 63,9` | **C+** |
| `56 – 59,9` | **C** |
| `41 – 55,9` | **D** |
| `01 – 40,9` | **E** |

---

## 10. Diagram Teknis & Pemodelan Sistem

### 10.1 Use Case Diagram (Mermaid.js)

```mermaid
graph TD
    actorAdmin((Admin Jurusan))
    actorMhs((Mahasiswa))
    actorKPS((KPS))
    actorDosen((Dosen Pembimbing))
    actorIndustri((Pembimbing Industri))

    subgraph SIM_PKL_JTIK
        UC1["CRUD & Import Mahasiswa (Terisolasi Jurusan)"]
        UC2["Ajukan & Terbitkan Surat Pengantar"]
        UC3["Ajukan Perusahaan, Upload Bukti & Verifikasi Industri"]
        UC4["Alur 4-Fase Plotting & Approve Dosen (F1)"]
        UC5["Monitoring Kuota, Reassign & Unassign Dosen"]
        UC6["Kelola Tugas & User Requirement (F2)"]
        UC7["Isi, Review & ACC Logbook Harian Backdate (F3)"]
        UC8["Penjadwalan Bimbingan 4-Status & Revisi Jadwal (F4)"]
        UC9["Evaluasi F5 Industri (40%) & Kunci Nilai"]
        UC10["Evaluasi F6 Dosen (60%) & Kunci Nilai"]
        UC11["Kalkulasi Fuzzy Sugeno Python & Cetak F1-F7"]
        UC12["Manual Reset Password"]
    end

    actorAdmin --> UC1
    actorAdmin --> UC2
    actorAdmin --> UC3
    actorAdmin --> UC4
    actorAdmin --> UC12

    actorMhs --> UC2
    actorMhs --> UC3
    actorMhs --> UC4
    actorMhs --> UC7
    actorMhs --> UC8
    actorMhs --> UC11

    actorKPS --> UC4
    actorKPS --> UC5

    actorDosen --> UC7
    actorDosen --> UC8
    actorDosen --> UC10
    actorDosen --> UC11

    actorIndustri --> UC6
    actorIndustri --> UC7
    actorIndustri --> UC9
```

### 10.2 Entity Relationship Diagram (ERD) Level Fisikal (Aktual Laravel Schema)

```mermaid
erDiagram
    users {
        bigint id PK
        string name
        string email "unique"
        string password
        string role "admin, kps, dosen, mahasiswa, industri"
        string identifier "unique (NIM/NIP/DUDI-ID)"
        string prodi "nullable"
        string jurusan "nullable (TI, TMJ, TMD, RKS)"
        string phone "nullable"
        bigint dosen_id FK "nullable (self-ref ke users)"
        timestamp created_at
        timestamp updated_at
    }

    industris {
        bigint id PK
        bigint user_id FK "nullable (akun DUDI)"
        string nama_perusahaan
        string bidang_usaha "nullable"
        text alamat "nullable"
        string kota "nullable"
        string kontak_person "nullable"
        string email_pj "nullable"
        string telepon "nullable"
        enum status_verifikasi "pending, acc, reject"
        text catatan_admin "nullable"
        timestamp created_at
        timestamp updated_at
    }

    pengajuan_magangs {
        bigint id PK
        bigint mahasiswa_id FK
        bigint industri_id FK "nullable"
        bigint dosen_id FK "nullable"
        string nama_perusahaan_surat "nullable"
        text alamat_perusahaan_surat "nullable"
        string judul_magang "nullable"
        string posisi_magang "nullable"
        date tanggal_mulai "nullable"
        date tanggal_selesai "nullable"
        enum status_surat_pengantar "draft, pending, diterbitkan, ditolak"
        enum status_penempatan "pending, acc, reject (nullable)"
        enum status_dosen "pending, usulan, acc_kps"
        string nomor_surat_pengantar "nullable"
        string file_surat_pengantar "nullable"
        string file_surat_keterangan "nullable"
        string nilai_akhir_fuzzy "nullable (format XX.X/100)"
        float fuzzy_score_num "nullable"
        float fuzzy_percentage "nullable"
        string grade_akhir "nullable (A, A-, B+, B, B-, C+, C, D, E)"
        text catatan_penolakan "nullable"
        timestamp created_at
        timestamp updated_at
    }

    form_f1_pengajuan {
        bigint id PK
        bigint student_id FK
        bigint recommended_dosen_id FK "nullable"
        bigint dosen_id FK
        bigint plotted_by FK "nullable"
        string company_name "nullable"
        string internship_title "nullable"
        string status "pending_admin, pending_kps, revision_requested, approved, cancelled"
        string surat_pernyataan_path "nullable"
        string surat_pernyataan_name "nullable"
        string signature_hash "nullable (SHA-256)"
        timestamp approved_at "nullable"
        timestamp plotted_at "nullable"
        text notes "nullable"
        text revision_notes "nullable"
        timestamp created_at
        timestamp updated_at
    }

    form_f2_tugas {
        bigint id PK
        bigint pengajuan_magang_id FK
        string modul_pekerjaan
        text spesifikasi_kebutuhan
        string target_minggu "nullable"
        enum status "todo, in_progress, acc"
        text catatan_industri "nullable"
        timestamp created_at
        timestamp updated_at
    }

    form_f3_logbook {
        bigint id PK
        bigint user_id FK
        bigint dosen_id FK "nullable"
        bigint pengajuan_magang_id FK "nullable"
        string subject
        date tanggal
        integer hari_terlambat "0 jika tepat waktu"
        text content
        string status "pending, approved, revision"
        string status_industri "pending, acc, revisi"
        text feedback "nullable (arahan dosen)"
        text catatan_industri "nullable"
        timestamp created_at
        timestamp updated_at
    }

    form_f4_bimbingan {
        bigint id PK
        bigint pengajuan_magang_id FK
        bigint mahasiswa_id FK
        bigint dosen_id FK
        integer sesi_ke
        date tanggal_bimbingan
        string jam_bimbingan "nullable (09:00-10:00, 10:00-11:00, 13:00-14:00, 15:00-16:00)"
        text deskripsi_jadwal "nullable (pesan / link Zoom)"
        text materi_bimbingan
        text progres_laporan "nullable"
        text catatan_dosen "nullable"
        text catatan_revisi_jadwal "nullable"
        string status "pengajuan, revisi, pending, berjalan, selesai, acc"
        timestamp mulai_at "nullable"
        timestamp selesai_at "nullable"
        timestamp created_at
        timestamp updated_at
    }

    form_f5_evaluasi {
        bigint id PK
        bigint pengajuan_magang_id FK "unique"
        float skor_komunikasi "KUK 1.1 (5-10)"
        float skor_berpikir_kritis "KUK 1.2 (5-10)"
        float skor_kerjasama "KUK 1.3 (5-10)"
        float skor_inisiatif "KUK 1.4 (5-10)"
        float skor_literasi "KUK 1.5 (5-10)"
        float skor_deskripsi_produk "KUK 2.1 (5-10)"
        float skor_spesifikasi "KUK 2.2 (5-10)"
        float skor_desain "KUK 2.3 (5-10)"
        float skor_implementasi "KUK 2.4 (5-10)"
        float skor_pengujian "KUK 2.5 (5-10)"
        float rata_rata_f5 "Total Skor Maks 100"
        text saran_industri "nullable"
        timestamp submitted_at "nullable"
        boolean is_locked "default false"
        timestamp locked_at "nullable"
        timestamp created_at
        timestamp updated_at
    }

    form_f6_evaluasi {
        bigint id PK
        bigint pengajuan_magang_id FK "unique"
        float skor_kesesuaian_judul "KUK 1.1 (5-10)"
        float skor_tata_bahasa "KUK 1.2 (5-10)"
        float skor_format_laporan "KUK 1.3 (5-10)"
        float skor_pengetahuan "KUK 2.1 (5-10)"
        float skor_tanya_jawab "KUK 2.2 (5-10)"
        float skor_etika "KUK 2.3 (5-10)"
        float skor_justifikasi "KUK 2.4 (5-10)"
        float skor_rutinitas_bimbingan "KUK 3.1 (5-15)"
        float skor_progres "KUK 3.2 (5-15)"
        float rata_rata_f6 "Total Skor Maks 100"
        text catatan_dosen "nullable"
        timestamp submitted_at "nullable"
        boolean is_locked "default false"
        timestamp locked_at "nullable"
        timestamp created_at
        timestamp updated_at
    }

    %% Relasi Tabel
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

### 10.3 Penjelasan Arsitektur Tabel Database
1. **Autentikasi & Profil Terpusat (`users`):** Seluruh aktor (`admin`, `kps`, `dosen`, `mahasiswa`, `industri`) dikelola dalam satu tabel dengan atribut `role`, `identifier` (NIM/NIP/DUDI-ID), `prodi`, `jurusan` (sinkronisasi otomatis ke kode `TI`, `TMJ`, `TMD`, `RKS`), serta relasi *self-referencing* `dosen_id` untuk mahasiswa bimbingan.
2. **Sentral Transaksi (`pengajuan_magangs`):** Entitas utama yang menghubungkan mahasiswa, mitra industri, dan dosen pembimbing; menyimpan status Surat Pengantar (`draft`, `pending`, `diterbitkan`, `ditolak`), status penempatan (`pending`, `acc`, `reject`), berkas Bukti Diterima (`file_surat_keterangan`), serta keluaran nilai akhir Fuzzy (`nilai_akhir_fuzzy`, `fuzzy_score_num`, `fuzzy_percentage`).
3. **Konvensi Penamaan Tabel Formulir (`form_f1_*` s.d. `form_f6_*`):**
   - `form_f1_pengajuan`: Melacak siklus 4-fase rekomendasi mahasiswa, plotting Admin, revisi KPS, dan pengesahan akhir.
   - `form_f2_tugas`: Backlog tugas industri (`todo`, `in_progress`, `acc`).
   - `form_f3_logbook`: Jurnal harian dengan perhitungan otomatis `hari_terlambat` dan dual-review (`status` dosen & `status_industri` DUDI).
   - `form_f4_bimbingan`: Penjadwalan sesi bimbingan dengan `jam_bimbingan`, `deskripsi_jadwal` (link Zoom/pesan), `catatan_revisi_jadwal`, 4-tahap status (`pengajuan` → `pending` → `berjalan` → `selesai`, plus `revisi`), serta timestamp `mulai_at` dan `selesai_at`.
   - `form_f5_evaluasi` & `form_f6_evaluasi`: Menampung skor granular per item KUK untuk inferensi Fuzzy Sugeno Orde-1, dilengkapi kolom penguncian permanen `is_locked` dan `locked_at`.

---

## 11. Kebutuhan Non-Fungsional, Keamanan & Edge Cases

### 11.1 Keamanan, Otorisasi & Kerahasiaan Nilai
- **Isolasi Data Antar Jurusan:** Admin Jurusan dibatasi ketat hanya untuk jurusannya sendiri (`TI`, `TMJ`, `TMD`, `RKS`) melalui *query scope* dan validasi otorisasi server-side (`403 Forbidden`).
- **Fitur Lupa Password Mandiri Ditiadakan:** Tidak tersedia mekanisme `Forgot Password` mandiri; reset kata sandi dilakukan secara terkontrol oleh Admin Jurusan.
- **Validasi Akun DUDI Pending:** Akun mitra industri yang belum di-Accept Admin dicegah login dengan pesan informasi yang jelas.
- **Kerahasiaan & Penguncian Nilai:** Rincian nilai F5 bersifat tertutup (*confidential*) dari mahasiswa. Nilai F5 maupun F6 yang telah dikunci (`is_locked = true`) tidak dapat dimodifikasi kembali oleh siapa pun melalui form evaluasi.
- **Proteksi XSS pada Link Jadwal Bimbingan:** Tautan Zoom/meeting pada `deskripsi_jadwal` di-escape terlebih dahulu sebelum dikonversi menjadi tautan klik otomatis.

### 11.2 Batasan Sistem (Out of Scope)
- **Modul Repositori Laporan PKL (Bab VII Panduan):** Ditunda/tidak masuk dalam cakupan iterasi pengembangan saat ini.

### 11.3 Penanganan Pengecualian (Edge Cases)
- **Industri Menolak Mahasiswa:** Admin Jurusan dapat mengembalikan status pengajuan mahasiswa ke *Draft Request* (`resetPengajuanToDraft`) atau menghapus penempatan (`destroyTempatPkl`) agar mahasiswa dapat mengajukan tempat PKL baru.
- **Dosen Pembimbing Beralih (Re-assignment / Unassign):** KPS berwenang mengalihkan mahasiswa ke dosen lain (tetap memvalidasi kuota maks 7) atau membatalkan penempatan tanpa menghapus histori logbook F3 yang sudah tercatat.
- **Dosen Berhalangan pada Jadwal Bimbingan F4:** Dosen dapat mengirim permintaan revisi jadwal beserta catatan ketersediaan waktu (`catatan_revisi_jadwal`), sehingga mahasiswa cukup menyesuaikan tanggal/jam tanpa kehilangan nomor sesi maupun materi bimbingan.
- **Kegagalan Eksekusi Python pada Server:** `FuzzyScoringService` memiliki mekanisme *fallback* perhitungan Fuzzy Sugeno Orde-1 identik di PHP serta mencatat log peringatan agar proses penetapan nilai tetap berjalan andal.

