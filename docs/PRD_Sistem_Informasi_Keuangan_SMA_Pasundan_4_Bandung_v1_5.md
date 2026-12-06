# PRODUCT REQUIREMENTS DOCUMENT (PRD)

## Sistem Informasi Pengelolaan Keuangan SMA Pasundan 4 Bandung

**Versi:** 1.5\
**Status:** Draft kebutuhan produk (revisi v1.5: perbaikan setelah demo aplikasi)\
**Studi kasus:** SMA Pasundan 4 Bandung\
**Jenis aplikasi:** Sistem Informasi Manajemen Keuangan Sekolah\
**Platform:** Aplikasi web\
**Target implementasi:** Laravel 12, PHP 8.2, MySQL/MariaDB, Livewire 4
(dengan Blade), dan Tailwind CSS (sesuai repositori `Eskul`)

------------------------------------------------------------------------

## Riwayat Revisi v1.5

Revisi v1.5 memuat perbaikan dan penyesuaian hasil demo aplikasi. Butir
bertanda KEPUTUSAN SEMENTARA perlu dikonfirmasi (lihat 6.3).

| No | Peran | Perubahan | Bagian |
|----|-------|-----------|--------|
| 1 | Admin | Fitur hapus pada Tarif dihapus (hanya tambah, ubah, dan status Aktif/Tidak Aktif) | F04 |
| 2 | Orang Tua | Perbaikan pendaftaran: nama anak harus muncul pada daftar rekomendasi agar pendaftaran dapat dilanjutkan | F01 |
| 3 | Orang Tua | Menu Tagihan: kolom "Detail" menjadi "Aksi" berisi Lihat dan Bayar; alur bayar rincian, metode, pop-up transfer/QRIS, unggah bukti, simpan, terkirim ke Bendahara | F08 |
| 4 | Orang Tua | Dashboard: Total Tagihan, Total Terbayar, dan Tunggakan menampilkan angka (Rupiah), bukan kode | F02 |
| 5 | Orang Tua | Riwayat pembayaran: preview, cetak, dan unduh kwitansi harus dapat diakses (perbaikan error Forbidden) | F08 |
| 6 | Bendahara | Buat Tagihan massal: generate terpisah untuk siswa aktif Beasiswa dan siswa aktif Reguler | F07 |
| 7 | Bendahara | Input Transaksi: akun debit dan kredit default sesuai jenis Pemasukan atau Pengeluaran | F09 |
| 8 | Bendahara | Layout Jurnal Umum mengikuti contoh jurnal yang benar (contoh akan dilampirkan) | F10 |
| 9 | Bendahara | Laporan: Total Tagihan, Total Penerimaan, dan Total Sisa menampilkan angka | F11 |
| 10 | Bendahara | Laporan Keuangan di layar berdasarkan transaksi Diposting (sama dengan PDF); ekspor Excel juga berdasarkan transaksi Diposting | F11 |
| 11 | Bendahara | Dashboard: Transaksi Terbaru diganti Riwayat Aktivitas yang mencakup seluruh aktivitas (termasuk ekspor); tautan ke halaman Riwayat Aktivitas | F02, F14 |
| 12 | Bendahara | Tutup Buku berada di menu Laporan, dengan waktu dan penanggung jawab; laporan dikirim ke Kepala Sekolah | F12 |
| 13 | Bendahara | RKAS belum ada dan wajib dibuat (menu Bendahara dan Approval Kepala Sekolah) | F13 |
| 14 | Bendahara | Menu baru Jurnal Pembalik (dibuat Bendahara, disetujui Kepala Sekolah) | F16 |
| 15 | Kepala Sekolah | Menu Penerimaan, Tunggakan, dan Statistik dihapus; menu hanya Dashboard, Approval (RKAS dan Jurnal Pembalik), dan Laporan | F17 |
| 16 | Kepala Sekolah | Laporan hanya dapat dilihat (tanpa ekspor atau tutup buku) dan formatnya sama dengan laporan Bendahara yang direvisi | F11, F17 |

## Riwayat Revisi v1.4

Revisi v1.4 menambahkan pendaftaran akun dan menyempurnakan alur setiap
peran berdasarkan hasil uji coba aplikasi. Butir bertanda KEPUTUSAN
SEMENTARA perlu dikonfirmasi (lihat 6.3).

| No | Peran | Perubahan | Bagian |
|----|-------|-----------|--------|
| 1 | Umum | Pendaftaran akun mandiri untuk Orang Tua/Wali (nama, no. telepon, data siswa; bisa lebih dari satu anak dengan rekomendasi nama) | F01 |
| 2 | Login | Teks akun demo (email dan password) dihapus; kolom password dapat ditampilkan/disembunyikan dengan ikon mata | F01 |
| 3 | Admin | Data siswa tidak dapat dihapus, hanya diedit | F03 |
| 4 | Admin | Kenaikan kelas: pilihan keputusan siswa kelas XII default "Tidak melanjutkan (lulus/pindah)" | F03 |
| 5 | Admin | Impor data siswa dan impor data wali | F03 |
| 6 | Admin | Data kelas tidak dapat dihapus | F03 |
| 7 | Admin | Kolom Kategori Siswa (Reguler/Beasiswa) pada data siswa | F03 |
| 8 | Bendahara | Jenis pembayaran pada Buat Tagihan berupa checkbox (boleh lebih dari satu) | F07 |
| 9 | Bendahara | Contoh periode pada Buat Tagihan menjadi "Juli 2026" | F07 |
| 10 | Bendahara | Data siswa (lihat saja) menampilkan Kategori Siswa; Buat Tagihan punya checkbox siswa aktif Beasiswa dan siswa aktif Reguler | F07 |
| 11 | Bendahara | Input Transaksi diperbaiki dan disatukan: pemasukan, pengeluaran, dan pembayaran SPP tunai; simpan sebagai draft, posting dengan konfirmasi, jurnal umum otomatis | F09 |
| 12 | Bendahara | Verifikasi transfer: bukti dapat dipratinjau, tanpa fitur unduh | F08 |
| 13 | Bendahara | Tampilan Jurnal Umum dan Buku Besar dirapikan | F10 |
| 14 | Bendahara | Ekspor laporan tagihan hanya Excel (tanpa CSV) | F11 |
| 15 | Bendahara | Laporan disederhanakan; filter hanya Tahun Ajaran dan Bulan | F11 |
| 16 | Bendahara | Tutup buku mencatat waktu dan penanggung jawab; laporan dikirim ke Kepala Sekolah untuk dilihat | F12 |
| 17 | Bendahara | RKAS: draf dari laporan yang sudah tutup buku, dapat diedit/ditambah Bendahara, persetujuan Kepala Sekolah dengan waktu, penanggung jawab, dan catatan penolakan | F13 |
| 18 | Orang Tua | Menu Pembayaran dihapus; tagihan dan pembayaran disatukan pada menu Tagihan; pop-up transfer dan QRIS dengan unggah bukti | F08 |
| 19 | Orang Tua | Riwayat pembayaran dapat dipratinjau, diunduh, dan dicetak | F08 |

## Riwayat Revisi v1.3

Revisi v1.3 mengoreksi PRD v1.2 setelah dibandingkan langsung dengan kode
pada `Eskul.zip`. PRD v1.2 menggambarkan repositori lain (Laravel 11,
Blade + Controller, sudah ada modul akuntansi dan role Admin). Repositori
`Eskul` yang sebenarnya adalah sistem SPP berbasis Laravel 12 + Livewire 4
dengan 3 role dan belum memiliki modul akuntansi. Perubahan:

| No | Area | Perubahan | Bagian |
|----|------|-----------|--------|
| 0 | Role | Dikonfirmasi 4 role: Admin, Bendahara, Kepala Sekolah, Orang Tua/Wali | 2.2, 6.3 |
| 1 | Stack | Laravel 11 menjadi Laravel 12; Blade + Controller menjadi Livewire 4 + Blade; Tailwind via Play CDN | 3.1 |
| 2 | AI agent | Antigravity Desktop diganti Kiro; aturan agen dipindah ke `.kiro/steering/` | 3.1, 3.8, 6 |
| 3 | Audit | Hasil audit 6.4 ditulis ulang sesuai kode aktual (tidak ada Admin, COA, transaksi, jurnal, RKAS) | 6.4 |
| 4 | Nama tabel | Ditambah pemetaan entitas PRD ke tabel aktual berbahasa Inggris | 6.4 |
| 5 | Fase | Pekerjaan dibagi menjadi Fase 0 sampai 6; modul akuntansi menjadi fondasi Input Transaksi | 6.5 |
| 6 | Logo | Logo menjadi logo E-Skul baru (`logo-eskul.png`), dengan aturan tampil di sidebar merah | F15 |
| 7 | Pertanyaan terbuka | Ditambah butir 7 sampai 13; butir 1, 7, 10, 11 sudah terjawab | 6.3 |
| 8 | RKAS | Periode 1 tahun; tanpa verifikator terpisah; alur draf AI, Bendahara, Kepala Sekolah; ditolak kembali ke Bendahara | F13, E, 3.7 |

## Riwayat Revisi v1.2

Revisi v1.2 menyelaraskan PRD dengan hasil audit repositori. PRD ini
menjadi acuan resmi dan menggantikan `docs/PRD_SPP_SMA_v1.md`. Keputusan
yang ditandai KEPUTUSAN SEMENTARA perlu dikonfirmasi sekolah. Rincian ada
di bagian 6.4.

## Riwayat Revisi (v1.0 ke v1.1)

| No | Area | Perubahan | Bagian |
|----|------|-----------|--------|
| 1 | Umum | Font dashboard disamakan dengan font sidebar | F02, 4.5 |
| 2 | Admin | Menu/halaman tautan dihapus; menu langsung ke Data Siswa | F03 |
| 3 | Admin | Menambah mekanisme pembaruan kelas siswa (usulan, perlu konfirmasi) | F03, 6.3 |
| 4 | Admin | Pada Tarif, kelas diganti tahun masuk/angkatan (misal Angkatan 2024) | F04, 3.2 |
| 5 | Bendahara | Pembayaran tunai dicatat di fitur Input Transaksi, tanpa menu baru | F08, F09 |
| 6 | Bendahara | Verifikasi pembayaran tetap ada; payment gateway hanya atas persetujuan sekolah | F08, 1.5, 3.7, 6.2 |
| 7 | Bendahara | Input SPP tunai: filter kelas dahulu, baru nama siswa | F09 |
| 8 | Bendahara | Input SPP tunai terhubung ke tagihan; nominal terisi otomatis | F09 |
| 9 | Bendahara | Label akun debit hanya "Akun Debit" (tanpa keterangan bertambah/beban) | F09 |
| 10 | Bendahara | Periode RKAS (bulan/triwulan/dll) menjadi pertanyaan terbuka | F13, 6.3 |
| 11 | Umum | Keterangan status disederhanakan menjadi Aktif dan Tidak Aktif | F03, F04, 3.7 |

------------------------------------------------------------------------

# 1. PRODUCT REQUIREMENTS

## 1.1 Latar Belakang dan Permasalahan

