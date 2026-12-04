# Penjelasan Cara Kerja Fuzzy Logic di Aplikasi SIM-PKL JTIK PNJ

Dokumen ini menjelaskan secara lengkap dan mudah dipahami bagaimana sistem **Fuzzy Logic** bekerja di dalam proyek **SIM-PKL JTIK PNJ**, mulai dari alur antar file (Laravel ↔ Python), prasyarat eksekusi, rumus matematika metode **Takagi-Sugeno-Kang (TSK) Orde-1**, hingga contoh perhitungan angka nyata yang terverifikasi langsung menggunakan script engine proyek.

---

## 1. Apa yang Dilakukan Fuzzy Logic di Proyek Ini?

Di aplikasi SIM-PKL, nilai akhir PKL mahasiswa **tidak dihitung hanya dengan rata-rata aritmetika mentah**, melainkan diproses menggunakan sistem inferensi **Fuzzy Logic metode Takagi-Sugeno-Kang (TSK) Orde-1 per Kategori Kriteria Unjuk Kerja (KUK)**.

- **Sumber Nilai Input:**
  1. **Form F5 (Pembimbing Industri / DUDI)** — **Bobot 40%**, terdiri dari **10 indikator KUK** (2 kategori, total maks **100**).
  2. **Form F6 (Dosen Pembimbing PNJ)** — **Bobot 60%**, terdiri dari **9 indikator KUK** (3 kategori, total maks **100**).
- **Output Akhir:** Satu skor numerik akurat berskala **0 – 100** dengan format tampilan **`XX.X/100`** (contoh: `86.3/100`) yang disimpan ke database dan ditampilkan pada dashboard mahasiswa serta lembar evaluasi.
- **Kenapa Menggunakan Fuzzy Sugeno Orde-1?**
  - Penilaian manusia memiliki area abu-abu (misalnya nilai 42 dari 50 berada di perbatasan antara *Baik* dan *Sangat Baik*).
  - Metode **Sugeno Orde-1** memetakan setiap kategori nilai ke derajat keanggotaan (*Kurang*, *Cukup*, *Baik*, *Sangat Baik*), lalu menerapkan fungsi linear terbobot sehingga transisi nilai **halus (kontinu)** tanpa lonjakan tajam di batas nilai.
  - Kategori yang performanya tinggi (*Baik*–*Sangat Baik*) mendapatkan penyesuaian positif ringan, sedangkan kategori yang performanya rendah (*Kurang*–*Cukup*) mendapatkan penyesuaian korektif (*damping*) ringan secara proporsional.

---

## 2. File yang Terlibat & Alur Eksekusi di Dalam Kode

Berikut adalah 4 komponen utama yang menjalankan Fuzzy Logic dari tombol di antarmuka hingga hasil tampil di dashboard:

| No | File | Peran dalam Proses Fuzzy |
| :-: | :--- | :--- |
| 1 | `resources/views/form/f6-dosen.blade.php` | Menyediakan halaman Form F6 Dosen dan tombol **Kalkulasi & Transmit Nilai** (`POST /dosen/pengajuan/{pengajuan}/kalkulasi-fuzzy`). |
| 2 | `app/Http/Controllers/PenilaianController.php` (`kalkulasiFuzzy`) | Memvalidasi 3 prasyarat (min. 8 sesi F4 selesai, F5 terisi, F6 terisi), memanggil `FuzzyScoringService`, lalu menyimpan hasilnya ke tabel `pengajuan_magangs`. |
| 3 | `app/Services/FuzzyScoringService.php` | Menyiapkan payload JSON KUK dari model `EvaluasiF5` & `EvaluasiF6`, mengeksekusi script Python lewat Symfony `Process`, membaca hasil JSON, serta menyediakan **fallback pure-PHP** bila proses Python gagal. |
| 4 | `scripts/compute_fuzzy.py` | Engine utama **Python 3** yang melakukan validasi KUK, fuzzifikasi, inferensi 4 aturan Sugeno Orde-1 per kategori, defuzzifikasi *Weighted Average*, dan agregasi bobot 40%/60%. |

### Diagram Alur Eksekusi (Laravel ↔ Python)

