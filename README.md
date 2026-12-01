# Sistem Informasi Pengelolaan SPP SMA

Aplikasi web full-stack untuk membantu sekolah mengelola tagihan SPP, pembayaran tunai dan transfer, verifikasi, laporan, dan kwitansi.

Dibangun dengan **Laravel 12 · Livewire 4 · Tailwind CSS (CDN) · MySQL/MariaDB · PHP 8.2**.

---

## Daftar Isi

1. [Fitur Utama](#fitur-utama)
2. [Persyaratan Sistem](#persyaratan-sistem)
3. [Instalasi](#instalasi)
4. [Akun Demo](#akun-demo)
5. [Menjalankan Aplikasi](#menjalankan-aplikasi)
6. [Menjalankan Pengujian](#menjalankan-pengujian)
7. [Struktur Database](#struktur-database)
8. [Hak Akses per Peran](#hak-akses-per-peran)
9. [Keamanan](#keamanan)

---

## Fitur Utama

| Modul | Deskripsi |
|---|---|
| Autentikasi | Login, logout, rate limiting, redirect per peran |
| RBAC | Bendahara, Wali Siswa, Kepala Sekolah — semua dibatasi di backend |
| Data Master | Siswa, kelas, wali, tahun ajaran, jenis pembayaran, tarif |
| Tagihan | Pembuatan tunggal/massal, snapshot tarif, status otomatis |
| Pembayaran Tunai | Dicatat langsung terverifikasi, `DB::transaction` + `lockForUpdate` |
| Transfer | Wali unggah bukti → pending → verifikasi/tolak Bendahara |
| Verifikasi | Atomic update dengan row locking, alasan penolakan |
| Dashboard | Statistik real-time per peran, grafik Chart.js |
| Laporan | Penerimaan, tunggakan, tagihan — filter + ekspor CSV |
| Kwitansi | Kwitansi cetak untuk pembayaran terverifikasi |
| Audit Log | Setiap operasi penting tercatat dengan IP dan user |
| Keamanan | CSRF, XSS, IDOR prevention, secure file storage, validasi backend |

---

## Persyaratan Sistem

- **PHP** 8.2 atau lebih baru
- **Ekstensi PHP**: `pdo_mysql`, `mbstring`, `openssl`, `gd`, `fileinfo`, `zip`, `tokenizer`, `xml`
- **Composer** 2.x
- **MySQL** 8 atau **MariaDB** 10.4+
- **XAMPP** (Windows) atau server web lainnya
- Node.js dan npm **tidak diperlukan** (Tailwind menggunakan Play CDN)

---

## Instalasi

### 1. Clone / Salin Proyek

```bash
# Sudah ada di XAMPP:
cd C:\xampp\htdocs\Eskul
```

### 2. Install Dependensi PHP

```bash
composer install
```

### 3. Konfigurasi Environment

Salin `.env.example` ke `.env` jika belum ada, lalu sesuaikan:

```bash
copy .env.example .env
php artisan key:generate
```

Atur koneksi database di `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=spp_sma
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Buat Database

Buat database MySQL bernama `spp_sma`:

```sql
CREATE DATABASE spp_sma CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 5. Jalankan Migrasi dan Seeder

```bash
php artisan migrate:fresh --seed
```

Perintah ini akan membuat semua tabel dan mengisi data demo secara otomatis.

### 6. Buat Storage Link (opsional untuk file publik)

```bash
php artisan storage:link
```

> Bukti transfer disimpan di `storage/app/private/proofs/` dan **tidak** dapat diakses langsung melalui URL publik. Akses melalui rute `/payments/{payment}/proof` yang dilindungi oleh middleware autentikasi dan otorisasi.

---

## Akun Demo

Semua akun menggunakan password: **`password`**

| Peran | Email |
|---|---|
| Bendahara | `bendahara@smait.sch.id` |
| Kepala Sekolah | `kepala@smait.sch.id` |
| Wali Siswa 1 | `wali1@smait.sch.id` |
| Wali Siswa 2 | `wali2@smait.sch.id` |
| Wali Siswa 3 | `wali3@smait.sch.id` |
| Wali Siswa 4 | `wali4@smait.sch.id` |
| Wali Siswa 5 | `wali5@smait.sch.id` |
| Wali Siswa 6 | `wali6@smait.sch.id` |

**Data demo yang tersedia:**
- 12 siswa aktif di 3 kelas (X IPA 1, XI IPA 1, XII IPA 1)
- Tahun ajaran 2026/2027 Ganjil (aktif)
- 2 jenis pembayaran: SPP Bulanan (Rp 250.000) dan Uang Kegiatan (Rp 500.000)
- Tagihan SPP Juli–November 2026 untuk semua siswa
- Tagihan Uang Kegiatan Ganjil 2026/2027 untuk semua siswa
- Pembayaran terverifikasi (tunai dan transfer) dengan status bervariasi:
  - Grup A (siswa 1–4): SPP Jul–Okt lunas, Nov pending/belum bayar
  - Grup B (siswa 5–8): SPP Jul lunas, Agu sebagian, Sep–Nov ada transfer pending
  - Grup C (siswa 9–12): semua SPP overdue (menunggak)
- Transfer pending dan rejected dengan bukti gambar demo

---

## Menjalankan Aplikasi

### Via PHP Built-in Server

```bash
php artisan serve
```

Buka: **http://127.0.0.1:8000**

### Via XAMPP Apache

Karena proyek ada di `C:\xampp\htdocs\Eskul\`, akses melalui:
**http://localhost/Eskul/public/**

Pastikan Apache dan MySQL sudah aktif di XAMPP Control Panel.

> **Rekomendasi:** Gunakan `php artisan serve` untuk development agar tidak perlu konfigurasi virtual host.

---

## Menjalankan Pengujian

Pengujian menggunakan **PHPUnit** dengan SQLite in-memory (MySQL tidak diperlukan untuk test).

```bash
# Jalankan semua test
php artisan test

# Jalankan satu test class
php artisan test --filter=InvoiceTest

# Jalankan dengan verbose
php artisan test --verbose
```

**Cakupan pengujian (73 test, 118 assertions):**

| Test Class | Cakupan |
|---|---|
| `AuthTest` | Login, logout, redirect per peran, rate limiting, audit log |
| `RbacTest` | Semua batasan akses per peran, IDOR, guest redirect |
| `InvoiceTest` | Pembuatan tagihan, duplikat ditolak, snapshot tarif |
| `CashPaymentTest` | Happy path, partial, nol ditolak, negatif ditolak, overpayment ditolak, audit log |
| `TransferPaymentTest` | Submit pending, verifikasi, tolak, IDOR, audit log |
| `DashboardTest` | Aksesibilitas per peran, pending tidak dihitung, scoping wali |
| `ExampleTest` | Root URL redirect |

---

## Struktur Database

### Diagram Relasi (ERD ringkas)

```
users ──────────── guardians ──────────── guardian_student ──── students
  │                                                               │   │
  │ (created_by)                                           class_id  academic_year_id
  │                                                               │        │
  │                            classes ─────────────────────────┘    academic_years
  │                               │                                        │
  │                     payment_rates ─── payment_types             payment_rates
  │                               │
  │                            invoices ─────────────────── payments ─── payment_verifications
  │                               │                             │
  │ (submitted_by, verified_by)   │                             └── activity_logs
  └───────────────────────────────┘
```

### Tabel Utama

| Tabel | Deskripsi |
|---|---|
| `users` | Semua pengguna (bendahara, wali, kepala) + kolom `role` |
| `guardians` | Data wali, `1:1` ke `users` |
| `guardian_student` | Pivot many-to-many wali ↔ siswa |
| `students` | Data siswa dengan `class_id` dan `academic_year_id` |
| `classes` | Kelas per tahun ajaran |
| `academic_years` | Tahun ajaran + semester, hanya 1 yang `is_active` |
| `payment_types` | Jenis pembayaran (SPP, Uang Kegiatan, dll) |
| `payment_rates` | Tarif per jenis, tahun ajaran, angkatan (entry_year) — histori dipertahankan |
| `invoices` | Tagihan dengan snapshot `amount`, kolom computed `paid_amount`/`remaining_amount`/`status` |
| `payments` | Transaksi pembayaran (tunai/transfer) dengan `status` pending/verified/rejected |
| `payment_verifications` | Record verifikasi/penolakan oleh bendahara |
| `activity_logs` | Audit trail semua operasi penting |

### Aturan Integritas

- Nomor tagihan (`invoice_number`) dan nomor transaksi (`transaction_number`) bersifat **UNIQUE**.
- Tagihan tidak boleh duplikat: `UNIQUE(student_id, payment_type_id, period)`.
- Nominal uang menggunakan `DECIMAL(12,2)` — tidak pernah `float` atau `double`.
- Hanya pembayaran berstatus `verified` yang dihitung dalam `paid_amount`.
- Perubahan tarif **tidak mengubah** tagihan yang sudah diterbitkan (snapshot).
- Semua operasi keuangan dibungkus `DB::transaction()` + `lockForUpdate()`.

---

## Hak Akses per Peran

| Fitur | Bendahara | Wali Siswa | Kepala Sekolah |
|---|:---:|:---:|:---:|
| Kelola data siswa/kelas/wali | ✅ | ❌ | ❌ |
| Kelola tahun ajaran & tarif | ✅ | ❌ | ❌ |
| Buat tagihan | ✅ | ❌ | ❌ |
| Lihat semua tagihan | ✅ | Hanya milik sendiri | ❌ |
| Catat pembayaran tunai | ✅ | ❌ | ❌ |
| Ajukan transfer | ❌ | ✅ | ❌ |
| Verifikasi/tolak transfer | ✅ | ❌ | ❌ |
| Lihat laporan | ✅ | ❌ | ✅ (read-only) |
| Ekspor CSV | ✅ | ❌ | ✅ |
| Lihat riwayat aktivitas | ✅ | ❌ | ❌ |
| Cetak kwitansi | ✅ | Hanya milik sendiri | ❌ |

> Semua pembatasan diterapkan di **backend** melalui middleware, bukan hanya disembunyikan di UI.

---

## Bagan Akun (Fase 3, PRD F06)

Model `App\Models\ChartOfAccount` mendeteksi akun yang sudah dipakai di jurnal
lewat `isUsed()`, yang membaca konstanta nama tabel/kolom di model tersebut:

- `JOURNAL_ENTRIES_TABLE` = `journal_entries`
- `JOURNAL_LINES_TABLE` = `journal_entry_lines`
- `JOURNAL_LINES_ACCOUNT_FK` = `chart_of_account_id`

**Penting untuk butir jurnal (Fase 3 berikutnya):** migrasi jurnal WAJIB memakai
nama tabel dan kolom di atas, atau memperbarui konstanta itu. Jika nama tabel
jurnal berbeda dan konstanta tidak diperbarui, `isUsed()` akan selalu
mengembalikan `false` secara diam-diam, sehingga akun yang sudah dipakai di
jurnal bisa dihapus dan kode/tipenya bisa berubah. Uji dengan
`php artisan test --filter ChartOfAccountTest` setelah migrasi jurnal dibuat.

---

## Keamanan

- **CSRF**: Token CSRF otomatis di semua form Livewire.
- **XSS**: Blade auto-escape semua output `{{ }}`.
- **IDOR**: Wali yang mencoba mengakses tagihan siswa lain via URL mendapat 403.
- **File upload**: Validasi MIME, ukuran maks 2 MB, disimpan di `storage/app/private/`.
- **Akses file**: Bukti transfer hanya dapat diunduh melalui rute `auth`-protected.
- **Password**: bcrypt (`BCRYPT_ROUNDS=12`).
- **Rate limiting**: Login dibatasi 5 percobaan/menit per IP+email.
- **SQL Injection**: Semua query menggunakan Eloquent/parameterized — tidak ada raw string interpolation.
- **Mass assignment**: Semua model menggunakan `$fillable` eksplisit.

---

## Teknologi

- **Backend**: Laravel 12, PHP 8.2, Livewire 4, Eloquent ORM
- **Frontend**: Blade, Tailwind CSS (Play CDN), Alpine.js (via Livewire), Chart.js 4
- **Database**: MySQL 8 / MariaDB 10.4+
- **Testing**: PHPUnit 11 (via `php artisan test`)
- **Storage**: Laravel filesystem (disk `local` untuk bukti transfer)

---

*Dibuat sesuai spesifikasi PRD Sistem Informasi Pengelolaan SPP SMA.*