Pengelolaan keuangan SMA Pasundan 4 Bandung melibatkan proses
administrasi siswa, penetapan tarif SPP, penerbitan tagihan, penerimaan
pembayaran, pencatatan transaksi, penyusunan laporan keuangan, serta
penyusunan dan persetujuan Rencana Kegiatan dan Anggaran Sekolah (RKAS).

Berdasarkan proses bisnis yang berjalan, sebagian kegiatan masih
dilakukan secara manual menggunakan dokumen fisik, spreadsheet, dan
pencatatan terpisah. Kondisi tersebut menimbulkan beberapa permasalahan:

1.  Data siswa, tarif SPP, tagihan, dan transaksi keuangan belum
    terintegrasi dalam satu sistem.
2.  Pembayaran tunai dan transfer memerlukan pencocokan serta konfirmasi
    secara manual.
3.  Pencatatan transaksi dan penyusunan jurnal membutuhkan waktu karena
    data harus direkap kembali.
4.  Rekap tunggakan dan laporan keuangan memerlukan proses manual yang
    berulang.
5.  Penutupan buku belum memiliki mekanisme pengendalian periode
    akuntansi yang terstruktur.
6.  Penyusunan RKAS masih dilakukan menggunakan spreadsheet dan
    membutuhkan waktu relatif lama.
7.  Kepala Sekolah perlu menunggu laporan untuk mengetahui kondisi
    keuangan dan memberikan persetujuan RKAS.
8.  Orang tua mengalami kesulitan memperoleh informasi tagihan dan
    memastikan status pembayaran secara cepat.

Permasalahan tersebut menunjukkan perlunya sistem informasi yang
mengintegrasikan proses administrasi, pembayaran, pencatatan akuntansi,
pelaporan, dan penganggaran sekolah.

## 1.2 Solusi Produk

Sistem Informasi Pengelolaan Keuangan SMA Pasundan 4 Bandung merupakan
aplikasi berbasis web yang membantu sekolah mengelola data keuangan
secara terintegrasi.

Orang Tua/Wali dapat mendaftar akun sendiri, melihat tagihan, membayar
melalui transfer bank atau QRIS dengan unggah bukti, serta melihat
riwayat dan kwitansi. Bendahara mencatat transaksi (termasuk SPP tunai),
memverifikasi pembayaran, dan menyusun laporan, tutup buku, serta RKAS.
Admin mengelola data induk, dan Kepala Sekolah melihat laporan serta
memberikan persetujuan RKAS. Integrasi payment gateway otomatis hanya
disediakan jika telah disetujui sekolah.

Sistem juga mendukung pencatatan jurnal, buku besar, laporan keuangan,
pengendalian periode akuntansi, serta penyusunan dan persetujuan RKAS.

## 1.3 Target User

  -----------------------------------------------------------------------
  Target User                         Kebutuhan Utama
  ----------------------------------- -----------------------------------
  Orang Tua/Wali                      Mendaftar akun, melihat tagihan,
                                      membayar (transfer/QRIS dengan
                                      bukti), mencetak kwitansi, dan
                                      melihat riwayat pembayaran anak
                                      (satu atau lebih).

  Bendahara                           Menerbitkan tagihan, mencatat
                                      transaksi (termasuk SPP tunai),
                                      memverifikasi pembayaran, melihat
                                      jurnal dan buku besar, menyusun
                                      laporan, tutup buku, serta
                                      mengelola dan mengajukan RKAS.

  Admin                               Mengelola data siswa, kelas, wali
                                      (termasuk impor), kenaikan kelas,
                                      tarif SPP, tahun ajaran, bagan
                                      akun (COA), dan pengaturan
                                      rekening/QRIS sekolah.

  Kepala Sekolah                      Melihat laporan keuangan dan
                                      laporan tutup buku, menyetujui jurnal pembalik dan RKAS melalui menu Approval.
  -----------------------------------------------------------------------

Aplikasi menggunakan sistem hak akses berbasis peran (Role-Based Access
Control/RBAC) agar setiap pengguna hanya dapat mengakses fungsi yang
sesuai dengan tanggung jawabnya.

## 1.4 Tujuan Aplikasi

### Tujuan Utama

Membangun sistem informasi pengelolaan keuangan sekolah yang
terintegrasi untuk meningkatkan efisiensi administrasi, ketepatan
pencatatan, transparansi pembayaran, dan pengendalian keuangan SMA
Pasundan 4 Bandung.

### Tujuan Khusus

1.  Mengintegrasikan data siswa, tahun ajaran, tarif SPP, tagihan, dan
    pembayaran.
2.  Mempermudah orang tua dalam mengakses informasi tagihan dan
    pembayaran SPP.
3.  Mengurangi pencatatan ulang transaksi keuangan.
4.  Menghasilkan jurnal umum, buku besar, dan laporan keuangan secara
    otomatis berdasarkan transaksi yang tercatat.
5.  Menyediakan mekanisme koreksi transaksi dan persetujuan oleh pihak
    berwenang.
6.  Membantu Bendahara melakukan rekonsiliasi dan penutupan periode
    akuntansi.
7.  Mempermudah penyusunan dan persetujuan RKAS.
8.  Menyediakan informasi keuangan yang lebih mudah dipantau oleh Kepala
    Sekolah.

## 1.5 Ruang Lingkup Produk

### In Scope

-   Pendaftaran akun mandiri Orang Tua/Wali, login, dan autentikasi.
-   Dashboard sesuai peran pengguna.
-   Manajemen data siswa (tanpa hapus, dengan impor dan kategori
    siswa), data kelas (tanpa hapus), data wali (dengan impor), dan
    kenaikan kelas.
-   Manajemen tarif SPP, tahun ajaran, dan COA.
-   Pengaturan rekening bank dan QRIS sekolah.
-   Penerbitan tagihan (beberapa jenis pembayaran sekaligus, per
    kategori siswa).
-   Pembayaran Orang Tua melalui transfer bank atau QRIS dengan unggah
    bukti, diverifikasi Bendahara.
-   Input Transaksi terpadu (pemasukan, pengeluaran, SPP tunai) dengan
    draft dan posting.
-   Kwitansi digital dan riwayat pembayaran (preview, unduh, cetak).
-   Jurnal umum, buku besar, dan jurnal pembalik.
-   Laporan keuangan dan laporan tagihan (Excel).
-   Tutup buku (di dalam menu Laporan) dan pengiriman laporan ke Kepala Sekolah.
-   Penyusunan dan persetujuan RKAS.
-   Pembayaran otomatis via payment gateway (QRIS/Virtual Account
    terintegrasi), hanya jika disetujui sekolah.
-   Pengelolaan hak akses pengguna, audit trail, dan Riwayat Aktivitas Bendahara.

### Out of Scope

-   Pengelolaan nilai akademik dan absensi siswa.
-   Penggajian guru dan pegawai.
-   Pengelolaan perpustakaan dan inventaris sekolah.
-   Integrasi langsung dengan sistem perbankan tanpa kerja sama dan
    kredensial resmi.
-   Pengiriman pesan melalui WhatsApp atau SMS tanpa layanan pihak
    ketiga.
-   Pengelolaan tugas kuliah atau fitur Campus Task Tracker.


------------------------------------------------------------------------

# 2. FEATURE REQUIREMENTS

## 2.1 Main Features

### F01 --- Pendaftaran, Login, dan Manajemen Pengguna

Pengguna masuk menggunakan email dan password. Orang Tua/Wali dapat
mendaftar akun sendiri. Akun Admin, Bendahara, dan Kepala Sekolah tidak
melalui pendaftaran mandiri.

**Pendaftaran akun Orang Tua/Wali**

-   Data wajib: nama lengkap, nomor telepon, email, password beserta
    konfirmasi, dan data siswa (nama siswa).
-   Orang tua dapat menambahkan lebih dari satu siswa (tombol tambah
    anak).
-   Kolom nama siswa menampilkan daftar rekomendasi saat orang tua
    mengetik. Daftar harus benar-benar muncul agar siswa dapat dipilih
    dan pendaftaran dapat dilanjutkan (perbaikan hasil demo, saat ini
    nama anak tidak muncul).
    -   Pencarian berdasarkan sebagian nama atau NIS, minimal 3
        karakter, hanya siswa berstatus Aktif.
    -   Sebelum 3 karakter tampil petunjuk "Ketik minimal 3 huruf";
        jika tidak ada hasil tampil "Siswa tidak ditemukan".
    -   Daftar menampilkan nama dan kelas saja, jumlah hasil dibatasi,
        permintaan dibatasi frekuensinya (agar data siswa tidak
        bocor), dan tidak terpotong oleh elemen lain pada halaman.
    -   Siswa yang sudah ditautkan ke wali lain tetap dapat dipilih
        (ayah dan ibu dapat memiliki akun masing-masing).
    -   Nama yang diketik tetapi tidak dipilih dari daftar tidak
        dianggap valid.
-   KEPUTUSAN SEMENTARA: siswa yang dipilih menjadi permintaan
    penautan berstatus "Menunggu verifikasi" dan dikonfirmasi Admin.
    Sebelum dikonfirmasi, Orang Tua dapat login tetapi belum melihat
    data siswa. Nomor telepon dipakai untuk membantu Admin mencocokkan
    data wali.

**Halaman login dan pendaftaran**

-   Tidak ada tulisan atau kotak akun demo (email dan password).
-   Kolom password memiliki ikon mata untuk menampilkan atau
    menyembunyikan password (juga pada pendaftaran dan konfirmasi
    password).

Fungsi: - Pendaftaran Orang Tua/Wali. - Login. - Logout. - Validasi
kredensial. - Pembatasan akses berdasarkan peran. - Penggantian
password.

### F02 --- Dashboard

Dashboard menampilkan ringkasan informasi yang relevan dengan peran
pengguna. Jenis huruf (font) pada seluruh dashboard disamakan dengan
jenis huruf pada sidebar agar tampilan konsisten (family, ukuran, dan
bobot teks sama; font monospace tidak dipakai pada dashboard).

Semua angka ringkasan harus tampil sebagai nilai sebenarnya dalam
format Rupiah (misalnya Rp 1.500.000; nol tampil Rp 0). Kode, variabel,
atau teks placeholder tidak boleh tampil.

**Dashboard Orang Tua/Wali**

-   Total Tagihan: jumlah nominal seluruh tagihan siswa yang
    terhubung.
-   Total Terbayar: jumlah pembayaran yang sudah terverifikasi
    (pembayaran Menunggu Verifikasi tidak dihitung).
-   Tunggakan: total sisa tagihan yang belum lunas dan sudah melewati
    jatuh tempo (KEPUTUSAN SEMENTARA).
-   Tagihan yang belum dibayar dan yang telah lunas.
-   Riwayat pembayaran dan akses kwitansi digital.

**Dashboard Bendahara**

-   Ringkasan penerimaan dan pengeluaran.
-   Total pembayaran SPP dan jumlah tagihan belum dibayar.
-   Riwayat Aktivitas: menggantikan bagian "Transaksi Terbaru".
    Menampilkan aktivitas terbaru (misalnya 10 baris) dari seluruh
    kegiatan Bendahara, bukan hanya penerimaan SPP, dengan tautan
    "Lihat semua" ke halaman Riwayat Aktivitas (lihat F14).
-   Status tutup buku dan status RKAS.
-   Akses laporan keuangan.

**Dashboard Admin**