```mermaid
flowchart TD
    A["Dosen menekan tombol<br/>'Kalkulasi & Transmit Nilai' di Form F6"] --> B["PenilaianController::kalkulasiFuzzy()"]
    B --> C{"Cek 3 Prasyarat:<br/>1. F4 Selesai >= 8 sesi?<br/>2. Evaluasi F5 sudah ada?<br/>3. Evaluasi F6 sudah ada?"}
    C -- "Belum Terpenuhi" --> D["Kembalikan Redirect + Pesan Error"]
    C -- "Semua Terpenuhi" --> E["FuzzyScoringService::calculate(evaluasiF5, evaluasiF6)"]
    E --> F["buildF5Payload() & buildF6Payload()<br/>Susun 19 KUK ke format JSON per kategori"]
    F --> G["Jalankan Process CLI:<br/>python3 scripts/compute_fuzzy.py --f5-json=... --f6-json=..."]
    G --> H{"Proses Python sukses &<br/>output JSON valid?"}
    H -- "Ya (Normal)" --> I["Parse JSON hasil Python<br/>(score_num, display, percentage)"]
    H -- "Tidak (Error/Timeout)" --> J["Catat Log Warning & Jalankan<br/>fallbackSugeno() di PHP (rumus identik)"]
    I --> K["Simpan ke tabel pengajuan_magangs:<br/>nilai_akhir_fuzzy, fuzzy_score_num, fuzzy_percentage"]
    J --> K
    K --> L["Tampil di Portal Mahasiswa & Form F6 Dosen<br/>Format: XX.X/100"]
```

---

## 3. Prasyarat Sebelum Fuzzy Dapat Dijalankan

Di `PenilaianController::kalkulasiFuzzy()`, sistem **wajib** mengecek 3 syarat secara berurutan sebelum menjalankan engine Fuzzy:

1. **Minimal 8 Sesi Bimbingan F4 Selesai:**
   Sistem menghitung record pada `form_f4_bimbingan` yang berstatus selesai (`selesai` atau alias historis `acc`). Jika jumlahnya `< 8`, kalkulasi ditolak.
2. **Evaluasi Industri (Form F5) Sudah Diisi:**
   Record `form_f5_evaluasi` untuk `pengajuan_magang_id` tersebut harus sudah tersedia.
3. **Evaluasi Akademik Dosen (Form F6) Sudah Diisi:**
   Record `form_f6_evaluasi` untuk `pengajuan_magang_id` tersebut harus sudah tersedia.

---

## 4. Struktur Data Input (19 Indikator KUK dalam 5 Kategori)

Sebelum dikirim ke Python, `FuzzyScoringService` memetakan kolom database `EvaluasiF5` dan `EvaluasiF6` menjadi struktur JSON per kategori:

### A. Form F5 — Pembimbing Industri / DUDI (Bobot Akhir **40%**, Maks **100**)
| Kategori | Kode KUK | Kolom Database (`form_f5_evaluasi`) | Rentang Poin | Skor Min Kategori | Skor Maks Kategori ($M$) |
| :--- | :---: | :--- | :---: | :---: | :---: |
| **Softskill** | `1.1` | `skor_komunikasi` | 5 – 10 | 25 | **50** |
| | `1.2` | `skor_berpikir_kritis` | 5 – 10 | | |
| | `1.3` | `skor_kerjasama` | 5 – 10 | | |
| | `1.4` | `skor_inisiatif` | 5 – 10 | | |
| | `1.5` | `skor_literasi` | 5 – 10 | | |
| **Hardskill** | `2.1` | `skor_deskripsi_produk` | 5 – 10 | 25 | **50** |
| | `2.2` | `skor_spesifikasi` | 5 – 10 | | |
| | `2.3` | `skor_desain` | 5 – 10 | | |
| | `2.4` | `skor_implementasi` | 5 – 10 | | |
| | `2.5` | `skor_pengujian` | 5 – 10 | | |

