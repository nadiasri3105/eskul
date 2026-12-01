# GAP ANALYSIS — E-Skul vs PRD v1.3

**Tanggal audit:** 2026-11-24  
**Acuan:** `docs/PRD_Sistem_Informasi_Keuangan_SMA_Pasundan_4_Bandung_v1_3.md`  
**Kode yang diperiksa:** `routes/web.php`, `app/Livewire/*`, `app/Models/*`,
`app/Services/*`, `app/Http/Middleware/*`, `database/migrations/*`,
`database/seeders/DatabaseSeeder.php`, `resources/views/*`, `tests/*`

> **Konvensi status:**  
> `Ada` = sesuai PRD, sudah berfungsi.  
> `Sebagian` = ada implementasi, tetapi ada penyimpangan atau bagian yang hilang.  
> `Belum` = sama sekali belum ada.

---

## 1. Fitur Utama (F01–F15)

| # | Kebutuhan PRD | Status | File / Lokasi | Catatan |
|---|---------------|--------|---------------|---------|
| F01 | Login, logout, validasi kredensial, session | Ada | `app/Livewire/Auth/Login.php`, `routes/web.php` | Rate-limiting login sudah ada. Penggantian password belum ada. |
| F01 | Pengelolaan akun pengguna (CRUD user) | Belum | — | Tidak ada halaman manajemen user. Perlu dikerjakan di Fase 2 (Admin). |
| F02 | Dashboard Orang Tua/Wali | Ada | `app/Livewire/Dashboard/WaliDashboard.php` | Tagihan, riwayat, tombol bayar sudah ada. |
| F02 | Dashboard Bendahara | Sebagian | `app/Livewire/Dashboard/BendaharaDashboard.php` | Statistik dan grafik ada. Belum ada ringkasan tutup buku dan status RKAS (belum dibangun). |
| F02 | Dashboard Admin | Belum | — | Role Admin belum ada. |
| F02 | Dashboard Kepala Sekolah | Sebagian | `app/Livewire/Dashboard/KepalaDashboard.php` | Statistik dan grafik tren ada. RKAS menunggu persetujuan dan tutup buku belum ada (modul belum dibangun). |
| F02 | Font dashboard = font sidebar (Inter) | Ada | `resources/views/layouts/app.blade.php` | Tailwind config menetapkan Inter untuk seluruh body. `body { font-variant-numeric: tabular-nums }` sudah ada. |
| F03 | Manajemen data siswa oleh Admin | Belum | — | Saat ini dikelola Bendahara, bukan Admin. Pemindahan ke Admin dijadwalkan Fase 2. |
| F03 | CRUD data siswa (tambah, ubah, status, hapus) | Sebagian | `app/Livewire/Students/Index.php` | CRUD ada. Status tersimpan `aktif`/`nonaktif`/`lulus` (tiga nilai), bukan `aktif`/`tidak_aktif` (dua nilai) seperti PRD §3.7 rule 23 dan acceptance criterion 18. Lihat bagian 4. |
| F03 | Kolom `entry_year` (tahun masuk angkatan, integer) | Belum | `database/migrations/0001_01_01_000008_create_students_table.php` | Kolom yang ada adalah `academic_year_id` (FK ke `academic_years`), bukan integer `entry_year`. PRD §6.4 menyebutkan ini sebagai gap yang harus diperbaiki di Fase 1. |
| F03 | Pembaruan kelas per siswa dan kenaikan kelas massal | Belum | — | Belum ada fitur kenaikan kelas massal. Perubahan kelas per siswa bisa dilakukan via form edit, tetapi tidak ada audit trail khusus perubahan kelas. |
| F03 | Penautan siswa–wali di dalam form data siswa | Sebagian | `app/Livewire/Students/Index.php` | Ada checkbox wali di form siswa. Namun PRD §F03 menyebut ini dikelola Admin; saat ini ada di Bendahara. |
| F04 | Manajemen tarif oleh Admin | Belum | — | Saat ini di Bendahara. Dijadwalkan Fase 2. |
| F04 | Tarif berbasis **tahun masuk** (angkatan) | Belum | `database/migrations/0001_01_01_000006_create_payment_rates_table.php` | Kolom yang ada adalah `class_id` (FK ke `classes`). PRD §F04, §6.4, dan acceptance criterion 15 meminta `entry_year` sebagai pengganti `class_id`. |
| F05 | Manajemen tahun ajaran oleh Admin | Belum | — | Saat ini di Bendahara. Dijadwalkan Fase 2. |
| F05 | CRUD tahun ajaran, hanya satu aktif | Ada | `app/Livewire/AcademicYears/Index.php` | Logika "hanya satu aktif" diimplementasi dengan `UPDATE is_active = false` sebelum simpan. |
| F06 | Manajemen COA (Chart of Accounts) | Belum | — | Tidak ada tabel, model, atau Livewire component COA. Dijadwalkan Fase 3. |
| F07 | Penerbitan tagihan SPP (tunggal dan massal) | Ada | `app/Livewire/Invoices/Create.php`, `app/Services/InvoiceService.php` | Snapshot nominal tarif sudah diterapkan. Duplikat ditolak. |
| F07 | Tarif dipilih berdasarkan **tahun ajaran dan tahun masuk** | Sebagian | `app/Services/InvoiceService.php` `resolveRate()` | Saat ini `resolveRate` memakai `class_id` siswa, bukan `entry_year`. Karena `entry_year` belum ada, logika resolusi tarif belum sesuai PRD §F07 dan acceptance criterion 15. |
| F08 | Pembayaran transfer dengan unggah bukti oleh Orang Tua | Ada | `app/Livewire/Wali/Payments.php`, `app/Services/PaymentService.php` | Ada. Validasi MIME/ukuran ada. |
| F08 | Verifikasi pembayaran oleh Bendahara | Ada | `app/Livewire/Verifications/Index.php` | Setujui dan tolak (alasan wajib) sudah berfungsi. |
| F08 | QRIS dan Virtual Account disembunyikan (belum disetujui) | Ada | — | Tidak ada kode QRIS/VA sama sekali, sesuai PRD (tidak perlu disembunyikan karena memang tidak ada). |
| F09 | Input Transaksi (pencatatan umum penerimaan/pengeluaran) | Belum | — | Tidak ada. Dijadwalkan Fase 3. Saat ini ada menu "Pembayaran" (tunai) sebagai jalur sementara. |
| F09 | Pembayaran SPP tunai melalui Input Transaksi, filter kelas → nama siswa, nominal otomatis | Belum | `resources/views/livewire/payments/index.blade.php` | Alur yang ada: cari tagihan via teks bebas, lalu nominal diisi manual (bisa diubah). Ini **bertentangan** dengan PRD §F09 dan acceptance criterion 16 (filter kelas dulu, nominal otomatis dan tidak dapat diubah). Lihat bagian 3. |
| F10 | Jurnal umum dan buku besar | Belum | — | Dijadwalkan Fase 3. |
| F11 | Laporan keuangan (dari transaksi ter-posting) | Belum | — | Yang ada adalah laporan tagihan/penerimaan SPP (berbasis `invoices`/`payments`), bukan laporan keuangan akuntansi. Dijadwalkan Fase 4. |
| F11 | Ekspor PDF laporan | Belum | — | Ekspor CSV ada (`ReportExportController`). PDF belum ada (dompdf belum dipasang). Dijadwalkan Fase 4. |
| F11 | Ekspor CSV laporan | Ada | `app/Http/Controllers/ReportExportController.php` | Ada. |
| F12 | Tutup buku (pengajuan Bendahara, persetujuan Kepala Sekolah) | Belum | — | Dijadwalkan Fase 4. |
| F13 | RKAS (susun, ajukan, setujui/tolak) | Belum | — | Dijadwalkan Fase 5a. |
| F14 | Audit trail (login, logout, perubahan data penting) | Sebagian | `app/Services/AuditLogger.php`, `app/Models/ActivityLog.php` | Login, logout, pembuatan tagihan, pembayaran, verifikasi, penolakan sudah dicatat. Belum: perubahan kelas siswa (F03), koreksi transaksi, tutup buku, RKAS (modul belum ada). |
| F15 | Logo E-Skul dari `public/images/logo-eskul.png` | Belum | `resources/views/layouts/app.blade.php`, `resources/views/livewire/wali/receipt.blade.php` | Semua halaman masih memakai **placeholder huruf "E"** kuning (elemen `<div>` dengan teks "E"). Folder `public/images/` belum ada. Lihat bagian 3. |

