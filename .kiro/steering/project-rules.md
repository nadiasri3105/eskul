---
inclusion: always
---

# Aturan Proyek E-Skul (SMA Pasundan 4 Bandung)

Acuan kebutuhan: `docs/PRD_Sistem_Informasi_Keuangan_SMA_Pasundan_4_Bandung_v1_5.md`.
PRD v1.5 menggantikan v1.4, v1.3, v1.2, dan `docs/PRD_SPP_SMA_v1.md`. Jika ada konflik,
PRD v1.5 menang, lalu tanyakan ke saya sebelum bertindak.

## Stack aktual (jangan diganti)
- Laravel 12, PHP 8.2, Livewire 4 + Blade, Tailwind (Play CDN saat dev), MySQL/MariaDB.
- Semua halaman adalah komponen Livewire di `app/Livewire/*` dan view di `resources/views/livewire/*`.
- Role: `bendahara`, `wali`, `kepala_sekolah`, `admin`. Nilai string enum tidak boleh diubah.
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

## Aturan data (PRD v1.5)
- **Siswa tidak boleh dihapus.** Gunakan status `tidak_aktif`. Tidak ada tombol hapus di UI maupun method `destroy` di komponen siswa.
- **Kelas tidak boleh dihapus.** Gunakan status tidak aktif.
- Kolom `category` pada `students`: nilai `reguler` atau `beasiswa`, default `reguler`.
- Kategori siswa tampil di tampilan siswa Admin dan Bendahara (view-only untuk Bendahara).
- Kenaikan kelas massal: siswa kelas XII default keputusan `tidak_melanjutkan`.
- Status siswa, tarif, kelas, dan akun COA ditampilkan sebagai "Aktif" / "Tidak Aktif".
- `students.status` bernilai `aktif` atau `tidak_aktif` (bukan `lulus`).

## Aturan autentikasi (PRD v1.5)
- Halaman login TIDAK boleh memuat blok atau teks akun demo.
- Kolom password di semua form auth (login, register, konfirmasi) wajib memiliki tombol toggle ikon mata.
- Orang Tua/Wali dapat mendaftar mandiri via `/register`.
- Pendaftaran Orang Tua membuat permintaan penautan (`guardian_link_requests`) berstatus `pending` yang dikonfirmasi Admin. Sebelum dikonfirmasi, Orang Tua bisa login tapi belum melihat data siswa.
- Rate limiting pendaftaran dan autocomplete nama siswa wajib diterapkan.
- Autocomplete nama siswa: minimal 3 karakter, maksimal 8 hasil, tampilkan nama dan kelas saja.

## Aturan transaksi dan akuntansi (PRD v1.5)
- Pembayaran SPP tunai dicatat melalui `Transactions\Index` (Input Transaksi), bukan `Payments\Index`.
- Transaksi tersimpan sebagai Draft; jurnal dan perubahan status tagihan hanya terjadi saat Diposting, setelah konfirmasi pop-up.
- Transaksi yang sudah diposting tidak dapat diubah langsung; koreksi memerlukan persetujuan Kepala Sekolah.

## Aturan pembayaran dan verifikasi (PRD v1.5)
- Bukti pembayaran di halaman verifikasi Bendahara: tampilkan inline (stream), **tidak ada tombol unduh** untuk Bendahara.
- Menu Tagihan Orang Tua memuat daftar tagihan dan form pembayaran dalam satu halaman (tidak terpisah).
- Pop-up pembayaran menampilkan data rekening bank atau QRIS dari tabel `school_settings`.
- QRIS yang ditampilkan adalah QRIS statis sekolah; bukan payment gateway otomatis.

## Aturan laporan dan ekspor (PRD v1.5)
- Ekspor laporan tagihan hanya `.xlsx` (Excel). Opsi CSV dihapus.
- Filter laporan hanya Tahun Ajaran dan Bulan. Filter kelas, jenis, status dihapus.

## Aturan tutup buku dan RKAS (PRD v1.5)
- Tutup buku mencatat waktu (timestamp) dan penanggung jawab (user yang menutup).
- Setelah tutup buku, laporan periode otomatis dikirim ke Kepala Sekolah (tampil di dashboard).
- RKAS: status Draft → Diajukan → Disetujui / Ditolak. Penolakan wajib disertai catatan.
- RKAS mencatat diajukan oleh/pada dan diputuskan oleh/pada.
- Draf AI RKAS belum tersedia; jangan diklaim sudah ada.

## Keputusan sementara (PRD v1.5 §6.3 — berlaku sampai dikonfirmasi sekolah)
- Pendaftaran Orang Tua menghasilkan permintaan penautan yang dikonfirmasi Admin (bukan tautan otomatis).
- QRIS sekolah statis, verifikasi manual lewat bukti.
- SPP tunai boleh sebagian, satu tagihan per transaksi.
- Kepala Sekolah hanya menerima dan melihat laporan tutup buku (tanpa persetujuan).
- Impor siswa: NIS duplikat dilewati dan dilaporkan. Impor wali: email duplikat dilewati dan dilaporkan.
- Pustaka Excel: `maatwebsite/excel` (PhpSpreadsheet) disetujui untuk impor dan ekspor.

## Fase pengerjaan aktif (lihat PRD §6.5)
- Cabang Git aktif: `feature/prd-v1.4`
- Fase 0 selesai; Fase 1 sedang berjalan.

## Gaya tampilan
- Token warna dan tipografi mengikuti `resources/views/layouts/app.blade.php` dan `components/eskul-styles.blade.php` (MP9 UI Style Guide).
- Font dashboard = font sidebar (Inter). Font monospace tidak dipakai di dashboard.
- Logo: `public/images/logo-eskul.png`. Di sidebar merah, logo ditaruh pada wadah putih.




