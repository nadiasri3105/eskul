---
inclusion: always
---

# Aturan Proyek E-Skul (SMA Pasundan 4 Bandung)

Acuan kebutuhan: `docs/PRD_Sistem_Informasi_Keuangan_SMA_Pasundan_4_Bandung_v1_3.md`.
PRD v1.3 menggantikan v1.2 dan `docs/PRD_SPP_SMA_v1.md`. Jika ada konflik,
PRD v1.3 menang, lalu tanyakan ke saya sebelum bertindak.

## Stack aktual (jangan diganti)
- Laravel 12, PHP 8.2, Livewire 4 + Blade, Tailwind (Play CDN saat dev), MySQL/MariaDB.
- Semua halaman adalah komponen Livewire di `app/Livewire/*` dan view di `resources/views/livewire/*`.
- Role: `bendahara`, `wali`, `kepala_sekolah`, dan `admin` (dalam pengerjaan, Fase 2).
- Nama tabel berbahasa Inggris (`students`, `invoices`, `payment_rates`, dst.). Jangan menerjemahkan.

## Cara kerja (wajib)
1. Satu butir pekerjaan per putaran. Jangan menggabungkan butir.
2. Inspeksi dulu, lalu tulis rencana (file yang diubah, migrasi, risiko), lalu TUNGGU persetujuan saya.
3. Jangan membuat ulang aplikasi. Sesuaikan kode yang ada.
4. Jangan mengubah file yang tidak relevan. Sebutkan setiap file yang diubah.
5. Perubahan database hanya lewat migrasi, dua langkah untuk perubahan data (tambah dan isi, lalu hapus kolom lama setelah diverifikasi).
6. Jangan menjalankan `db:seed`, `migrate:fresh`, atau `migrate:refresh` pada database `spp_sma` tanpa izin. Seeder memakai truncate dan menghapus semua data.
7. Validasi di backend, otorisasi di backend (middleware role dan pemeriksaan kepemilikan data). Menyembunyikan tombol saja tidak cukup.
8. Setiap perubahan perilaku penting wajib disertai test. Jalankan `php artisan test` dan laporkan hasilnya.
9. Setiap aksi penting dicatat lewat `AuditLogger`.
10. Uang memakai DECIMAL(12,2). Teks antarmuka berbahasa Indonesia.
11. Jangan mengklaim payment gateway (QRIS/VA) atau AI sudah tersedia.

## Gaya tampilan
- Token warna dan tipografi mengikuti `resources/views/layouts/app.blade.php` dan `components/eskul-styles.blade.php` (MP9 UI Style Guide).
- Font dashboard = font sidebar (Inter). Font monospace tidak dipakai di dashboard.
- Logo: `public/images/logo-eskul.png`. Di sidebar merah, logo ditaruh pada wadah putih.
- Status siswa, tarif, dan akun COA ditampilkan "Aktif" / "Tidak Aktif".