-   Ringkasan jumlah siswa.
-   Data tarif aktif.
-   Tahun ajaran aktif.
-   Ringkasan data induk.

**Dashboard Kepala Sekolah**

-   Ringkasan penerimaan dan pengeluaran (angka Rupiah).
-   Jumlah approval yang menunggu: RKAS dan Jurnal Pembalik, dengan
    tautan ke menu Approval.
-   Laporan tutup buku yang diterima.
-   Riwayat persetujuan terbaru.

### F03 --- Manajemen Data Siswa, Kelas, dan Wali

Menu Admin langsung membuka halaman Data Siswa. Tidak ada menu atau
halaman tautan terpisah; penghubungan siswa dengan Orang Tua/Wali
dilakukan di dalam form atau detail data siswa (dan konfirmasi
permintaan dari pendaftaran, lihat F01).

**Data Siswa**

-   Fungsi: menambah, melihat, mengubah, mengubah status (Aktif atau
    Tidak Aktif), menghubungkan dengan wali, memperbarui kelas, dan
    mengimpor data. TIDAK ADA tombol hapus; siswa yang tidak lagi
    aktif diubah statusnya menjadi Tidak Aktif.
-   Data utama: ID siswa, ID wali, NIS, nama, kelas, tahun masuk
    (angkatan), Kategori Siswa (Reguler atau Beasiswa, default
    Reguler), dan status.
-   Filter: kelas, tahun masuk, kategori, dan status.
-   Impor data siswa: Admin mengunduh template Excel (.xlsx), mengisi,
    lalu mengunggah. Sistem menampilkan pratinjau dan validasi per
    baris (NIS unik, kelas ada, kategori valid, tahun masuk angka).
    Baris valid diimpor, baris bermasalah ditampilkan beserta
    alasannya. NIS yang sudah ada dilewati dan dilaporkan sebagai
    duplikat (KEPUTUSAN SEMENTARA). Setiap impor dicatat pada audit
    trail.

**Data Kelas**

-   Fungsi: menambah, melihat, dan mengubah. TIDAK ADA tombol hapus;
    kelas yang tidak dipakai diubah menjadi Tidak Aktif.

**Data Wali**

-   Fungsi: menambah, melihat, mengubah, dan mengimpor data (template
    Excel dengan nama, nomor telepon, email, dan NIS siswa terkait;
    validasi dan laporan baris sama seperti impor siswa). Impor tidak
    membuat akun login; wali tetap mendaftar sendiri (F01) dan
    dicocokkan berdasarkan nomor telepon (KEPUTUSAN SEMENTARA).

**Kenaikan kelas massal (akhir tahun ajaran)**

1.  Admin memilih kelas asal; sistem menampilkan daftar siswa.
2.  Setiap siswa memiliki dropdown keputusan: Naik Kelas, Tinggal
    Kelas, atau Tidak Melanjutkan (lulus/pindah).
3.  Nilai default dropdown: kelas X dan XI = Naik Kelas; kelas XII =
    "Tidak Melanjutkan (lulus/pindah)" sehingga Admin tidak perlu
    mengubahnya satu per satu. Admin tetap dapat mengubah pilihan.
4.  Siswa dengan keputusan Tidak Melanjutkan diubah menjadi Tidak Aktif.
5.  Perubahan kelas tidak mengubah tagihan yang sudah terbit. Tarif
    ditentukan dari tahun masuk, sehingga tidak terpengaruh.
6.  Perubahan kelas per siswa juga dapat dilakukan lewat form edit.
7.  Setiap perubahan kelas dicatat pada audit trail.

**Pengaturan pembayaran sekolah (Admin)**

-   Admin menyimpan data rekening bank sekolah (nama bank, nomor
    rekening, atas nama) dan gambar QRIS sekolah. Data ini
    ditampilkan pada pop-up pembayaran Orang Tua (F08).

### F04 --- Manajemen Tarif SPP

Admin dapat mengelola tarif SPP berdasarkan tahun ajaran dan tahun masuk
(angkatan) siswa, misalnya Angkatan 2024. Kolom kelas pada pengaturan
tarif diganti dengan tahun masuk.

Fungsi:

-   Menambah tarif SPP.
-   Melihat tarif.
-   Mengubah tarif.
-   Menentukan tarif berdasarkan tahun ajaran dan tahun masuk.
-   Mengaktifkan atau menonaktifkan tarif (status Aktif atau Tidak
    Aktif).
-   TIDAK ADA fitur hapus tarif (tombol dan aksi backend dihapus);
    tarif yang tidak dipakai lagi cukup dinonaktifkan.

Tarif yang telah digunakan pada tagihan tidak boleh diubah nominalnya
secara langsung sehingga riwayat nominal tagihan tetap konsisten.

### F05 --- Manajemen Tahun Ajaran

Admin dapat mengelola periode tahun ajaran dan tahun buku.

Fungsi: - Menambah tahun ajaran. - Mengubah periode tahun ajaran. -
Menentukan tahun ajaran aktif. - Melihat status tahun ajaran. -
Menentukan periode tahun buku untuk pencatatan dan penutupan buku.

Sistem hanya mengizinkan satu tahun ajaran aktif dalam satu waktu.

### F06 --- Manajemen COA

Admin dapat mengelola Chart of Accounts (COA) yang digunakan dalam
pencatatan akuntansi.

Fungsi: - Menambah akun. - Melihat daftar akun. - Mengubah nama dan
atribut akun. - Menentukan tipe akun. - Menentukan saldo normal. -
Mengaktifkan atau menonaktifkan akun.

Tipe akun: - Aset. - Kewajiban. - Ekuitas. - Pendapatan. - Beban.

Akun yang telah digunakan dalam transaksi tidak boleh dihapus secara
permanen.

### F07 --- Manajemen Tagihan SPP

Bendahara menerbitkan tagihan berdasarkan data siswa, tahun ajaran,
tarif, dan periode.

Form Buat Tagihan:

-   Jenis pembayaran berupa checkbox (boleh lebih dari satu). Sistem
    membuat satu tagihan per siswa per jenis yang dipilih.
-   Contoh isian periode: "Juli 2026".
-   Mode Satu Siswa dan mode Massal (generate untuk banyak siswa).
-   Pada mode Massal terdapat dua checkbox sasaran yang terpisah dan
    selalu tampil: "Siswa aktif Beasiswa" dan "Siswa aktif Reguler".
    Salah satu atau keduanya dapat dipilih; tagihan dibuat untuk siswa
    aktif pada kategori yang dicentang saja. Tidak ada satu pun yang
    dicentang berarti tombol Generate nonaktif. Sebelum generate,
    sistem menampilkan jumlah siswa sasaran.
-   Tarif dipilih berdasarkan tahun ajaran dan tahun masuk (angkatan).
-   Tagihan yang sudah ada untuk siswa, jenis, dan periode yang sama
    tidak dibuat ulang (dilewati dan dilaporkan).
-   Bendahara dapat melihat Data Siswa (hanya lihat) yang menampilkan
    kolom Kategori Siswa (Reguler/Beasiswa) sebagaimana diisi Admin.

Fungsi: - Membuat tagihan. - Menampilkan tagihan per siswa dan periode.
- Mengubah status tagihan berdasarkan pembayaran. - Memantau tagihan
belum dibayar, sebagian, dan lunas.

### F08 --- Pembayaran dan Verifikasi

Orang Tua/Wali membayar dari menu Tagihan; tidak ada menu Pembayaran
terpisah. Setiap pembayaran non-tunai diverifikasi Bendahara sebelum
status tagihan diperbarui.

**Menu Tagihan Orang Tua/Wali**

Tabel tagihan menampilkan siswa, jenis, periode, nominal, sisa, status,
dan kolom **Aksi** (sebelumnya bernama "Detail"). Kolom Aksi berisi:

-   **Lihat**: menampilkan rincian tagihan.
-   **Bayar**: memulai pembayaran; tidak tampil untuk tagihan Lunas dan
    diganti keterangan "Menunggu verifikasi" jika sudah ada
    pembayaran yang belum diverifikasi.

Alur Bayar:

1.  Orang tua menekan Bayar; rincian tagihan muncul.
2.  Orang tua memilih metode bayar: Transfer atau QRIS.
3.  Transfer: langsung muncul pop-up berisi nama bank, nomor rekening,
    atas nama, dan nominal (dari Pengaturan Pembayaran Admin).
4.  QRIS: alurnya sama, pop-up berisi gambar QRIS sekolah dan nominal.
    QRIS ini diverifikasi manual lewat bukti, BUKAN payment gateway.
5.  Pada pop-up terdapat tombol untuk memilih dan mengunggah bukti
    pembayaran (tipe dan ukuran divalidasi).
6.  Orang tua menekan Simpan; pembayaran otomatis terkirim ke
    Bendahara dengan status Menunggu Verifikasi dan tercatat pada audit
    trail.

Pembayaran dilakukan per tagihan. Pemilihan beberapa tagihan sekaligus
tidak lagi menjadi kebutuhan (boleh dipertahankan bila sudah berjalan,
tanpa pengembangan tambahan).

**Verifikasi transfer/QRIS (Bendahara)**

-   Bukti pembayaran dapat dipratinjau langsung di halaman verifikasi.
    Tidak ada tombol atau fitur unduh bukti.
-   Bendahara menyetujui atau menolak (alasan penolakan wajib).
-   Setelah disetujui, status tagihan diperbarui dan kwitansi terbit.

**Riwayat pembayaran Orang Tua/Wali**

-   Setiap pembayaran dapat dipratinjau (preview), dicetak, dan
    diunduh sebagai PDF.
-   Akses harus berfungsi: Orang Tua/Wali dapat membuka preview,
    cetak, dan unduh kwitansi serta bukti milik pembayaran siswa yang
    terhubung dengan akunnya, tanpa error "Forbidden" (perbaikan hasil
    demo). Akses ke pembayaran siswa lain tetap ditolak. Kwitansi hanya
    terbit untuk pembayaran yang sudah terverifikasi; pembayaran
    Menunggu Verifikasi atau Ditolak hanya menampilkan statusnya.

**Pembayaran tunai** dicatat Bendahara pada Input Transaksi (F09).
Payment gateway otomatis (QRIS/Virtual Account terintegrasi) hanya
dipertimbangkan atas persetujuan sekolah dan belum tersedia.

### F09 --- Input Transaksi

Satu form Input Transaksi untuk Bendahara mencatat pemasukan,
pengeluaran, dan pembayaran SPP tunai.

**Jenis transaksi:** Pemasukan, Pengeluaran, dan Pembayaran SPP Tunai.

**Alur status:** Draft, lalu Diposting.

1.  Bendahara mengisi form dan menekan Simpan. Transaksi tersimpan
    sebagai Draft dan belum menjadi jurnal maupun memengaruhi tagihan.
2.  Draft dapat dilihat dan diubah, atau dibatalkan (tidak dihapus
    permanen).