---

## 2. Matriks Hak Akses (PRD §2.2)

| Fitur | Hak PRD | Status di kode | File |
|-------|---------|----------------|------|
| Mengelola data siswa | Admin | Bendahara | `routes/web.php` → `role:bendahara` |
| Mengelola tarif SPP | Admin | Bendahara | `routes/web.php` → `role:bendahara` |
| Mengelola tahun ajaran | Admin | Bendahara | `routes/web.php` → `role:bendahara` |
| Mengelola COA | Admin | Belum ada | — |
| Menerbitkan tagihan | Bendahara | Bendahara | ✓ Sesuai |
| Mencatat transaksi | Bendahara | Sebagian (menu "Pembayaran" tunai sementara) | `Livewire/Payments/Index.php` |
| Memverifikasi pembayaran | Bendahara | Bendahara | ✓ Sesuai |
| Menyetujui koreksi transaksi | Kepala Sekolah | Belum ada | — |
| Melihat laporan keuangan | Bendahara + Kepala Sekolah | Ada untuk laporan SPP | ✓ Sebagian |
| Mengajukan tutup buku | Bendahara | Belum | — |
| Menyetujui tutup buku | Kepala Sekolah | Belum | — |
| Menyusun/mengajukan RKAS | Bendahara | Belum | — |
| Menyetujui/menolak RKAS | Kepala Sekolah | Belum | — |
| Melihat tagihan | Orang Tua | Wali (`role:wali`) | ✓ Sesuai. Label enum masih "Wali Siswa" (PRD §6.3 no. 10 meminta label tampil "Orang Tua/Wali") |
| Mengunduh kwitansi | Orang Tua + Bendahara (L) | Orang Tua + Bendahara | ✓ Sesuai |