### B. Form F6 — Dosen Pembimbing PNJ (Bobot Akhir **60%**, Maks **100**)
| Kategori | Kode KUK | Kolom Database (`form_f6_evaluasi`) | Rentang Poin | Skor Min Kategori | Skor Maks Kategori ($M$) |
| :--- | :---: | :--- | :---: | :---: | :---: |
| **Pelaporan** | `1.1` | `skor_kesesuaian_judul` | 5 – 10 | 15 | **30** |
| | `1.2` | `skor_tata_bahasa` | 5 – 10 | | |
| | `1.3` | `skor_format_laporan` | 5 – 10 | | |
| **Presentasi** | `2.1` | `skor_pengetahuan` | 5 – 10 | 20 | **40** |
| | `2.2` | `skor_tanya_jawab` | 5 – 10 | | |
| | `2.3` | `skor_etika` | 5 – 10 | | |
| | `2.4` | `skor_justifikasi` | 5 – 10 | | |
| **Bimbingan** | `3.1` | `skor_rutinitas_bimbingan` | 5 – 15 | 10 | **30** |
| | `3.2` | `skor_progres` | 5 – 15 | | |

> **Catatan Normalisasi Otomatis (`normalizeKukScore`):** Jika ada data lama yang tersimpan dalam skala 0–100 (di atas `maxPoint`), `FuzzyScoringService` otomatis mengonversinya secara proporsional ke rentang `[minPoint, maxPoint]` agar tidak error di Python.

---

## 5. Cara Kerja Algoritma Fuzzy Sugeno Orde-1 (Langkah demi Langkah)

Di dalam `scripts/compute_fuzzy.py`, **setiap kategori** (Softskill, Hardskill, Pelaporan, Presentasi, Bimbingan) diproses secara independen melalui **4 tahap utama**, lalu hasilnya dijumlahkan per form dan digabung dengan bobot 40%/60%.

### Langkah 1: Hitung Skor Mentah Kategori ($x$) dan Batas Maksimal ($M$)
Untuk setiap kategori:
- $x = \text{raw\_cat\_score} = \sum \text{nilai KUK dalam kategori}$
- $M = \text{max\_cat\_score} = (\text{jumlah item KUK}) \times (\text{poin maksimal per item})$
  - Softskill & Hardskill: $M = 5 \times 10 = 50$
  - Pelaporan: $M = 3 \times 10 = 30$
  - Presentasi: $M = 4 \times 10 = 40$
  - Bimbingan: $M = 2 \times 15 = 30$

---

### Langkah 2: Fuzzifikasi (Mengubah Angka $x$ Menjadi Derajat Keanggotaan $\mu$)
Batas domain himpunan fuzzy dibuat **proporsional terhadap $M$** menggunakan 6 titik acuan: **0%, 50%, 65%, 80%, 92%, dan 100%** dari $M$.

| Himpunan Fuzzy | Bentuk Kurva | Titik Batas Proporsional | Domain untuk $M = 50$ | Domain untuk $M = 40$ | Domain untuk $M = 30$ |
| :--- | :--- | :--- | :---: | :---: | :---: |
| **`kurang`** | Trapesium Bahu Kiri | $[0,\ 0,\ 0.50M,\ 0.65M]$ | $[0,\ 0,\ 25.0,\ 32.5]$ | $[0,\ 0,\ 20.0,\ 26.0]$ | $[0,\ 0,\ 15.0,\ 19.5]$ |
| **`cukup`** | Segitiga | $[0.50M,\ 0.65M,\ 0.80M]$ | $[25.0,\ 32.5,\ 40.0]$ | $[20.0,\ 26.0,\ 32.0]$ | $[15.0,\ 19.5,\ 24.0]$ |
| **`baik`** | Segitiga | $[0.65M,\ 0.80M,\ 0.92M]$ | $[32.5,\ 40.0,\ 46.0]$ | $[26.0,\ 32.0,\ 36.8]$ | $[19.5,\ 24.0,\ 27.6]$ |
| **`sangat_baik`** | Trapesium Bahu Kanan | $[0.80M,\ 0.92M,\ M,\ M]$ | $[40.0,\ 46.0,\ 50.0,\ 50.0]$ | $[32.0,\ 36.8,\ 40.0,\ 40.0]$ | $[24.0,\ 27.6,\ 30.0,\ 30.0]$ |

#### Rumus Fungsi Keanggotaan di Kode (`trapezoid` & `triangle`)
Fungsi trapesium $\mu(x; a, b, c, d)$ (dan segitiga adalah kasus khusus dengan $b = c$):

$$\mu(x; a, b, c, d) = \begin{cases} 0, & x \le a \text{ atau } x \ge d \\ \dfrac{x - a}{b - a}, & a < x < b \\ 1, & b \le x \le c \\ \dfrac{d - x}{d - c}, & c < x < d \end{cases}$$