3.  Bendahara menekan Posting. Muncul pop-up konfirmasi (misalnya
    "Yakin ingin memposting transaksi ini? Setelah diposting tidak
    dapat diubah langsung").
4.  Jika dikonfirmasi, status menjadi Diposting dan sistem langsung
    membuat Jurnal Umum (debit sama dengan kredit). Tagihan terkait
    (untuk SPP tunai) ikut diperbarui.
5.  Transaksi yang sudah diposting tidak dapat diubah langsung; koreksi
    dilakukan melalui Jurnal Pembalik (F16).

**Akun default menurut jenis transaksi** (perbaikan hasil demo, saat
ini default tidak sesuai). Saat jenis dipilih atau diganti, Akun Debit
dan Akun Kredit langsung terisi default dan terganti ulang sesuai jenis
baru. Keduanya tetap berupa dropdown yang dapat diganti, dan pilihan
dropdown disaring sesuai tipe akun:

| Jenis | Akun Debit (default) | Akun Kredit (default) |
|-------|----------------------|-----------------------|
| Pemasukan | Kas (tipe Aset; pilihan: akun Kas/Bank) | Akun Pendapatan (pilihan: tipe Pendapatan) |
| Pengeluaran | Akun Beban (pilihan: tipe Beban) | Kas (tipe Aset; pilihan: akun Kas/Bank) |
| Pembayaran SPP Tunai | Kas | Pendapatan SPP |

Label tetap "Akun Debit" dan "Akun Kredit" tanpa keterangan
tambahan. Akun yang Tidak Aktif tidak ditawarkan. Akun default yang
tepat mengikuti COA sekolah (lihat 6.3).

**Isian Pemasukan/Pengeluaran:** tanggal, keterangan, nominal, Akun
Debit, Akun Kredit, dan bukti pendukung (opsional).

**Isian Pembayaran SPP Tunai:**

1.  Pilih kelas.
2.  Pilih siswa dari kelas tersebut.
3.  Pilih tagihan yang masih memiliki sisa (satu tagihan per transaksi).
4.  Masukkan nominal pembayaran (tidak boleh melebihi sisa tagihan;
    pembayaran sebagian diperbolehkan).
5.  Akun terisi otomatis namun tetap dropdown yang dapat diganti.
6.  Simpan sebagai Draft, lalu Posting dengan konfirmasi seperti di
    atas.

Setiap transaksi memiliki nomor bukti unik, tanggal, nominal,
keterangan, status, dan pengguna pencatat.

### F10 --- Jurnal Umum dan Buku Besar

Dihasilkan dari transaksi berstatus Diposting. Tampilan harus rapi dan
mudah dibaca.

**Jurnal Umum**

Layout mengikuti contoh jurnal umum yang benar dari sekolah (contoh
akan dilampirkan dan menjadi acuan final; sampai tersedia dipakai
format baku berikut):

-   Kolom: Tanggal, Keterangan (nama akun dan uraian), Ref (kode
    akun), Debit, Kredit.
-   Setiap jurnal berupa satu blok: baris pertama berisi tanggal dan
    akun yang didebit; baris berikutnya akun yang dikredit dengan
    teks menjorok ke dalam; baris terakhir blok berisi uraian
    transaksi (huruf miring) dan nomor bukti.
-   Nominal format Rupiah rata kanan; debit dan kredit pada kolom
    masing-masing.
-   Total debit dan total kredit periode di bawah tabel beserta
    penanda seimbang.
-   Judul laporan memuat nama sekolah, "Jurnal Umum", dan periode.
-   Header tabel tetap, pagination, dan filter periode.

**Buku Besar**

-   Dipilih per akun (atau semua akun, dikelompokkan per akun).
-   Menampilkan saldo awal, baris transaksi (tanggal, no. bukti,
    keterangan, debit, kredit, saldo berjalan), total mutasi, dan
    saldo akhir.
-   Setiap baris tertaut ke jurnal sumber; filter periode dan akun.

Jurnal yang telah diposting tidak boleh diubah langsung tanpa
mekanisme koreksi yang disetujui.

### F11 --- Laporan

Laporan berasal dari transaksi Diposting dan memperhatikan status
tutup buku. Menu Laporan juga memuat fitur Tutup Buku (F12).

-   Filter hanya dua: Tahun Ajaran dan Bulan. Filter kelas, jenis, dan
    status tidak ada pada laporan.
-   Ringkasan Laporan Tagihan menampilkan angka sebenarnya (Rupiah),
    bukan kode (perbaikan hasil demo): Total Tagihan (jumlah nominal
    tagihan pada filter), Total Penerimaan (jumlah pembayaran
    terverifikasi/diposting pada filter), dan Total Sisa (Total Tagihan
    dikurangi Total Penerimaan).
-   Laporan Keuangan yang tampil di layar berdasarkan transaksi
    berstatus Diposting saja, dan datanya sama dengan PDF. Draft
    tidak dihitung.
-   Ekspor Excel (.xlsx) memuat data yang sama dengan tampilan laporan
    (transaksi Diposting); ekspor CSV tidak ada.
-   Laporan Keuangan dapat diunduh dalam format PDF.
-   Setiap ekspor atau unduhan tercatat pada Riwayat Aktivitas (F14).
-   Laporan pada akun Kepala Sekolah hanya dapat dilihat (tanpa
    ekspor, unduh, atau Tutup Buku) dan memakai format, filter, dan
    angka yang sama dengan Laporan Bendahara (lihat F17).

### F12 --- Tutup Buku

Fitur Tutup Buku berada di dalam menu Laporan (bukan menu terpisah).
Bendahara menutup buku pada akhir periode akuntansi.

1.  Pada menu Laporan, Bendahara memilih Tahun Ajaran dan Bulan, lalu
    membuka bagian Tutup Buku yang menampilkan ringkasan periode.
2.  Sistem memvalidasi: tidak ada transaksi Draft pada periode itu dan
    semua jurnal seimbang. Jika gagal, alasan ditampilkan dan tombol
    Tutup Buku nonaktif.
3.  Bendahara menekan Tutup Buku dan mengonfirmasi pada pop-up.
4.  Sistem mencatat keterangan tutup buku: waktu (tanggal dan jam) dan
    penanggung jawab (nama pengguna yang menutup), dan menampilkannya
    pada laporan.
5.  Periode ditandai Tertutup dan perubahan transaksi dibatasi.
6.  Laporan periode otomatis dikirim ke Kepala Sekolah untuk dilihat
    (tampil di dashboard dan menu Laporan Kepala Sekolah, lengkap
    dengan waktu dan penanggung jawab).

KEPUTUSAN SEMENTARA: Kepala Sekolah menerima dan melihat laporan,
tidak lagi menjadi syarat persetujuan tutup buku. Transaksi pada
periode tertutup hanya dapat dikoreksi melalui pembukaan kembali
periode atau penyesuaian yang disetujui.

### F13 --- RKAS

RKAS (Rencana Kegiatan dan Anggaran Sekolah) disusun untuk periode satu
tahun (mengikuti tahun ajaran) dan membutuhkan persetujuan Kepala
Sekolah. Fitur ini belum ada dan wajib dibuat: menu RKAS pada
Bendahara dan persetujuan Kepala Sekolah melalui menu Approval (F16 dan F17).

**Alur**

1.  Draf awal dibuat oleh AI berdasarkan laporan yang sudah tutup
    buku. Draf belum final.
2.  Bendahara dapat mengedit dan menambah butir RKAS selama berstatus
    Draft atau Ditolak.
3.  Bendahara mengajukan RKAS ke Kepala Sekolah (status Diajukan).
4.  Kepala Sekolah menelaah lalu menyetujui atau menolak.
5.  Jika disetujui, status RKAS pada akun Bendahara berubah menjadi
    Disetujui dan tidak dapat diedit.
6.  Jika ditolak, Kepala Sekolah wajib mengisi catatan alasan; catatan
    tampil di akun Bendahara, status Ditolak, dan dapat diperbaiki
    lalu diajukan ulang.

**Keterangan waktu dan penanggung jawab:** setiap RKAS mencatat
diajukan oleh/pada (nama Bendahara dan waktu), dan diputuskan oleh/pada
(nama Kepala Sekolah dan waktu), disertai catatan penolakan jika ada.

Status: Draft, Diajukan, Disetujui, Ditolak. Kepala Sekolah tidak
mengedit isi RKAS; Bendahara tidak dapat menyetujui RKAS. Setiap
pengajuan, persetujuan, penolakan, dan revisi tercatat pada riwayat dan
audit trail.

Draf AI bersifat pendukung dan tidak menggantikan keputusan Bendahara
atau Kepala Sekolah. Sebelum fitur draf AI tersedia, Bendahara menyusun
RKAS manual dan tidak boleh diklaim bahwa AI sudah tersedia.

### F14 --- Audit Trail

Sistem mencatat aktivitas penting pengguna untuk mendukung pengendalian
internal.

Aktivitas yang dicatat: - Login dan logout. - Ekspor dan unduh laporan (PDF dan Excel). - Pembuatan transaksi. -
Perubahan data penting (termasuk perubahan kelas dan status siswa). -
Koreksi transaksi. - Persetujuan dan
penolakan. - Penutupan buku. - Persetujuan RKAS.

Data audit trail tidak boleh diubah oleh pengguna biasa.

**Riwayat Aktivitas (Bendahara):** halaman yang menampilkan aktivitas
keuangan secara menyeluruh (tagihan, pembayaran, verifikasi,
transaksi, posting, koreksi, ekspor atau unduh laporan, tutup buku,
RKAS), bukan hanya penerimaan SPP. Kolom: waktu, pengguna, aktivitas,
dan keterangan, dengan pagination. Data bersumber dari audit trail.
Dashboard Bendahara menampilkan cuplikan terbarunya (F02).

### F15 --- Identitas Visual (Logo E-Skul)

Logo E-Skul (ikon buku terbuka dengan lingkaran berhuruf E, warna merah
#B5121B dan kuning #F2B31B) ditampilkan pada sidebar, halaman login,
kwitansi digital, kop laporan PDF, dan favicon. Berkas disimpan di
`public/images/logo-eskul.png` dan dipakai ulang dari satu lokasi.

Ketentuan tampilan: sidebar berwarna merah (`utama-700`), sehingga logo
berwarna merah harus ditempatkan pada wadah putih atau memakai varian
putih agar tetap terlihat. Placeholder huruf "E" kuning yang ada saat ini
dihapus.


### F16 --- Jurnal Pembalik

Jurnal Pembalik membatalkan pengaruh jurnal yang sudah diposting
(karena salah catat) tanpa mengubah atau menghapus jurnal aslinya.
Menu Jurnal Pembalik ada pada Bendahara; persetujuannya pada menu
Approval Kepala Sekolah (F17).

Alur:

1.  Bendahara membuka menu Jurnal Pembalik, menekan Buat, lalu memilih
    jurnal yang sudah diposting (pencarian berdasarkan no. bukti atau
    tanggal).
2.  Sistem menampilkan jurnal asal dan jurnal pembalik yang dibuat
    otomatis (akun yang sama, debit dan kredit dibalik, nominal sama).
3.  Bendahara mengisi tanggal pembalik (harus pada periode yang belum
    ditutup) dan alasan (wajib), lalu Simpan sebagai Draft.
4.  Draft dapat diubah (tanggal dan alasan) atau dibatalkan. Bendahara
    menekan Ajukan, dan pop-up konfirmasi muncul; status menjadi
    Diajukan.
5.  Kepala Sekolah meninjau di menu Approval: jurnal asal, jurnal
    pembalik, dan alasan, lalu Setujui (dengan konfirmasi) atau Tolak
    (catatan alasan wajib).
6.  Jika Disetujui, sistem otomatis memposting jurnal pembalik ke
    Jurnal Umum dan Buku Besar dengan penanda "Jurnal Pembalik" dan
    tautan ke jurnal asal. Jurnal asal ditandai "Telah dibalik".
7.  Jika Ditolak, kembali ke Bendahara dengan catatan; dapat diperbaiki
    lalu diajukan ulang, atau dibatalkan.
8.  Setelah dibalik, Bendahara membuat transaksi baru yang benar
    melalui Input Transaksi bila diperlukan.

Ketentuan:

-   Status: Draft, Diajukan, Disetujui, Ditolak, Dibatalkan.
-   Satu jurnal hanya dapat dibalik satu kali, dan jurnal pembalik
    tidak dapat dibalik lagi.
-   Jurnal pembalik harus seimbang; jurnal asal tidak diubah atau
    dihapus.
-   Jika jurnal asal berasal dari pembayaran SPP, status dan sisa
    tagihan dihitung ulang setelah jurnal pembalik diposting
    (KEPUTUSAN SEMENTARA).
-   Daftar memuat: no. jurnal pembalik, tanggal, jurnal asal, alasan,
    status, diajukan oleh/pada, dan diputuskan oleh/pada.
-   Seluruh langkah tercatat pada audit trail dan Riwayat Aktivitas.
-   KEPUTUSAN SEMENTARA: Jurnal Pembalik menggantikan mekanisme
    Koreksi Transaksi yang sudah ada (lihat 6.3).

### F17 --- Menu Kepala Sekolah dan Approval

Menu Kepala Sekolah hanya tiga: **Dashboard**, **Approval**, dan
**Laporan**. Menu Penerimaan, Tunggakan, dan Statistik dihapus
(menu, halaman, dan route; akses lewat URL langsung ditolak).

**Approval**

-   Dua tab: RKAS dan Jurnal Pembalik, masing-masing dengan jumlah
    yang menunggu.
-   Kepala Sekolah dapat membuka detail, lalu Setujui (dengan
    konfirmasi) atau Tolak (catatan alasan wajib).
-   Riwayat persetujuan: waktu, penanggung jawab, keputusan, dan
    catatan.
-   Kepala Sekolah tidak mengedit isi RKAS maupun jurnal pembalik.
-   Tab RKAS aktif setelah fitur RKAS tersedia (F13).

**Laporan**

-   Hanya dapat dilihat: tidak ada ekspor, unduh, atau Tutup Buku.
-   Format, filter (Tahun Ajaran dan Bulan), dan angka sama dengan
    Laporan Bendahara (F11): komponen tampilan yang sama dalam mode
    baca saja, hanya transaksi Diposting.
-   Memuat laporan tutup buku yang dikirim Bendahara, lengkap dengan
    waktu dan penanggung jawab.

------------------------------------------------------------------------

## 2.2 Roles dan Permissions

Keterangan: - M = Mengelola. - L = Melihat. - S = Menyetujui. - --- =
Tidak memiliki akses.

| Fitur | Orang Tua | Bendahara | Admin | Kepala Sekolah |
|-------|-----------|-----------|-------|----------------|
| Mendaftar akun mandiri | M | --- | --- | --- |
| Login dan logout | M | M | M | M |
| Dashboard | L | L | L | L |
| Melihat tagihan SPP | L | L | --- | --- |
| Membayar tagihan (transfer/QRIS + bukti) | M | --- | --- | --- |
| Preview, cetak, dan unduh kwitansi/riwayat | M | L | --- | --- |
| Melihat riwayat pembayaran | L | L | --- | --- |
| Mengelola data siswa (tanpa hapus, termasuk impor) | --- | --- | M | --- |
| Melihat data siswa dan kategori | --- | L | L | --- |
| Mengelola data kelas (tanpa hapus) | --- | --- | M | --- |
| Mengelola data wali (termasuk impor) | --- | --- | M | --- |
| Kenaikan kelas | --- | --- | M | --- |
| Mengelola tarif SPP (tanpa hapus) | --- | --- | M | --- |
| Mengelola tahun ajaran | --- | --- | M | --- |
| Mengelola COA | --- | --- | M | --- |
| Mengatur rekening dan QRIS sekolah | --- | --- | M | --- |
| Menerbitkan tagihan SPP (satu siswa dan massal) | --- | M | --- | --- |
| Mencatat transaksi (draft) dan memposting | --- | M | --- | --- |
| Memverifikasi pembayaran | --- | M | --- | --- |
| Melihat jurnal umum dan buku besar | --- | L | --- | --- |
| Membuat dan mengajukan jurnal pembalik | --- | M | --- | --- |
| Menyetujui atau menolak jurnal pembalik | --- | --- | --- | S |
| Melihat laporan keuangan | --- | M | --- | L |
| Ekspor dan unduh laporan | --- | M | --- | --- |
| Melakukan tutup buku (menu Laporan) | --- | M | --- | --- |
| Menerima laporan tutup buku | --- | L | --- | L |
| Melihat Riwayat Aktivitas | --- | L | --- | --- |
| Menyusun, mengedit, dan mengajukan RKAS | --- | M | --- | --- |
| Menyetujui atau menolak RKAS | --- | --- | --- | S |
| Menu Approval | --- | --- | --- | M |

Catatan: - Pembayaran SPP tunai dicatat melalui Input Transaksi. -
Koreksi transaksi dilakukan melalui Jurnal Pembalik. - Orang
Tua/Wali hanya dapat mengakses data siswa yang terhubung dengan
akunnya. - Admin tidak dapat mencatat transaksi keuangan. - Kepala
Sekolah hanya memiliki menu Dashboard, Approval, dan Laporan (hanya
lihat); tidak ada pencatatan transaksi. - Setiap tindakan sensitif
harus divalidasi kembali oleh backend.

## 2.3 Workflow Utama

### A. Workflow Pembayaran SPP

1.  Admin mengelola data siswa (kelas, tahun masuk, kategori), tahun
    ajaran, tarif, serta rekening/QRIS sekolah.
2.  Bendahara menerbitkan tagihan (satu atau lebih jenis, per kategori
    siswa).
3.  Orang Tua/Wali mendaftar, lalu login dan membuka menu Tagihan.
4.  Pembayaran non-tunai: pada menu Tagihan Orang Tua menekan Aksi
    Bayar, memilih metode (Transfer/QRIS), melihat pop-up rekening atau
    QRIS, mengunggah bukti, lalu Simpan; pembayaran terkirim ke
    Bendahara.
5.  Bendahara memverifikasi (preview bukti) dan menyetujui atau menolak.
6.  Pembayaran tunai: Orang Tua membayar ke Bendahara. Bendahara
    membuka Input Transaksi, memilih kelas, siswa, tagihan, dan
    nominal, menyimpan Draft, lalu Posting.
7.  Status tagihan diperbarui dan kwitansi terbit.
8.  Data pembayaran menjadi dasar pencatatan transaksi dan jurnal.

### B. Workflow Pencatatan dan Pelaporan Keuangan

1.  Bendahara mengisi Input Transaksi (pemasukan, pengeluaran, atau SPP
    tunai) dan menyimpannya sebagai Draft.
2.  Sistem memvalidasi data.
3.  Bendahara menekan Posting dan mengonfirmasi pada pop-up.
4.  Sistem membuat Jurnal Umum dan memperbarui Buku Besar secara
    otomatis.
5.  Sistem memperbarui laporan (filter Tahun Ajaran dan Bulan).
6.  Bendahara memeriksa laporan; Kepala Sekolah dapat melihatnya.

### C. Workflow Koreksi Transaksi (Jurnal Pembalik)

1.  Bendahara membuat Jurnal Pembalik dari jurnal yang sudah diposting,
    mengisi tanggal dan alasan, lalu menyimpan Draft.
2.  Bendahara mengajukan ke Kepala Sekolah.
3.  Kepala Sekolah memeriksa pada menu Approval.
4.  Jika disetujui, sistem memposting jurnal pembalik dan menandai
    jurnal asal "Telah dibalik".
5.  Jika ditolak (dengan catatan), kembali ke Bendahara untuk diperbaiki
    atau dibatalkan.
6.  Sistem mencatat seluruh langkah pada audit trail.

### D. Workflow Tutup Buku (dari menu Laporan)

1.  Bendahara memeriksa transaksi pada periode berjalan (tidak ada
    Draft).
2.  Sistem memvalidasi kelengkapan transaksi dan keseimbangan jurnal.
3.  Bendahara menekan Tutup Buku dan mengonfirmasi.
4.  Sistem mencatat waktu dan penanggung jawab penutupan.
5.  Sistem menutup periode dan mencegah perubahan langsung.
6.  Laporan periode dikirim ke Kepala Sekolah untuk dilihat.

### E. Workflow RKAS

1.  Sistem/AI menyiapkan draf RKAS satu tahun berdasarkan laporan yang
    sudah tutup buku (setelah fitur draf AI tersedia; sebelumnya
    Bendahara menyusun sendiri).
2.  Bendahara mengedit dan menambah butir draf.
3.  Sistem memeriksa kelengkapan data dan validitas anggaran.
4.  Bendahara mengajukan RKAS ke Kepala Sekolah (waktu dan pengaju
    tercatat).
5.  Kepala Sekolah menelaah RKAS.
6.  Jika disetujui, status RKAS di Bendahara menjadi Disetujui,
    tercatat waktu dan penanggung jawab, dan tidak dapat diedit.
7.  Jika ditolak, Kepala Sekolah mengisi catatan alasan; RKAS kembali
    ke Bendahara dengan status Ditolak untuk diperbaiki dan diajukan
    ulang (kembali ke langkah 2).
8.  Sistem mencatat riwayat setiap langkah.


------------------------------------------------------------------------

# 3. TECHNICAL REQUIREMENTS

## 3.1 Technical Stack

  Komponen            Teknologi
  ------------------- -------------------------------------------
  Backend Framework   Laravel 12
  Bahasa Backend      PHP 8.2
  Database            MySQL / MariaDB 10.4+
  Database Engine     InnoDB
  Frontend            Livewire 4 + Blade
  Styling             Tailwind CSS (Play CDN saat development; build Vite untuk produksi)
  Version Control     Git
  AI Coding Agent     Kiro (mode Supervised)
  Testing             PHPUnit / Pest sesuai struktur repository
  Deployment          Web server dengan dukungan PHP dan MySQL

Teknologi yang digunakan harus mengikuti struktur repository yang sudah
ada. Jika project memiliki konfigurasi atau library yang berbeda, AI
coding agent wajib mengidentifikasi dan mengonfirmasi sebelum melakukan
perubahan.

## 3.2 Database

Database menggunakan MySQL dengan engine InnoDB dan encoding utf8mb4.

Entitas utama yang digunakan mengikuti ERD dan Class Diagram: - users -
siswa - tahun_ajaran - tarif - tagihan_spp - pembayaran - transaksi -
coa - jurnal - laporan_keuangan - rkas - rkas_laporan

Relasi utama: - Satu akun orang tua dapat terhubung dengan data siswa
sesuai ketentuan sistem. - Satu siswa memiliki tagihan SPP berdasarkan
periode dan tahun ajaran. - Satu tagihan dapat memiliki satu atau lebih
pembayaran sesuai kebutuhan pembayaran bertahap. - Pembayaran dapat
menghasilkan transaksi keuangan. - Transaksi menghasilkan jurnal
berdasarkan COA. - Laporan keuangan dapat dihasilkan dari kumpulan
transaksi dan jurnal. - RKAS berhubungan dengan tahun ajaran dan laporan
keuangan.

Dampak revisi v1.1 pada ERD (perlu konfirmasi sebelum diterapkan, sesuai
aturan 7.6): kolom tahun masuk pada siswa; kolom tahun masuk pada tarif
sebagai pengganti kelas atau kategori siswa; nilai status siswa dan tarif
disederhanakan menjadi Aktif dan Tidak Aktif; dan, jika disetujui,
riwayat perubahan kelas siswa.

Dampak revisi v1.4 pada ERD (perlu konfirmasi sebelum diterapkan):
kolom kategori siswa (`reguler`/`beasiswa`) pada siswa; tabel
permintaan penautan wali-siswa dari pendaftaran (status menunggu
verifikasi); siswa, kelas, dan tarif tidak dihapus (cukup status aktif/tidak aktif);
status transaksi
`draft`, `posted`, `dibatalkan`; kolom waktu dan penanggung jawab pada
penutupan buku; kolom diajukan/diputuskan oleh dan pada, serta catatan
penolakan pada RKAS; pengaturan rekening dan QRIS sekolah; jurnal
pembalik (jurnal asal, status, alasan, diajukan/diputuskan oleh dan
pada, catatan penolakan).

Struktur tabel dan nama kolom harus mengikuti ERD serta skema database
yang sudah tersedia. Nama tabel aktual berbahasa Inggris; pemetaannya ada
di bagian 6.4. Perubahan struktur database hanya dilakukan jika
diperlukan dan telah dikonfirmasi.

## 3.3 Authentication

Sistem menggunakan autentikasi berbasis session Laravel.

Ketentuan: - Pendaftaran mandiri hanya untuk Orang Tua/Wali dan dibatasi frekuensinya. Pengguna wajib login sebelum mengakses fitur internal. -
Password disimpan menggunakan hashing yang aman. - Sistem menggunakan
middleware autentikasi. - Sistem menerapkan authorization berdasarkan
peran. - Pengguna yang tidak berwenang tidak dapat mengakses fitur
melalui URL langsung. - Sistem menyediakan mekanisme logout. - Sistem
menerapkan proteksi CSRF pada form.

## 3.4 Authorization

Authorization dilakukan melalui Laravel Policy, Gate, atau mekanisme
otorisasi yang telah digunakan repository.

Aturan utama: - Orang Tua hanya dapat mengakses data siswa yang
terhubung dengan akun miliknya. - Bendahara hanya dapat menjalankan
fungsi operasional keuangan. - Admin hanya dapat menjalankan fungsi
administrasi data induk. - Kepala Sekolah hanya dapat menjalankan fungsi
pelaporan dan persetujuan. - Setiap operasi perubahan data harus
memeriksa hak akses pada backend. - Hak akses tidak boleh hanya
mengandalkan penyembunyian tombol di frontend.

## 3.5 Storage

Penyimpanan file digunakan untuk: - Kwitansi digital. - Arsip laporan
keuangan. - Dokumen pendukung transaksi. - Dokumen RKAS. - Bukti pembayaran (dipratinjau, tanpa unduh oleh Bendahara) dan gambar QRIS sekolah.

Ketentuan: - File disimpan menggunakan Laravel Storage. - File sensitif
disimpan pada private storage. - File hanya dapat diakses oleh pengguna
yang berwenang. - Nama file disimpan secara aman dan tidak menggunakan
input pengguna secara langsung. - Sistem memvalidasi tipe dan ukuran
file. - File tidak boleh diakses melalui URL publik tanpa otorisasi.

## 3.6 Deployment

Aplikasi dirancang untuk berjalan pada lingkungan server yang mendukung
Laravel 12 dan MySQL/MariaDB.

Kebutuhan deployment: - PHP 8.2 dengan ekstensi yang diperlukan
Laravel. - MySQL. - Web server yang mendukung Laravel. - Konfigurasi
environment menggunakan file .env. - Database migration dan seeder. -
Penyimpanan file. - Konfigurasi cache dan session. - HTTPS pada
lingkungan produksi. - Backup database dan file. - Pemisahan lingkungan
development dan production.

## 3.7 Business Rules

1.  Pengguna wajib login; hanya Orang Tua/Wali yang dapat mendaftar
    mandiri.
2.  Pengguna hanya dapat mengakses fitur sesuai perannya.
3.  Orang Tua/Wali hanya dapat melihat data siswa yang terhubung dan
    terverifikasi pada akunnya.
4.  Data siswa wajib memiliki NIS yang unik (juga saat impor).
5.  Data siswa, data kelas, dan tarif tidak dapat dihapus; hanya
    diubah atau dinonaktifkan.
6.  Kategori siswa bernilai Reguler atau Beasiswa (default Reguler).
7.  Setiap tagihan harus terhubung dengan siswa, tahun ajaran, tarif,
    jenis pembayaran, dan periode. Satu pembuatan tagihan dapat
    mencakup lebih dari satu jenis pembayaran.
8.  Nominal tagihan harus lebih besar dari nol.
9.  Nominal pembayaran harus lebih besar dari nol dan tidak boleh
    melebihi sisa tagihan.
10. Status tagihan: belum bayar, sebagian, lunas.
11. Tagihan lunas setelah pembayaran valid memenuhi nominal tagihan.
12. Pembayaran transfer dan QRIS (dengan bukti) hanya sah setelah
    diverifikasi Bendahara. Payment gateway otomatis hanya aktif atas
    persetujuan sekolah.
13. Bukti pembayaran hanya dapat dipratinjau oleh Bendahara.
14. Transaksi harus memiliki tanggal, nominal, keterangan, dan pencatat;
    nomor bukti unik.
15. Transaksi tersimpan sebagai Draft; jurnal dan perubahan status
    tagihan baru terjadi saat Diposting, setelah konfirmasi.
16. Transaksi terposting tidak dapat dihapus atau diubah langsung;
    koreksi dilakukan melalui Jurnal Pembalik yang memerlukan alasan,
    riwayat, dan persetujuan Kepala Sekolah.
17. Jurnal harus seimbang (total debit sama dengan total kredit).
18. Transaksi pada periode tertutup tidak dapat diubah langsung.
19. Tutup buku hanya setelah validasi, tanpa transaksi Draft, dan
    mencatat waktu serta penanggung jawab; laporannya dikirim ke
    Kepala Sekolah.
20. Draf RKAS dari AI hanya berdasarkan laporan yang sudah tutup buku.
    RKAS diajukan Bendahara dan disetujui/ditolak Kepala Sekolah dengan
    waktu dan penanggung jawab tercatat; penolakan wajib disertai
    catatan. RKAS Diajukan atau Disetujui tidak dapat diedit.
21. Pembayaran SPP tunai dicatat melalui Input Transaksi: pilih kelas,
    siswa, tagihan, lalu nominal (boleh sebagian, tidak melebihi sisa);
    akun terisi otomatis namun dapat diganti; satu tagihan per
    transaksi.
22. Tarif SPP ditentukan berdasarkan tahun ajaran dan tahun masuk.
23. Status siswa, kelas, tarif, dan akun COA ditampilkan sebagai Aktif
    atau Tidak Aktif.
24. Semua persetujuan dan perubahan penting tercatat dalam audit trail.
25. Angka ringkasan pada dashboard dan laporan harus berupa nilai
    sebenarnya dalam Rupiah, bukan kode atau placeholder.
26. Laporan keuangan (layar, PDF, dan Excel) hanya memuat transaksi
    berstatus Diposting.
27. Akun debit dan kredit pada Input Transaksi terisi default sesuai
    jenis transaksi dan dapat diganti dari dropdown yang disaring sesuai
    tipe akun.
28. Orang Tua/Wali dapat mengakses preview, cetak, dan unduh kwitansi
    pembayaran siswanya sendiri, dan tidak dapat mengakses milik siswa
    lain.
29. Ekspor atau unduh laporan dan seluruh aktivitas keuangan tercatat
    pada Riwayat Aktivitas.
30. Jurnal Pembalik hanya dibuat dari jurnal berstatus Diposting,
    maksimal satu kali per jurnal, dengan alasan wajib, dan baru
    diposting setelah disetujui Kepala Sekolah.
31. Menu Kepala Sekolah hanya Dashboard, Approval, dan Laporan;
    Laporan Kepala Sekolah hanya dapat dilihat.

## 3.8 AI Agent Rules

AI coding agent yang digunakan adalah Kiro. Aturan ini disalin ke
`.kiro/steering/` agar selalu dibaca agen pada setiap sesi.

AI agent wajib mengikuti aturan: - Mengikuti arsitektur project yang
sudah ada. - Tidak membuat ulang aplikasi dari awal tanpa persetujuan. -
Tidak mengubah file yang tidak relevan. - Menggunakan migration untuk
perubahan database. - Menggunakan validation untuk input. - Menggunakan
authorization untuk akses. - Menulis test untuk perilaku penting. -
Tidak menghapus data atau mengubah database produksi. - Tidak mengubah
struktur ERD atau Class Diagram tanpa persetujuan. - Tidak mengasumsikan
integrasi pembayaran atau AI telah tersedia. - Tidak mengubah file
sebelum melakukan inspeksi dan mengajukan rencana implementasi.

------------------------------------------------------------------------

# 4. QUALITY REQUIREMENTS

## 4.1 Validation

Validasi harus dilakukan pada backend menggunakan Laravel Validation.

Ketentuan: - Field wajib tidak boleh kosong. - Nominal transaksi dan
pembayaran harus numerik dan lebih besar dari nol. - Tanggal harus
valid. - NIS dan nomor bukti transaksi harus unik. - Status harus sesuai
daftar nilai yang diperbolehkan. - Relasi siswa, tagihan, pembayaran,
transaksi, dan COA harus valid. - File yang diunggah harus memenuhi
ketentuan tipe dan ukuran. - Data transaksi harus tervalidasi sebelum
diposting. - Data RKAS harus tervalidasi sebelum diajukan. - Validasi
harus tetap berjalan meskipun request dikirim tanpa melalui tampilan
frontend.

## 4.2 Testing

Pengujian dilakukan untuk memastikan fungsi dan kontrol sistem berjalan
sesuai kebutuhan.

### Unit Testing

Menguji: - Perhitungan nominal tagihan. - Perhitungan sisa pembayaran. -
Perubahan status tagihan. - Perhitungan jurnal. - Validasi keseimbangan
debit dan kredit. - Perhitungan saldo akun.

### Feature Testing

Menguji: - Login dan logout. - Pengelolaan data siswa (tanpa hapus) dan impor; pendaftaran Orang Tua; draft dan posting transaksi. - CRUD tarif. -
Penerbitan tagihan. - Pembayaran SPP. - Pencatatan transaksi. - Koreksi
transaksi. - Persetujuan transaksi. - Penutupan buku. - Penyusunan dan
persetujuan RKAS.

### Authorization Testing

Menguji: - Orang Tua tidak dapat melihat data siswa lain. - Admin tidak
dapat mencatat transaksi. - Bendahara tidak dapat menyetujui koreksi
transaksi sendiri. - Kepala Sekolah tidak dapat mengubah transaksi yang
telah diposting. - Pengguna tidak dapat mengakses halaman tanpa login.

### Integration Testing

Menguji: - Hubungan tagihan dengan pembayaran. - Hubungan pembayaran
dengan transaksi. - Hubungan transaksi dengan jurnal. - Hubungan jurnal
dengan laporan keuangan. - Hubungan RKAS dengan tahun ajaran dan
laporan.

### User Acceptance Testing (UAT)

Pengujian dilakukan bersama perwakilan pengguna untuk memastikan
aplikasi sesuai dengan proses bisnis sekolah.

## 4.3 Security

Sistem harus menerapkan: - Password hashing. - Proteksi CSRF. - Proteksi
SQL Injection melalui mekanisme query Laravel. - Proteksi XSS melalui
escaping output. - Middleware authentication. - Authorization pada
setiap operasi sensitif. - Validasi input backend. - Pembatasan akses
file. - Audit trail. - Pengamanan session. - HTTPS pada lingkungan
produksi. - Backup database dan file secara berkala.

## 4.4 Performance

-   Halaman utama harus dapat dimuat secara wajar pada jaringan sekolah.
-   Query database harus menggunakan relasi dan indeks yang sesuai.
-   Sistem menggunakan pagination untuk data dalam jumlah besar.
-   Sistem menghindari query berulang yang tidak diperlukan.
-   Proses laporan harus menggunakan data yang telah tersimpan dan
    tervalidasi.

## 4.5 Usability

-   Tampilan menggunakan Bahasa Indonesia.
-   Antarmuka mudah dipahami oleh pengguna nonteknis.
-   Dashboard disesuaikan dengan peran pengguna.
-   Jenis huruf dashboard sama dengan jenis huruf sidebar.
-   Form memiliki label dan pesan validasi yang jelas.
-   Status pembayaran dan persetujuan ditampilkan secara konsisten.
-   Sistem menyediakan konfirmasi sebelum tindakan yang berdampak pada
    data keuangan.
-   Tampilan responsif untuk desktop, tablet, dan ponsel.

------------------------------------------------------------------------

# 5. ACCEPTANCE CRITERIA

Aplikasi dinyatakan memenuhi kebutuhan apabila:

1.  Pengguna dapat login dan hanya mengakses fitur sesuai perannya.
2.  Halaman login tanpa akun demo dan password dapat ditampilkan/
    disembunyikan.
3.  Orang Tua/Wali dapat mendaftar dengan nama, nomor telepon, dan satu
    atau lebih siswa dengan rekomendasi nama.
4.  Data siswa dan kelas tidak memiliki tombol hapus.
5.  Admin dapat mengimpor data siswa dan wali dari Excel dengan
    laporan baris bermasalah.
6.  Kenaikan kelas: siswa kelas XII default "Tidak melanjutkan
    (lulus/pindah)".
7.  Kategori siswa (Reguler/Beasiswa) tampil di data siswa Admin dan
    Bendahara.
8.  Buat Tagihan: jenis pembayaran berupa checkbox, contoh periode
    "Juli 2026", dan checkbox siswa aktif Beasiswa/Reguler.
9.  Input Transaksi bebas error: pemasukan, pengeluaran, dan SPP tunai
    (kelas, siswa, nominal, akun otomatis dapat diganti) tersimpan
    sebagai Draft.
10. Posting menampilkan pop-up konfirmasi dan langsung membuat Jurnal
    Umum.
11. Verifikasi transfer dapat dipratinjau tanpa fitur unduh.
12. Jurnal Umum dan Buku Besar tampil rapi sesuai F10.
13. Laporan hanya berfilter Tahun Ajaran dan Bulan; laporan tagihan
    diekspor Excel.
14. Tutup buku mencatat waktu dan penanggung jawab, dan laporan
    terkirim ke Kepala Sekolah.
15. RKAS: draf dari laporan tutup buku dapat diedit Bendahara, diajukan,
    disetujui/ditolak Kepala Sekolah dengan waktu, penanggung jawab,
    dan catatan penolakan; status terbarui di Bendahara.
16. Orang Tua: menu Tagihan memuat rincian dan pembayaran; pop-up
    transfer (bank, rekening, nominal) dan QRIS dengan unggah bukti
    terkirim ke Bendahara.
17. Riwayat pembayaran Orang Tua dapat dipratinjau, diunduh, dan
    dicetak.
18. Pengujian fungsi utama dan authorization berhasil; tindakan penting
    tercatat di audit trail.
19. Tarif tidak memiliki tombol atau aksi hapus.
20. Saat mendaftar, nama anak muncul pada daftar rekomendasi, dapat
    dipilih, dan pendaftaran dapat diselesaikan.
21. Menu Tagihan Orang Tua memiliki kolom Aksi (Lihat dan Bayar) dan
    alur Bayar berjalan sampai pembayaran terkirim ke Bendahara.
22. Dashboard Orang Tua menampilkan angka Total Tagihan, Total
    Terbayar, dan Tunggakan.
23. Orang Tua dapat preview, cetak, dan unduh kwitansi dari riwayat
    tanpa error Forbidden.
24. Generate tagihan massal memiliki checkbox terpisah untuk siswa aktif
    Beasiswa dan siswa aktif Reguler.
25. Input Transaksi mengisi akun debit dan kredit default sesuai jenis
    Pemasukan atau Pengeluaran.
26. Jurnal Umum sesuai contoh jurnal sekolah.
27. Ringkasan Laporan (Total Tagihan, Total Penerimaan, Total Sisa)
    menampilkan angka.
28. Laporan keuangan di layar, PDF, dan Excel memuat transaksi
    Diposting saja dan datanya sama.
29. Dashboard Bendahara menampilkan Riwayat Aktivitas menyeluruh
    (termasuk ekspor) dengan tautan ke halamannya.
30. Tutup Buku tersedia di menu Laporan dengan waktu dan penanggung
    jawab, dan laporan terkirim ke Kepala Sekolah.
31. RKAS tersedia pada Bendahara dan Kepala Sekolah sesuai F13.
32. Menu Jurnal Pembalik tersedia pada Bendahara; alur Draft, Ajukan,
    persetujuan Kepala Sekolah, dan posting otomatis berjalan sesuai
    F16.
33. Menu Kepala Sekolah hanya Dashboard, Approval, dan Laporan; menu
    Penerimaan, Tunggakan, dan Statistik sudah tidak ada dan route-nya
    tidak dapat diakses.
34. Menu Approval memuat tab RKAS dan Jurnal Pembalik beserta riwayat
    persetujuan.
35. Laporan Kepala Sekolah hanya dapat dilihat dengan format dan angka
    sama seperti Laporan Bendahara.


------------------------------------------------------------------------

# 6. IMPLEMENTATION PLAN FOR KIRO

## 6.1 Tahap Implementasi

Implementasi dilakukan secara bertahap agar tidak mengganggu struktur
project yang sudah tersedia.

### Tahap 1 --- Repository Inspection

-   Memeriksa struktur direktori.
-   Mengidentifikasi arsitektur aplikasi.
-   Mengidentifikasi sistem autentikasi.
-   Mengidentifikasi coding conventions.
-   Memeriksa model dan struktur database.
-   Memeriksa migration.
-   Memeriksa Livewire components.
-   Memeriksa Blade views.
-   Memeriksa test yang tersedia.

### Tahap 2 --- Implementation Planning

-   Membandingkan kebutuhan PRD dengan kondisi repository.
-   Mengidentifikasi fitur yang sudah tersedia.
-   Mengidentifikasi fitur yang belum tersedia.
-   Menentukan file yang perlu diubah.
-   Menentukan migration yang diperlukan.
-   Menentukan risiko dan asumsi.
-   Mengajukan rencana implementasi untuk mendapatkan persetujuan.

### Tahap 3 --- Development

Urutan implementasi:

1.  Migration.
2.  Model dan relasi.
3.  Policy dan authorization.
4.  Validation.
5.  Backend logic.
6.  Livewire components.
7.  Blade UI.
8.  Testing.

### Tahap 4 --- Verification

-   Menjalankan test.
-   Memeriksa error.
-   Memeriksa authorization.
-   Memeriksa konsistensi database.
-   Memastikan file yang tidak relevan tidak berubah.
-   Menyampaikan ringkasan implementasi.

## 6.2 Risiko dan Asumsi

  -----------------------------------------------------------------------
  Risiko/Asumsi                       Penanganan
  ----------------------------------- -----------------------------------
  Repository belum memiliki struktur  Lakukan inspeksi sebelum membuat
  yang sesuai PRD                     perubahan.

  Nama tabel atau kolom berbeda dari  Gunakan struktur aktual dan
  ERD                                 konfirmasi perubahan yang
                                      diperlukan.

  Payment gateway (QRIS/Virtual       Jangan diaktifkan sebelum ada
  Account) belum disetujui sekolah    persetujuan sekolah dan kredensial
  atau belum tersedia                 resmi. Gunakan interface atau
                                      simulasi terpisah dan jangan
                                      mengklaim telah terintegrasi.

  Format laporan keuangan belum       Gunakan struktur laporan yang
  ditentukan                          disepakati sekolah.

  Aturan kenaikan kelas belum final   Konfirmasi alur pembaruan kelas
                                      sebelum implementasi.

  Data siswa dan tarif belum tersedia Gunakan data uji yang tidak
                                      mengandung data pribadi nyata.

  Mekanisme pembukaan kembali periode Jangan mengizinkan perubahan
  belum ditentukan                    periode tertutup sebelum aturan
                                      disetujui.

  Rekomendasi AI belum memiliki       Implementasikan sebagai fitur
  sumber data                         terpisah setelah kebutuhan dan
                                      sumber data disepakati.
  -----------------------------------------------------------------------

## 6.3 Pertanyaan Terbuka (perlu konfirmasi sekolah/dosen)

1.  TERJAWAB: RKAS per satu tahun (mengikuti tahun ajaran); `academic_years`
    di kode per semester sehingga RKAS mengacu tahun ajaran (misalnya
    2026/2027).
2.  TERJAWAB: tidak ada verifikator RKAS terpisah; Kepala Sekolah
    menyetujui/menolak, penolakan kembali ke Bendahara.
3.  TERJAWAB: 4 role (Admin, Bendahara, Kepala Sekolah, Orang Tua/Wali);
    nilai role tersimpan `wali` dipertahankan.
4.  TERJAWAB: pustaka PDF (dompdf) disetujui.
5.  KEPUTUSAN SEMENTARA: pendaftaran Orang Tua membuat permintaan
    penautan yang dikonfirmasi Admin. Apakah perlu verifikasi Admin,
    atau tautan otomatis berdasarkan nama/NIS?
6.  KEPUTUSAN SEMENTARA: QRIS yang ditampilkan adalah QRIS statis sekolah
    dengan verifikasi manual lewat bukti. Apakah sekolah sudah memiliki
    QRIS dan rekening resmi? Payment gateway tetap menunggu persetujuan.
7.  KEPUTUSAN SEMENTARA: SPP tunai boleh sebagian (nominal diinput
    manual, tidak melebihi sisa), satu tagihan per transaksi.
8.  KEPUTUSAN SEMENTARA: Kepala Sekolah hanya menerima dan melihat
    laporan tutup buku, tanpa persetujuan. Apakah persetujuan tetap
    diperlukan?
9.  Perlakuan tagihan siswa Beasiswa: apakah tarif tetap, diskon, atau
    gratis (nominal nol tidak diizinkan oleh aturan nominal > 0)?
10. KEPUTUSAN SEMENTARA: impor siswa melewati NIS duplikat; impor wali
    tidak membuat akun dan dicocokkan lewat nomor telepon. Pustaka
    Excel (misalnya Laravel Excel/PhpSpreadsheet) perlu disetujui.
11. Riwayat pembayaran: "preview, cetak, dan print" diartikan preview,
    unduh PDF, dan cetak. Konfirmasi.
12. Status tagihan di kode ada empat (`unpaid`, `partial`, `paid`,
    `overdue`); usulan `overdue` sebagai label turunan.
13. Nilai status siswa: kode `aktif`, `nonaktif`, `lulus`; usulan
    tersimpan `aktif` dan `tidak_aktif`.
14. Logo: berkas adalah logo E-Skul; apakah lambang sekolah juga
    ditampilkan di kop laporan dan kwitansi?
15. Draf RKAS dari AI: sumber data adalah laporan tutup buku. Apakah
    memakai layanan AI eksternal (kunci API dan persetujuan sekolah)
    atau perhitungan berbasis aturan lebih dulu? Usulan: 5a manual
    lengkap, 5b draf otomatis berbasis laporan, AI menyusul.

16. KEPUTUSAN SEMENTARA: Tunggakan = sisa tagihan belum lunas yang sudah
    melewati jatuh tempo. Apakah tunggakan dihitung seperti itu, atau
    seluruh sisa tagihan belum lunas?
17. Akun default Input Transaksi: akun Kas, Pendapatan, dan Beban mana
    pada COA sekolah yang menjadi default (usulan: Kas, Pendapatan
    Lain-lain untuk Pemasukan, akun Beban pertama untuk Pengeluaran)?
18. Contoh jurnal umum yang benar akan dilampirkan pengguna; layout F10
    disesuaikan dengan contoh itu.
19. Ikon hapus masih ada pada Data Wali, Tahun Ajaran, dan Jenis
    Pembayaran; apakah juga dihapus seperti siswa, kelas, dan tarif?
20. Penamaan RKAS: PRD memakai "Rencana Kegiatan dan Anggaran Sekolah"
    (istilah resmi). Konfirmasi bila sekolah memakai istilah lain.

21. KEPUTUSAN SEMENTARA: Jurnal Pembalik menggantikan mekanisme Koreksi
    Transaksi yang sudah ada (halaman dan alur persetujuan koreksi
    dialihkan ke Jurnal Pembalik). Apakah koreksi lama dipertahankan
    terpisah?
22. KEPUTUSAN SEMENTARA: Laporan Kepala Sekolah tanpa ekspor atau unduh
    (hanya lihat). Konfirmasi.
23. Jika jurnal asal berasal dari pembayaran SPP, apakah tagihan kembali
    ke status sebelum dibayar setelah dibalik (usulan: ya, dihitung
    ulang)?

## 6.4 Kondisi Repositori dan Keputusan Implementasi (hasil audit `Eskul.zip`)

### Kondisi aktual

1.  Stack: Laravel 12, PHP 8.2, Livewire 4, Tailwind Play CDN, Chart.js.
    Seluruh halaman adalah komponen Livewire (`app/Livewire/*`).
2.  Role yang ada: `bendahara`, `wali`, `kepala_sekolah`. Role `admin`
    belum ada. Bendahara saat ini mengelola data induk.
3.  Fitur yang sudah ada: login dan RBAC, data siswa, kelas, wali, tahun
    ajaran, jenis pembayaran, tarif, tagihan (tunggal dan massal),
    pembayaran tunai (otomatis terverifikasi), transfer dengan unggah
    bukti, verifikasi transfer, kwitansi cetak, laporan dengan ekspor CSV,
    dashboard per peran, dan audit log.
4.  Fitur yang belum ada: role Admin, COA, Input Transaksi, jurnal umum,
    buku besar, koreksi transaksi, tutup buku, RKAS, laporan PDF, dan
    payment gateway QRIS/VA (tidak ada simulasi yang perlu disembunyikan).
5.  Migrasi saat ini berhenti pada `0001_01_01_000013`. Tidak ada migrasi
    akuntansi.
6.  Tabel `students` memiliki `academic_year_id` yang diberi komentar
    "tahun masuk", tetapi itu relasi ke tahun ajaran, bukan angka
    angkatan. Kolom `entry_year` belum ada. `payment_rates` masih memakai
    `class_id` (nullable).
7.  `students.status` bernilai `aktif`, `nonaktif`, `lulus`.
8.  Logo masih placeholder huruf "E" pada sidebar, login, dan kwitansi.
    Folder `public/images/` belum ada.
9.  Uang memakai DECIMAL(12,2) pada seluruh tabel.
10. Pengujian yang ada: AuthTest, CashPaymentTest, DashboardTest,
    InvoiceTest, RbacTest, TransferPaymentTest, TransferTest.
11. Berkas `spp_sma.sql` yang dilampirkan adalah dump lama (14 migrasi,
    tanpa tabel akuntansi) dan harus diekspor ulang setelah migrasi baru.

### Pemetaan entitas PRD ke tabel

| Entitas PRD | Tabel aktual | Keterangan |
|-------------|--------------|------------|
| users | `users` | tambah nilai role `admin` |
| siswa | `students` | tambah `entry_year`; status diseragamkan |
| orang tua/wali | `guardians`, `guardian_student` | sudah ada |
| kelas | `classes` | sudah ada |
| tahun_ajaran | `academic_years` | sudah ada |
| tarif | `payment_rates`, `payment_types` | ganti `class_id` menjadi `entry_year` |
| tagihan_spp | `invoices` | sudah ada |
| pembayaran | `payments`, `payment_verifications` | sudah ada |
| audit trail | `activity_logs` | sudah ada |
| coa | `chart_of_accounts` | baru (usulan nama) |
| transaksi | `transactions` | baru, terhubung ke `payments` |
| jurnal | `journal_entries`, `journal_lines` | baru |
| koreksi | `transaction_corrections` | baru |
| tutup buku | `period_closings` | baru |
| rkas | `rkas`, `rkas_items`, `rkas_approvals` | baru, menunggu butir 6.3 nomor 1 dan 7 |
| riwayat kelas | `student_class_histories` | opsional, menunggu konfirmasi |

Nama tabel baru adalah usulan dan harus disetujui sebelum migrasi dibuat.

### Keputusan

1.  PRD v1.3 menggantikan PRD v1.2 dan `docs/PRD_SPP_SMA_v1.md`. Pekerjaan
    bersifat MENYESUAIKAN kode yang ada, bukan membuat ulang.
2.  Input Transaksi, label "Akun Debit", dan jurnal bergantung pada COA
    dan modul transaksi. Karena itu modul akuntansi dibangun lebih dulu
    (Fase 3) sebelum alur SPP tunai pada Input Transaksi.
3.  Menu "Pembayaran" tunai Bendahara dipertahankan sampai Input Transaksi selesai, lalu diarahkan ke Input Transaksi. Menu Pembayaran Orang Tua digabung ke menu Tagihan (v1.4).
4.  Migrasi data bersifat dua langkah: tambah kolom dan isi data, lalu
    hapus kolom lama setelah diverifikasi.
5.  Nilai `entry_year` data uji: kelas X = tahun mulai tahun ajaran, kelas
    XI = satu tahun sebelumnya, kelas XII = dua tahun sebelumnya.
6.  Siswa kelas XII yang lulus diubah menjadi Tidak Aktif pada kenaikan
    kelas massal.
7.  Seeder saat ini menghapus (truncate) seluruh tabel. Seeder tidak boleh
    dijalankan pada database yang berisi data yang ingin dipertahankan.

## 6.5 Fase Pengerjaan (satu butir per putaran, tiap butir menunggu persetujuan)

| Fase | Isi | Prasyarat |
|------|-----|-----------|
| 0 | Persiapan: backup, cabang Git, steering Kiro, laporan selisih | tidak ada |
| 1 | Penyelarasan: logo, font dashboard, status siswa, `entry_year` dan tarif, kategori siswa, login, pendaftaran Orang Tua | Fase 0 |
| 2 | Role Admin; data induk; tanpa hapus siswa/kelas; impor siswa dan wali; kenaikan kelas; pengaturan rekening/QRIS | Fase 1 |
| 2b | Tagihan Orang Tua terpadu, preview bukti, riwayat kwitansi | Fase 2 |
| 3 | COA, transaksi, jurnal, Input Transaksi terpadu, Buat Tagihan | Fase 2 |
| 4A | Jurnal umum, buku besar, laporan (filter tahun ajaran dan bulan), ekspor | Fase 3 |
| R1 | Perbaikan demo Admin dan Orang Tua: hapus Tarif; rekomendasi nama saat daftar; Aksi Lihat/Bayar pada Tagihan; angka dashboard Orang Tua; akses riwayat/kwitansi | Fase 4A |
| R2 | Perbaikan demo Bendahara: generate massal Beasiswa/Reguler; akun default Input Transaksi; angka ringkasan laporan; laporan dan Excel hanya transaksi Diposting; Riwayat Aktivitas di dashboard; layout jurnal (menunggu contoh) | Fase R1 |
| R3 | Menu Kepala Sekolah disederhanakan (hapus Penerimaan, Tunggakan, Statistik); Laporan Kepala Sekolah hanya lihat dengan format sama | Fase R2 |
| J | Jurnal Pembalik (Bendahara) dan menu Approval Kepala Sekolah (tab Jurnal Pembalik); gantikan Koreksi Transaksi | Fase R3 |
| 4B | Tutup Buku di menu Laporan (waktu, penanggung jawab, kirim ke Kepala Sekolah) | Fase R2 |
| 5a | RKAS manual: edit, ajukan, tab RKAS pada Approval, setujui/tolak dengan waktu, penanggung jawab, catatan | Fase 4B, Fase J |
| 5b | Draf RKAS otomatis/AI dari laporan tutup buku | Fase 5a, butir 6.3 nomor 15 |
| 6 | Pengerasan: pengujian, UAT, build produksi, ekspor SQL | semua fase |


------------------------------------------------------------------------

# 7. FINAL IMPLEMENTATION RULES

1.  PRD menjadi acuan kebutuhan produk, tetapi tidak menggantikan
    struktur repository dan dokumen desain yang telah disetujui.
2.  BPMN menjadi acuan alur bisnis.
3.  Use Case Diagram menjadi acuan aktor dan hak akses.
4.  ERD menjadi acuan struktur dan relasi data.
5.  Class Diagram menjadi acuan struktur objek dan tanggung jawab kelas.
6.  Setiap perubahan yang bertentangan dengan dokumen tersebut harus
    dikonfirmasi terlebih dahulu.
7.  AI coding agent harus memberikan rencana implementasi sebelum
    mengubah file.
8.  Implementasi dilakukan secara bertahap, teruji, dan tidak mengubah
    file yang tidak relevan.