---

## 3. Penyimpangan Kode vs PRD (kode BERTENTANGAN dengan PRD)

### 3.1 Role Admin belum ada — data induk masih di Bendahara

**PRD §2.2, §6.3 no.10, §6.5 Fase 2**

`app/Enums/Role.php` hanya mendefinisikan `bendahara`, `wali`, `kepala_sekolah`.
Route data master (`/students`, `/classes`, `/guardians`, dll.) semua dilindungi
`middleware('role:bendahara')`. PRD meminta pengelolaan data induk dipindah ke
role `admin` dan Bendahara hanya mengelola keuangan.

### 3.2 `payment_rates.class_id` — belum diganti dengan `entry_year`

**PRD §F04, §3.7 rule 22, §6.4 pemetaan, acceptance criterion 15**

Migrasi `0001_01_01_000006_create_payment_rates_table.php` membuat kolom
`class_id` (FK ke `classes`). PRD meminta tarif berbasis `entry_year` (tahun
masuk angkatan, misalnya 2024), bukan kelas. Kolom `entry_year` belum ada pada
tabel `payment_rates` maupun `students`. `InvoiceService::resolveRate()` masih
memakai `$student->class_id`.

### 3.3 `students.status` — tiga nilai, bukan dua

**PRD §3.7 rule 23, §6.3 no.9, acceptance criterion 18**

Migrasi mendefinisikan `enum('aktif','nonaktif','lulus')`.
PRD meminta dua nilai: `aktif` dan `tidak_aktif` (label "Aktif" / "Tidak Aktif").
`nonaktif` dan `lulus` adalah dua nilai yang menurut PRD harus digabung menjadi
`tidak_aktif`. PRD §6.3 no.9 menyebut ini sebagai pertanyaan terbuka yang diusulkan
jawabannya adalah `aktif`/`tidak_aktif`.