---

### Langkah 3: Inferensi Basis Aturan Sugeno Orde-1 (4 Aturan per Kategori)
Berbeda dengan metode Mamdani (yang output aturannya berupa himpunan fuzzy), pada **Sugeno Orde-1** output setiap aturan adalah **persamaan linear** berbentuk:

$$z_i = \text{clamp}\big(p_i \cdot x + r_i,\ 0,\ M\big)$$

Di mana nilai $p_i$ (kemiringan) dan $r_i$ (konstanta proporsional terhadap $M$) yang didefinisikan pada `scripts/compute_fuzzy.py` adalah:

| Aturan | Jika Kategori ($\alpha_i$) | Koefisien $p_i$ | Konstanta $r_i$ | Persamaan Output $z_i$ | Efek Penyesuaian |
| :---: | :--- | :---: | :---: | :--- | :--- |
| **R1** | `kurang` | `0.92` | $-0.02 \times M$ | $z_1 = 0.92x - 0.02M$ | Koreksi turun (penalti kategori kurang) |
| **R2** | `cukup` | `0.97` | $-0.01 \times M$ | $z_2 = 0.97x - 0.01M$ | Koreksi turun ringan |
| **R3** | `baik` | `1.00` | $+0.01 \times M$ | $z_3 = 1.00x + 0.01M$ | Apresiasi naik ringan (+1% dari $M$) |
| **R4** | `sangat_baik` | `1.00` | $+0.02 \times M$ | $z_4 = 1.00x + 0.02M$ | Apresiasi naik (+2% dari $M$, maks $M$) |

Hanya aturan dengan nilai derajat keanggotaan aktif ($\alpha_i > 0.0001$) yang diikutsertakan dalam perhitungan.

---

### Langkah 4: Defuzzifikasi (*Weighted Average*) per Kategori
Nilai tegas (*crisp*) untuk setiap kategori dihitung menggunakan rata-rata terbobot (*Weighted Average*):

$$Z_{\text{cat}} = \text{clamp}\left(\text{round}\left(\frac{\sum_{i} \alpha_i \cdot z_i}{\sum_{i} \alpha_i},\ 2\right),\ 0,\ M\right)$$

---

### Langkah 5: Penjumlahan Total Form & Agregasi Nilai Akhir (40% F5 + 60% F6)
Setelah kelima kategori menghasilkan skor fuzzy masing-masing:

1. **Total Skor Fuzzy Form F5 (Maks 100):**
   $$\text{total\_f5} = \text{clamp}\big(Z_{\text{softskill}} + Z_{\text{hardskill}},\ 0,\ 100\big)$$
2. **Total Skor Fuzzy Form F6 (Maks 100):**
   $$\text{total\_f6} = \text{clamp}\big(Z_{\text{pelaporan}} + Z_{\text{presentasi}} + Z_{\text{bimbingan}},\ 0,\ 100\big)$$
3. **Nilai Akhir PKL (Skala 0 – 100, dibulatkan 1 desimal) & Konversi Grade:**
   $$\text{final\_score} = \text{round}\big((0.40 \times \text{total\_f5}) + (0.60 \times \text{total\_f6}),\ 1\big)$$
   $$\text{display} = \text{"}\text{final\_score}\text{/100"}$$

   Selanjutnya, skor akhir dikonversi menjadi **Grade (Nilai Huruf)** oleh fungsi `resolve_grade()` di `scripts/compute_fuzzy.py` (serta `FuzzyScoringService::resolveGrade()` di PHP) dan disimpan ke kolom `grade_akhir`:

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

## 6. Contoh Perhitungan Nyata (Terverifikasi dengan `scripts/compute_fuzzy.py`)

### Contoh Kasus 1: Mahasiswa dengan Performa Baik – Sangat Baik

**Data Input KUK:**
- **Form F5 (Industri — 40%):**
  - Softskill (`1.1`–`1.5`): `8.0, 8.5, 9.0, 8.0, 8.5` → $x = 42.0$ ($M = 50$)
  - Hardskill (`2.1`–`2.5`): `8.0, 8.0, 8.5, 9.0, 8.5` → $x = 42.0$ ($M = 50$)
  - *(Skor mentah F5 = `84.0/100`)*