Efek turunan: filter status di `resources/views/livewire/students/index.blade.php`
menampilkan opsi "Nonaktif" dan "Lulus" alih-alih "Tidak Aktif".

### 3.4 Alur pencatatan SPP tunai belum sesuai F09

**PRD §F09, §2.3 Workflow A, §3.7 rule 21, acceptance criterion 16**

Implementasi saat ini (`Livewire/Payments/Index.php`):
- Pencarian tagihan via teks bebas (nama siswa / NIS / nomor tagihan).
- Nominal diisi manual dan **dapat diubah**.
- Tidak ada filter kelas terlebih dahulu.
- Menu terpisah "Pembayaran" (bukan bagian Input Transaksi).

PRD §F09 mensyaratkan:
1. Bendahara memilih jenis transaksi "penerimaan SPP tunai" di dalam Input Transaksi.
2. Filter kelas terlebih dahulu, baru nama siswa.
3. Nominal **terisi otomatis** dan **tidak dapat diubah**.
4. Satu tagihan per transaksi.

PRD §6.4 keputusan no.3 menyatakan menu "Pembayaran" tunai saat ini boleh
dipertahankan **sementara** sampai Input Transaksi (Fase 3) selesai.

### 3.5 Placeholder huruf "E" belum diganti logo resmi

**PRD §F15, §6.4 no.8, acceptance criterion 19, `project-rules.md`**

Semua halaman (sidebar, login, kwitansi) masih menggunakan elemen `<div>` dengan
huruf "E" sebagai placeholder. `public/images/logo-eskul.png` belum ada.
`project-rules.md` menegaskan: "Logo: `public/images/logo-eskul.png`. Di sidebar
merah, logo ditaruh pada wadah putih."

Kwitansi (`receipt.blade.php`) juga masih memakai `<div>` placeholder yang sama.

### 3.6 Label role Wali masih "Wali Siswa"

**PRD §6.3 no.10**

`app/Enums/Role.php` → `Wali::label()` mengembalikan `'Wali Siswa'`.
PRD meminta label tampil diubah menjadi **"Orang Tua/Wali"**. Nilai tersimpan
`wali` dipertahankan (tidak perlu migrasi data), hanya label yang diubah.

### 3.7 Kolom `entry_year` belum ada di tabel `students`

**PRD §6.4 pemetaan, §F03, Fase 1**

`students` hanya punya `academic_year_id` (FK ke `academic_years`). PRD §6.4
menyebutkan: "Kolom `entry_year` belum ada. Kolom tersebut adalah integer
(misalnya 2024) berbeda dari `academic_year_id`." Perlu migrasi tambah kolom
`entry_year` (integer, nullable) di Fase 1.

### 3.8 `invoices.status` memiliki nilai `overdue` sebagai status tersimpan

**PRD §6.3 no.8, §3.7 rule 8**

Migrasi mendefinisikan `enum('unpaid','partial','paid','overdue')`.
PRD §3.7 rule 8 menyebut tiga status: belum bayar, sebagian, lunas.
PRD §6.3 no.8 mengusulkan `overdue` sebagai label turunan dari jatuh tempo,
bukan status tersimpan. Ini masih **pertanyaan terbuka** yang belum dijawab.

### 3.9 `students/index.blade.php` masih menggunakan warna lama

**`project-rules.md` (gaya tampilan), MP9 UI Style Guide**

`resources/views/livewire/students/index.blade.php` masih memakai class
`brand-500`, `brand-600`, `slate-300`, `rounded-lg`, dll. View ini tidak
dimigrasi ke token E-Skul (`utama-700`, `netral-300`, `rounded-sedang`, dll.)
meskipun view lain sudah dimigrasi. `eskul-styles.blade.php` memberikan
override CSS sebagai jaring pengaman, tetapi file blade-nya sendiri masih
menggunakan class lama. View data master lain (guardians, classes,
academic-years, payment-types, payment-rates) juga perlu diperiksa.

---

## 4. Klaim PRD §6.4 yang Tidak Cocok dengan Kode Aktual

| No | Klaim §6.4 | Kondisi kode aktual | Kesimpulan |
|----|------------|---------------------|-----------|
| 1 | "Stack: Laravel 12, PHP 8.2, Livewire 4, Tailwind Play CDN, Chart.js" | Benar. `composer.json` menggunakan `laravel/framework ^12.0`, `livewire/livewire ^4.4`. | ✓ Cocok |
| 2 | "Role yang ada: `bendahara`, `wali`, `kepala_sekolah`" | Benar. `app/Enums/Role.php` mendefinisikan tepat tiga role ini. | ✓ Cocok |
| 3 | "pembayaran tunai (otomatis terverifikasi)" | Benar. `PaymentService::recordCashPayment()` membuat `Payment` dengan `status='verified'` langsung. | ✓ Cocok |
| 4 | "transfer dengan unggah bukti, verifikasi transfer, kwitansi cetak, laporan dengan ekspor CSV, dashboard per peran, dan audit log" | Semua ada. | ✓ Cocok |
| 5 | "Migrasi saat ini berhenti pada `0001_01_01_000013`" | Benar. 14 file migrasi (000000 s.d. 000013). | ✓ Cocok |
| 6 | "`payment_rates` masih memakai `class_id` (nullable)" | Benar. Migrasi 000006 memakai `class_id`. | ✓ Cocok |
| 7 | "`students.status` bernilai `aktif`, `nonaktif`, `lulus`" | Benar. Enum di migrasi 000008. | ✓ Cocok |
| 8 | "Logo masih placeholder huruf 'E'" | Benar. `app.blade.php` dan `receipt.blade.php` masih `<div>E</div>`. | ✓ Cocok |
| 9 | "Uang memakai DECIMAL(12,2) pada seluruh tabel" | Benar. Migrasi `invoices`, `payments`, `payment_rates` semuanya `decimal(12,2)`. | ✓ Cocok |
| 10 | "Tabel `students` memiliki `academic_year_id` yang diberi komentar 'tahun masuk'" | Benar. Migrasi 000008 punya komentar `// tahun masuk`. Tetapi ini FK ke `academic_years`, bukan integer `entry_year`. | ✓ Cocok (gap diketahui) |
| 11 | "Pengujian yang ada: AuthTest, CashPaymentTest, DashboardTest, InvoiceTest, RbacTest, TransferPaymentTest, TransferTest" | Semua ada di `tests/Feature/`. | ✓ Cocok |

**Tidak ditemukan klaim §6.4 yang bertentangan dengan kode.** Semua deskripsi
§6.4 cocok dengan kondisi kode yang diperiksa.

---

## 5. Kriteria Penerimaan (§5, 19 Kriteria)