- **Form F6 (Dosen — 60%):**
  - Pelaporan (`1.1`–`1.3`): `8.0, 8.5, 8.0` → $x = 24.5$ ($M = 30$)
  - Presentasi (`2.1`–`2.4`): `8.5, 8.0, 9.0, 8.5` → $x = 34.0$ ($M = 40$)
  - Bimbingan (`3.1`–`3.2`): `13.0, 14.0` → $x = 27.0$ ($M = 30$)
  - *(Skor mentah F6 = `85.5/100`)*

#### Detail Perhitungan Kategori Softskill ($x = 42.0,\ M = 50$):
1. **Fuzzifikasi:**
   - Domain `baik` $= [32.5,\ 40.0,\ 46.0]$ → karena $42.0$ di lereng turun $[40.0, 46.0]$:
     $$\alpha_{\text{baik}} = \frac{46.0 - 42.0}{46.0 - 40.0} = \frac{4.0}{6.0} = 0.6667$$
   - Domain `sangat_baik` $= [40.0,\ 46.0,\ 50.0,\ 50.0]$ → karena $42.0$ di lereng naik $[40.0, 46.0]$:
     $$\alpha_{\text{sangat\_baik}} = \frac{42.0 - 40.0}{46.0 - 40.0} = \frac{2.0}{6.0} = 0.3333$$
   - $\alpha_{\text{kurang}} = 0$, $\alpha_{\text{cukup}} = 0$.
2. **Inferensi Aturan Aktif:**
   - **R3 (`baik`):** $z_3 = 1.00(42.0) + 0.01(50) = 42.0 + 0.5 = 42.5$
   - **R4 (`sangat_baik`):** $z_4 = 1.00(42.0) + 0.02(50) = 42.0 + 1.0 = 43.0$
3. **Defuzzifikasi Weighted Average:**
   $$Z_{\text{softskill}} = \frac{(0.6667 \times 42.5) + (0.3333 \times 43.0)}{0.6667 + 0.3333} = 42.67$$

#### Ringkasan Hasil Seluruh 5 Kategori (Kasus 1):
| Form | Kategori | Skor Mentah ($x / M$) | Aturan Aktif ($\alpha$) | Skor Fuzzy ($Z_{\text{cat}}$) |
| :--- | :--- | :---: | :--- | :---: |
| **F5** | Softskill | `42.0 / 50` | R3 `baik` (`0.6667`), R4 `sangat_baik` (`0.3333`) | **42.67** |
| **F5** | Hardskill | `42.0 / 50` | R3 `baik` (`0.6667`), R4 `sangat_baik` (`0.3333`) | **42.67** |
| **F6** | Pelaporan | `24.5 / 30` | R3 `baik` (`0.8611`), R4 `sangat_baik` (`0.1389`) | **24.84** |
| **F6** | Presentasi | `34.0 / 40` | R3 `baik` (`0.5833`), R4 `sangat_baik` (`0.4167`) | **34.57** |
| **F6** | Bimbingan | `27.0 / 30` | R3 `baik` (`0.1667`), R4 `sangat_baik` (`0.8333`) | **27.55** |

- **Total F5 Fuzzy:** $42.67 + 42.67 = \mathbf{85.34}$ *(mentah: 84.0)*
- **Total F6 Fuzzy:** $24.84 + 34.57 + 27.55 = \mathbf{86.96}$ *(mentah: 85.5)*
- **Nilai Akhir Fuzzy:**
  $$(0.40 \times 85.34) + (0.60 \times 86.96) = 34.136 + 52.176 = 86.312 \approx \mathbf{86.3/100}\ \text{(Grade \textbf{A})}$$
  *(Sebagai perbandingan, bobot mentah tanpa fuzzy = $0.40(84.0) + 0.60(85.5) = 84.9$).*

---

### Contoh Kasus 2: Mahasiswa dengan Performa Kurang – Cukup

**Data Input KUK:**
- **Form F5 (Industri — 40%):**
  - Softskill: `6.0, 6.0, 6.5, 6.0, 6.5` → $x = 31.0 / 50$
  - Hardskill: `6.0, 6.0, 6.0, 6.5, 6.0` → $x = 30.5 / 50$
  - *(Skor mentah F5 = `61.5/100`)*