| # | Kriteria | Status | Catatan |
|---|----------|--------|---------|
| 1 | Login hanya akses sesuai peran | Ada | RBAC via `RoleMiddleware` + `Gate::define`. |
| 2 | Orang Tua dapat melihat tagihan dan riwayat pembayaran anak | Ada | `Wali/Invoices.php`, `Wali/History.php`. |
| 3 | Pembayaran valid memperbarui status tagihan | Ada | `PaymentService::recalculateInvoice()`. |
| 4 | Kwitansi digital dapat diakses pengguna berwenang | Ada | `/receipts/{payment}` dengan middleware `role:bendahara,wali`. |
| 5 | Bendahara mencatat transaksi dan koreksi | Sebagian | Catat tunai ada. Koreksi transaksi (F09 Input Transaksi) belum ada. |
| 6 | Sistem menghasilkan jurnal umum dan buku besar | Belum | Fase 3. |
| 7 | Sistem menghasilkan laporan keuangan dari transaksi ter-posting | Belum | Yang ada adalah laporan berbasis SPP, bukan laporan akuntansi. Fase 4. |
| 8 | Kepala Sekolah menyetujui/menolak koreksi transaksi | Belum | Fase 4. |
| 9 | Tutup buku hanya setelah validasi | Belum | Fase 4. |
| 10 | RKAS disusun Bendahara, disetujui Kepala Sekolah, tolak kembali ke Bendahara | Belum | Fase 5a. |
| 11 | Setiap tindakan penting tercatat audit trail | Sebagian | Login, logout, tagihan, pembayaran sudah. Koreksi, tutup buku, RKAS belum (modul belum ada). |
| 12 | Pengujian fungsi utama dan authorization berhasil | Sebagian | 73 test hijau untuk modul yang sudah ada (SPP). Test untuk modul akuntansi, COA, RKAS belum ada. |
| 13 | Font dashboard = font sidebar (Inter) | Ada | `app.blade.php` Tailwind config. |
| 14 | Menu Admin langsung ke Data Siswa tanpa tautan terpisah | Belum | Admin belum ada. |
| 15 | Tarif SPP berdasarkan tahun ajaran dan **tahun masuk** siswa | Belum | `payment_rates.class_id` belum diganti `entry_year`. |
| 16 | Input Transaksi: filter kelas → nama siswa, terhubung tagihan, nominal otomatis | Belum | Lihat §3.4. Menu "Pembayaran" tunai sementara menyimpang dari alur ini. |
| 17 | Verifikasi pembayaran ada; payment gateway tidak aktif sebelum disetujui | Ada | Verifikasi ada. Tidak ada kode QRIS/VA. |
| 18 | Status siswa, tarif, COA hanya Aktif / Tidak Aktif | Belum | `students.status` masih tiga nilai. `payment_rates.is_active` boolean (OK). COA belum ada. |
| 19 | Logo tampil di sidebar, login, kwitansi, kop laporan PDF | Belum | Semua masih placeholder "E". Logo file belum ada. |

**Ringkasan kriteria penerimaan:** 7 Ada · 4 Sebagian · 8 Belum.

---

## 6. Ringkasan Gap per Fase PRD

| Fase PRD | Isi | Status |
|----------|-----|--------|
| Fase 0 | Backup, cabang Git, steering Kiro, laporan selisih | Sebagian (file ini adalah laporan selisih; Git/backup perlu konfirmasi) |
| **Fase 1** | Logo, font, status siswa, `entry_year` + tarif, form siswa + penautan wali, kelas | **Belum** (semua item Fase 1 belum dikerjakan) |
| **Fase 2** | Role Admin, pindah data induk dari Bendahara | **Belum** |
| Fase 3 | COA, transaksi, jurnal, Input Transaksi + alur SPP tunai | Belum |
| Fase 4 | Koreksi transaksi, laporan keuangan PDF, tutup buku | Belum |
| Fase 5a | RKAS manual | Belum |
| Fase 5b | Draf RKAS AI | Belum (menunggu 5a + konfirmasi §6.3 no.13) |
| Fase 6 | Pengujian, UAT, build produksi, ekspor SQL | Belum |

---

## 7. Item yang Memerlukan Konfirmasi (Perlu Konfirmasi)

| Item | Lokasi PRD |
|------|-----------|
| `students.status`: apakah `lulus` dihapus dan digabung ke `tidak_aktif`, atau dipertahankan sebagai nilai ketiga yang tersembunyi? | §6.3 no.9 |
| `invoices.status`: apakah `overdue` tetap sebagai status tersimpan, atau hanya label tampil yang diturunkan dari `due_date`? | §6.3 no.8 |
| Kenaikan kelas massal: siapa yang menjalankan (Admin atau Bendahara), dan kapan? | §6.3 no.2 |
| Apakah lambang resmi SMA Pasundan 4 juga ditampilkan di kwitansi dan kop laporan, selain logo E-Skul? | §6.3 no.12 |
| Pembayaran tunai sebagian: apakah nominal boleh lebih kecil dari sisa tagihan untuk tunai (saat ini bisa, PRD §6.3 no.4 menyatakan ini KEPUTUSAN SEMENTARA)? | §6.3 no.4 |

---

*Dokumen ini hanya berisi hasil pembacaan dan perbandingan. Tidak ada perubahan kode, migrasi, atau database yang dilakukan.*