- **Form F6 (Dosen — 60%):**
  - Pelaporan: `6.0, 6.0, 6.0` → $x = 18.0 / 30$
  - Presentasi: `6.0, 6.5, 6.5, 6.0` → $x = 25.0 / 40$
  - Bimbingan: `9.0, 9.5` → $x = 18.5 / 30$
  - *(Skor mentah F6 = `61.5/100`)*

#### Ringkasan Hasil Seluruh 5 Kategori (Kasus 2):
| Form | Kategori | Skor Mentah ($x / M$) | Aturan Aktif ($\alpha$) | Skor Fuzzy ($Z_{\text{cat}}$) |
| :--- | :--- | :---: | :--- | :---: |
| **F5** | Softskill | `31.0 / 50` | R1 `kurang` (`0.2000`), R2 `cukup` (`0.8000`) | **29.16** |
| **F5** | Hardskill | `30.5 / 50` | R1 `kurang` (`0.2667`), R2 `cukup` (`0.7333`) | **28.55** |
| **F6** | Pelaporan | `18.0 / 30` | R1 `kurang` (`0.3333`), R2 `cukup` (`0.6667`) | **16.76** |
| **F6** | Presentasi | `25.0 / 40` | R1 `kurang` (`0.1667`), R2 `cukup` (`0.8333`) | **23.58** |
| **F6** | Bimbingan | `18.5 / 30` | R1 `kurang` (`0.2222`), R2 `cukup` (`0.7778`) | **17.37** |

- **Total F5 Fuzzy:** $29.16 + 28.55 = \mathbf{57.71}$ *(mentah: 61.5)*
- **Total F6 Fuzzy:** $16.76 + 23.58 + 17.37 = \mathbf{57.71}$ *(mentah: 61.5)*
- **Nilai Akhir Fuzzy:**
  $$(0.40 \times 57.71) + (0.60 \times 57.71) = \mathbf{57.7/100}\ \text{(Grade \textbf{C})}$$
  *(Terlihat jelas bahwa ketika seluruh kategori berada pada wilayah Kurang–Cukup, aturan R1 & R2 memberikan penyesuaian turun secara proporsional dari 61.5 menjadi 57.7).*

---

## 7. Cara Menjalankan & Menguji Engine Python Secara Langsung

Script `scripts/compute_fuzzy.py` adalah program CLI mandiri tanpa library eksternal (hanya memakai standard library Python: `argparse`, `json`, `sys`, `typing`). Anda bisa mengujinya langsung lewat terminal untuk demonstrasi atau verifikasi laporan:

```bash
python3 scripts/compute_fuzzy.py \
  --f5-json='{"softskill":{"1.1":8,"1.2":8.5,"1.3":9,"1.4":8,"1.5":8.5},"hardskill":{"2.1":8,"2.2":8,"2.3":8.5,"2.4":9,"2.5":8.5}}' \
  --f6-json='{"pelaporan":{"1.1":8,"1.2":8.5,"1.3":8},"presentasi":{"2.1":8.5,"2.2":8,"2.3":9,"2.4":8.5},"bimbingan":{"3.1":13,"3.2":14}}'
```

Script juga menerima format gabungan `--payload-json='{"f5": {...}, "f6": {...}}'` dan mengembalikan JSON rinci berisi `domain_bounds`, `fuzzification`, `active_rules`, `fuzzy_cat_score`, `total_f5`, `total_f6`, `score_num`, `percentage`, serta `display`.

---

## 8. Mekanisme Keandalan (*Fallback* Pure-PHP)

Jika pada suatu server `python3` tidak tersedia, mengalami *timeout* (> 10 detik), atau menghasilkan output non-JSON, `App\Services\FuzzyScoringService` tidak akan membuat aplikasi crash:
1. Mencatat detail error ke Laravel log (`Log::warning(...)`).
2. Secara otomatis memanggil `fallbackSugeno()` di PHP yang menggunakan **persamaan domain, fungsi trapesium, 4 aturan Sugeno Orde-1, defuzzifikasi *Weighted Average*, dan bobot 40%/60% yang 100% identik** dengan `scripts/compute_fuzzy.py`.
3. Mengembalikan hasil dengan `'status' => 'success_fallback'` sehingga proses penilaian dosen tetap berjalan lancar.

