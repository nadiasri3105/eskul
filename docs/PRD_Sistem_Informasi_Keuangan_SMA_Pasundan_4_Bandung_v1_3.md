# PRODUCT REQUIREMENTS DOCUMENT (PRD)

## Sistem Informasi Pengelolaan Keuangan SMA Pasundan 4 Bandung

**Versi:** 1.3\
**Status:** Draft kebutuhan produk (revisi, diselaraskan dengan kode aktual `Eskul`)\
**Studi kasus:** SMA Pasundan 4 Bandung\
**Jenis aplikasi:** Sistem Informasi Manajemen Keuangan Sekolah\
**Platform:** Aplikasi web\
**Target implementasi:** Laravel 12, PHP 8.2, MySQL/MariaDB, Livewire 4
(dengan Blade), dan Tailwind CSS (sesuai repositori `Eskul`)

------------------------------------------------------------------------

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

Aplikasi menyediakan fasilitas bagi Orang Tua/Wali untuk melihat tagihan,
riwayat pembayaran, dan kwitansi SPP, bagi Bendahara untuk mencatat
pembayaran tunai, memverifikasi pembayaran, serta mengelola transaksi
keuangan, bagi Admin untuk mengelola data induk, dan bagi Kepala Sekolah
untuk melihat laporan serta memberikan persetujuan. Pembayaran online
melalui payment gateway hanya disediakan jika telah disetujui sekolah.

Sistem juga mendukung pencatatan jurnal, buku besar, laporan keuangan,
pengendalian periode akuntansi, serta penyusunan dan persetujuan RKAS.

## 1.3 Target User

  -----------------------------------------------------------------------
  Target User                         Kebutuhan Utama
  ----------------------------------- -----------------------------------
  Orang Tua/Wali                      Melihat tagihan SPP, melakukan
                                      pembayaran, mengunduh kwitansi
                                      digital, dan melihat riwayat
                                      pembayaran anak.

  Bendahara                           Mengelola tagihan, mencatat
                                      transaksi (termasuk pembayaran
                                      tunai SPP), memverifikasi
                                      pembayaran, mengoreksi transaksi,
                                      melihat jurnal dan buku besar,
                                      menyusun laporan, melakukan tutup
                                      buku, serta mengelola RKAS.

  Admin                               Mengelola data siswa, tarif SPP,
                                      tahun ajaran, dan bagan akun (Chart
                                      of Accounts/COA).

  Kepala Sekolah                      Melihat laporan keuangan,
                                      menyetujui koreksi transaksi,
                                      menyetujui tutup buku, dan
                                      menyetujui RKAS.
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

Fitur yang termasuk dalam pengembangan aplikasi:

-   Login dan autentikasi pengguna.
-   Dashboard sesuai peran pengguna.
-   Manajemen data siswa dan orang tua/wali, termasuk pembaruan kelas
    siswa.
-   Manajemen tarif SPP.
-   Manajemen tahun ajaran.
-   Manajemen COA.
-   Penerbitan dan pengelolaan tagihan SPP.
-   Pencatatan pembayaran SPP tunai melalui fitur Input Transaksi.
-   Verifikasi pembayaran oleh Bendahara.
-   Pembayaran SPP melalui QRIS dan Virtual Account (payment gateway),
    hanya jika telah disetujui sekolah. Sebelum ada persetujuan, fitur
    ini tidak diaktifkan.
-   Penerbitan kwitansi digital.
-   Riwayat pembayaran.
-   Pencatatan dan koreksi transaksi keuangan.
-   Jurnal umum dan buku besar.
-   Laporan keuangan.
-   Penutupan buku dan persetujuan.
-   Penyusunan, verifikasi, dan persetujuan RKAS.
-   Pengelolaan hak akses pengguna.
-   Pencatatan aktivitas penting pengguna (audit trail).

### Out of Scope

Fitur berikut tidak termasuk dalam cakupan utama pengembangan:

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

### F01 --- Login dan Manajemen Pengguna

Pengguna dapat masuk ke aplikasi menggunakan username dan password.
Sistem mengidentifikasi peran pengguna dan menampilkan dashboard sesuai
hak akses.

Fungsi: - Login. - Logout. - Validasi kredensial. - Pengelolaan akun
pengguna. - Pembatasan akses berdasarkan peran. - Penggantian password.

### F02 --- Dashboard

Dashboard menampilkan ringkasan informasi yang relevan dengan peran
pengguna. Jenis huruf (font) pada seluruh dashboard disamakan dengan
jenis huruf pada sidebar agar tampilan konsisten (family, ukuran, dan
bobot teks sama; font monospace tidak dipakai pada dashboard).

**Dashboard Orang Tua/Wali** - Total tagihan SPP. - Status pembayaran. -
Tagihan yang belum dibayar. - Tagihan yang telah lunas. - Riwayat
pembayaran. - Akses kwitansi digital.

**Dashboard Bendahara** - Ringkasan penerimaan dan pengeluaran. - Total
pembayaran SPP. - Jumlah tagihan belum dibayar. - Ringkasan transaksi. -
Status tutup buku. - Status RKAS. - Akses laporan keuangan.

**Dashboard Admin** - Ringkasan jumlah siswa. - Data tarif aktif. -
Tahun ajaran aktif. - Ringkasan data induk.

**Dashboard Kepala Sekolah** - Ringkasan laporan keuangan. - Ringkasan
penerimaan dan pengeluaran. - Informasi RKAS yang menunggu
persetujuan. - Informasi tutup buku yang menunggu persetujuan. - Riwayat
persetujuan.

### F03 --- Manajemen Data Siswa dan Orang Tua

Admin dapat mengelola data siswa dan menghubungkannya dengan akun orang
tua/wali.

Menu Admin langsung membuka halaman Data Siswa. Tidak ada menu atau
halaman tautan terpisah; penghubungan siswa dengan akun orang tua/wali
dilakukan di dalam form atau detail data siswa.

Fungsi:

-   Menambah data siswa.
-   Melihat data siswa.
-   Mengubah data siswa.
-   Mengubah status siswa (Aktif atau Tidak Aktif).
-   Menghubungkan siswa dengan akun orang tua pada form data siswa.
-   Memperbarui kelas siswa.
-   Menampilkan data siswa berdasarkan kelas, tahun masuk, dan status.

Data utama:

-   ID siswa.
-   ID orang tua/wali.
-   NIS.
-   Nama siswa.
-   Kelas.
-   Tahun masuk (angkatan), misalnya 2024.
-   Status siswa (Aktif atau Tidak Aktif).

Pembaruan kelas siswa (USULAN, menunggu konfirmasi sekolah):

1.  Perubahan per siswa: Admin mengubah kelas melalui form edit data
    siswa.
2.  Kenaikan kelas massal pada akhir tahun ajaran: Admin memilih kelas
    asal, sistem menampilkan daftar siswa, lalu Admin menentukan kelas
    tujuan tiap siswa (naik kelas atau tinggal kelas).
3.  Siswa yang tidak melanjutkan (misalnya lulus atau pindah) diubah
    statusnya menjadi Tidak Aktif.
4.  Perubahan kelas tidak mengubah tagihan yang sudah terbit. Tarif
    ditentukan dari tahun masuk, sehingga perubahan kelas tidak
    memengaruhi tarif siswa.
5.  Setiap perubahan kelas dicatat pada audit trail.

### F04 --- Manajemen Tarif SPP

Admin dapat mengelola tarif SPP berdasarkan tahun ajaran dan tahun masuk
(angkatan) siswa, misalnya Angkatan 2024. Kolom kelas pada pengaturan
tarif diganti dengan tahun masuk.

Fungsi:

-   Menambah tarif SPP.
-   Melihat tarif.
-   Mengubah tarif.
-   Menentukan tarif berdasarkan tahun ajaran.
-   Menentukan tarif berdasarkan tahun masuk (angkatan) siswa.
-   Mengaktifkan tarif yang berlaku (status Aktif atau Tidak Aktif).

Tarif yang telah digunakan pada tagihan tidak boleh diubah secara
langsung sehingga riwayat nominal tagihan tetap konsisten.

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

Bendahara dapat menerbitkan tagihan SPP berdasarkan data siswa, tahun
ajaran, tarif, dan bulan pembayaran.

Fungsi: - Membuat tagihan SPP. - Menampilkan tagihan berdasarkan
siswa. - Menampilkan tagihan berdasarkan periode. - Mengubah status
tagihan berdasarkan pembayaran. - Memantau tagihan belum dibayar. -
Memantau tagihan sebagian dibayar. - Memantau tagihan lunas.

Tagihan dibuat secara otomatis berdasarkan periode bulanan dan tarif
yang berlaku. Tarif dipilih berdasarkan tahun ajaran dan tahun masuk
(angkatan) siswa.

### F08 --- Pembayaran SPP

Pembayaran SPP dilakukan melalui metode pembayaran yang disetujui
sekolah, dan setiap pembayaran harus melalui verifikasi sebelum status
tagihan diperbarui.

Metode pembayaran:

-   Tunai: dicatat oleh Bendahara pada fitur Input Transaksi (lihat F09).
    Tidak ada fitur atau menu terpisah untuk input SPP tunai.
-   Transfer bank dengan unggah bukti oleh Orang Tua/Wali, diverifikasi
    Bendahara (KEPUTUSAN SEMENTARA, lihat 6.3).
-   QRIS dan Virtual Account (payment gateway): hanya dipertimbangkan dan
    baru diaktifkan atas persetujuan sekolah. Sampai disetujui, opsi
    QRIS dan Virtual Account disembunyikan dari halaman bayar Wali.

Fungsi Orang Tua/Wali:

-   Melihat tagihan.
-   Melihat status pembayaran.
-   Mengunduh kwitansi digital.
-   Melihat riwayat pembayaran.
-   Memilih metode dan membayar secara online (hanya tersedia jika
    payment gateway telah disetujui sekolah).

Fungsi Bendahara:

-   Mencatat pembayaran tunai melalui Input Transaksi.
-   Memverifikasi pembayaran. Fitur verifikasi pembayaran tetap
    tersedia.

Pembayaran QRIS dan Virtual Account, jika diaktifkan, memerlukan
konfirmasi dari penyedia pembayaran atau pencatatan hasil verifikasi
yang sah.

### F09 --- Pencatatan Transaksi Keuangan (Input Transaksi)

Bendahara dapat mencatat transaksi penerimaan dan pengeluaran sekolah,
termasuk pembayaran SPP tunai, melalui satu fitur Input Transaksi.

Fungsi:

-   Mencatat transaksi.
-   Mencatat pembayaran SPP tunai (jenis transaksi penerimaan SPP) pada
    fitur yang sama.
-   Melihat transaksi.
-   Mengubah transaksi yang masih berstatus draft.
-   Mengoreksi transaksi yang telah diposting melalui mekanisme koreksi.
-   Melihat detail transaksi.
-   Menghubungkan transaksi dengan pembayaran.
-   Melihat riwayat koreksi transaksi.

Alur input pembayaran SPP tunai pada Input Transaksi:

1.  Bendahara memilih jenis transaksi penerimaan SPP tunai.
2.  Bendahara memfilter berdasarkan kelas terlebih dahulu.
3.  Bendahara memilih nama siswa dari daftar pada kelas tersebut.
4.  Sistem menampilkan tagihan siswa yang masih memiliki sisa dan
    menghubungkan transaksi langsung dengan tagihan yang dipilih.
5.  Nominal terisi otomatis sesuai nominal tagihan yang harus dibayar.
    Bendahara tidak mengetik nominal secara manual.
6.  Bendahara menyimpan transaksi; status tagihan diperbarui.

Ketentuan input SPP tunai (KEPUTUSAN SEMENTARA): satu tagihan per
transaksi; nominal sama dengan sisa tagihan dan tidak dapat diubah;
pembayaran sebagian tidak berlaku untuk input tunai.

Tampilan form: akun debit hanya diberi label "Akun Debit", tanpa
keterangan tambahan seperti "bertambah" atau "beban". Label akun kredit
tidak diubah.

Setiap transaksi memiliki nomor bukti, tanggal, nominal, keterangan,
status, dan pengguna yang melakukan pencatatan.

### F10 --- Jurnal Umum dan Buku Besar

Sistem menghasilkan jurnal umum dan buku besar berdasarkan transaksi
yang telah diposting.

Fungsi: - Menampilkan jurnal umum. - Menampilkan buku besar. - Memfilter
data berdasarkan periode. - Memfilter data berdasarkan akun. -
Menampilkan debit dan kredit. - Menghitung saldo akun. - Menghubungkan
jurnal dengan transaksi sumber.

Jurnal yang telah diposting tidak boleh diubah secara langsung tanpa
mekanisme koreksi yang disetujui.

### F11 --- Laporan Keuangan

Sistem menghasilkan laporan keuangan berdasarkan transaksi yang
tercatat.

Fungsi: - Menampilkan laporan keuangan. - Memfilter laporan berdasarkan
periode. - Menampilkan penerimaan dan pengeluaran. - Menampilkan
ringkasan saldo. - Menampilkan laporan yang berkaitan dengan RKAS. -
Mengunduh laporan dalam format PDF.

Laporan harus menggunakan data transaksi yang telah diposting dan
memperhatikan status penutupan buku.

### F12 --- Tutup Buku

Bendahara dapat mengajukan penutupan buku pada akhir periode akuntansi.

Workflow: 1. Bendahara memeriksa transaksi dalam periode. 2. Sistem
memvalidasi kelengkapan dan keseimbangan jurnal. 3. Bendahara mengajukan
tutup buku. 4. Kepala Sekolah memeriksa dan menyetujui atau menolak
pengajuan. 5. Jika disetujui, periode ditandai sebagai tertutup. 6.
Sistem membatasi perubahan transaksi pada periode tersebut.

Transaksi pada periode yang telah ditutup hanya dapat dikoreksi melalui
prosedur pembukaan kembali periode atau mekanisme penyesuaian yang
disetujui.

### F13 --- RKAS

RKAS disusun untuk periode SATU TAHUN (mengikuti tahun ajaran). Alurnya:
draf awal dihasilkan sistem/AI dan diterima Bendahara, Bendahara
merevisi, lalu Bendahara mengajukan ke Kepala Sekolah. Kepala Sekolah
menelaah dan menyetujui atau menolak. Tidak ada verifikator terpisah:
telaah Kepala Sekolah adalah verifikasi sekaligus persetujuan. RKAS yang
ditolak dikembalikan ke Bendahara untuk diperbaiki dan dapat diajukan
ulang.

Status RKAS: Draft, Diajukan, Disetujui, Ditolak (Ditolak dapat diedit
kembali oleh Bendahara, lalu diajukan ulang).

Fungsi Bendahara: - Menerima draf RKAS dari AI. - Menyusun dan mengedit
RKAS selama berstatus Draft atau Ditolak. - Mengajukan RKAS ke Kepala
Sekolah. - Melihat riwayat persetujuan.

Fungsi Kepala Sekolah: - Melihat RKAS yang diajukan. - Menyetujui atau
menolak (alasan penolakan wajib diisi). - Melihat riwayat persetujuan.
Kepala Sekolah tidak mengedit isi RKAS.

Aturan: RKAS yang berstatus Diajukan atau Disetujui tidak dapat diedit.
Bendahara tidak dapat menyetujui RKAS. Setiap pengajuan, persetujuan,
penolakan, dan revisi tercatat pada riwayat dan audit trail.

Draf dari AI: Rekomendasi AI bersifat pendukung dan tidak menggantikan
keputusan Bendahara atau Kepala Sekolah. Mekanisme dan sumber data draf
AI dikerjakan terpisah setelah RKAS manual berjalan (lihat 6.3 nomor 13
dan 6.5). Sebelum itu tidak boleh diklaim bahwa AI sudah tersedia.

### F14 --- Audit Trail

Sistem mencatat aktivitas penting pengguna untuk mendukung pengendalian
internal.

Aktivitas yang dicatat: - Login dan logout. - Pembuatan transaksi. -
Perubahan data penting (termasuk perubahan kelas dan status siswa). -
Koreksi transaksi. - Persetujuan dan
penolakan. - Penutupan buku. - Persetujuan RKAS.

Data audit trail tidak boleh diubah oleh pengguna biasa.

### F15 --- Identitas Visual (Logo E-Skul)

Logo E-Skul (ikon buku terbuka dengan lingkaran berhuruf E, warna merah
#B5121B dan kuning #F2B31B) ditampilkan pada sidebar, halaman login,
kwitansi digital, kop laporan PDF, dan favicon. Berkas disimpan di
`public/images/logo-eskul.png` dan dipakai ulang dari satu lokasi.

Ketentuan tampilan: sidebar berwarna merah (`utama-700`), sehingga logo
berwarna merah harus ditempatkan pada wadah putih atau memakai varian
putih agar tetap terlihat. Placeholder huruf "E" kuning yang ada saat ini
dihapus.

------------------------------------------------------------------------

## 2.2 Roles dan Permissions

Keterangan: - M = Mengelola. - L = Melihat. - S = Menyetujui. - --- =
Tidak memiliki akses.

  Fitur                          Orang Tua   Bendahara   Admin   Kepala Sekolah
  ------------------------------ ----------- ----------- ------- ----------------
  Login dan logout               M           M           M       M
  Dashboard                      L           L           L       L
  Melihat tagihan SPP            L           L           ---     ---
  Melakukan pembayaran SPP       M           ---         ---     ---
  Mengunduh kwitansi             M           L           ---     ---
  Melihat riwayat pembayaran     L           L           ---     ---
  Mengelola data siswa           ---         ---         M       ---
  Mengelola tarif SPP            ---         ---         M       ---
  Mengelola tahun ajaran         ---         ---         M       ---
  Mengelola COA                  ---         ---         M       ---
  Menerbitkan tagihan SPP        ---         M           ---     ---
  Mencatat transaksi             ---         M           ---     ---
  Mencatat pembayaran SPP tunai  ---         M           ---     ---
  Memverifikasi pembayaran       ---         M           ---     ---
  Mengoreksi transaksi           ---         M           ---     ---
  Menyetujui koreksi transaksi   ---         ---         ---     S
  Melihat jurnal umum            ---         L           ---     ---
  Melihat buku besar             ---         L           ---     ---
  Melihat laporan keuangan       ---         L           ---     L
  Mengajukan tutup buku          ---         M           ---     ---
  Menyetujui tutup buku          ---         ---         ---     S
  Menyusun dan mengedit RKAS     ---         M           ---     ---
  Mengajukan RKAS                ---         M           ---     ---
  Menyetujui atau menolak RKAS   ---         ---         ---     S

Catatan: - Pembayaran SPP tunai dicatat melalui fitur Input Transaksi,
bukan menu terpisah. - Hak Orang Tua untuk melakukan pembayaran SPP
secara online hanya berlaku jika payment gateway disetujui sekolah. -
Orang Tua/Wali hanya dapat mengakses data siswa yang
terhubung dengan akun miliknya. - Bendahara tidak dapat menyetujui
koreksi transaksi yang dibuatnya sendiri. - Admin tidak memiliki akses
untuk mencatat transaksi keuangan. - Kepala Sekolah memiliki akses
persetujuan dan pelaporan, bukan pencatatan transaksi harian. - Setiap
tindakan sensitif harus divalidasi kembali oleh backend.

## 2.3 Workflow Utama

### A. Workflow Pembayaran SPP

1.  Admin mengelola data siswa (termasuk tahun masuk dan kelas), tahun
    ajaran, dan tarif SPP.
2.  Bendahara menerbitkan tagihan SPP berdasarkan data tersebut.
3.  Orang Tua/Wali login dan melihat tagihan anak.
4.  Pembayaran tunai: Orang Tua/Wali membayar kepada Bendahara.
    Bendahara membuka Input Transaksi, memfilter kelas, memilih nama
    siswa dan tagihan, lalu nominal terisi otomatis dan disimpan.
5.  Pembayaran non-tunai: Bendahara memverifikasi pembayaran sebelum
    status tagihan diperbarui.
6.  Hanya jika payment gateway telah disetujui sekolah: Orang Tua/Wali
    memilih QRIS atau Virtual Account, dan sistem meneruskan proses ke
    penyedia pembayaran serta menerima konfirmasi yang sah.
7.  Status pembayaran diperbarui.
8.  Sistem menerbitkan kwitansi digital.
9.  Data pembayaran menjadi dasar pencatatan transaksi keuangan.

### B. Workflow Pencatatan dan Pelaporan Keuangan

1.  Bendahara mencatat transaksi penerimaan atau pengeluaran.
2.  Sistem memvalidasi data transaksi.
3.  Transaksi yang valid diposting.
4.  Sistem menghasilkan jurnal umum dan buku besar.
5.  Sistem memperbarui laporan keuangan.
6.  Bendahara memeriksa laporan.
7.  Kepala Sekolah dapat melihat laporan keuangan.

### C. Workflow Koreksi Transaksi

1.  Bendahara mengajukan koreksi transaksi.
2.  Sistem mencatat alasan koreksi dan data transaksi sebelumnya.
3.  Kepala Sekolah memeriksa pengajuan.
4.  Jika disetujui, sistem menerapkan koreksi.
5.  Jika ditolak, transaksi tetap menggunakan data sebelumnya.
6.  Sistem mencatat hasil persetujuan pada audit trail.

### D. Workflow Tutup Buku

1.  Bendahara memeriksa transaksi pada periode berjalan.
2.  Sistem memvalidasi kelengkapan transaksi dan keseimbangan jurnal.
3.  Bendahara mengajukan penutupan buku.
4.  Kepala Sekolah melakukan persetujuan.
5.  Sistem menutup periode jika disetujui.
6.  Sistem mencegah perubahan langsung pada periode yang telah ditutup.

### E. Workflow RKAS

1.  Sistem/AI menyiapkan draf RKAS satu tahun dan mengirimkannya ke
    Bendahara (setelah fitur draf AI tersedia; sebelumnya Bendahara
    menyusun sendiri).
2.  Bendahara memeriksa dan mengedit draf.
3.  Sistem memeriksa kelengkapan data dan validitas anggaran.
4.  Bendahara mengajukan RKAS ke Kepala Sekolah.
5.  Kepala Sekolah menelaah RKAS.
6.  Jika disetujui, status RKAS menjadi Disetujui dan tidak dapat diedit.
7.  Jika ditolak (dengan alasan), RKAS kembali ke Bendahara untuk
    diperbaiki, lalu diajukan ulang (kembali ke langkah 2).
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

Struktur tabel dan nama kolom harus mengikuti ERD serta skema database
yang sudah tersedia. Nama tabel aktual berbahasa Inggris; pemetaannya ada
di bagian 6.4. Perubahan struktur database hanya dilakukan jika
diperlukan dan telah dikonfirmasi.

## 3.3 Authentication

Sistem menggunakan autentikasi berbasis session Laravel.

Ketentuan: - Pengguna wajib login sebelum mengakses fitur internal. -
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
keuangan. - Dokumen pendukung transaksi. - Dokumen RKAS.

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

1.  Pengguna wajib login sebelum menggunakan aplikasi.
2.  Pengguna hanya dapat mengakses fitur sesuai perannya.
3.  Orang Tua/Wali hanya dapat melihat data siswa yang terhubung dengan
    akunnya.
4.  Data siswa wajib memiliki NIS yang unik.
5.  Setiap tagihan SPP harus terhubung dengan siswa, tahun ajaran,
    tarif, dan periode pembayaran.
6.  Nominal tagihan harus lebih besar dari nol.
7.  Nominal pembayaran harus lebih besar dari nol dan tidak boleh
    melebihi sisa tagihan.
8.  Status tagihan terdiri dari belum bayar, sebagian, dan lunas.
9.  Pembayaran dinyatakan lunas setelah jumlah pembayaran valid memenuhi
    nominal tagihan.
10. Pembayaran QRIS dan Virtual Account hanya dapat diaktifkan atas
    persetujuan sekolah, dan hanya dapat dinyatakan berhasil berdasarkan
    konfirmasi yang sah.
11. Transaksi harus memiliki tanggal, nominal, keterangan, dan pengguna
    yang mencatat.
12. Nomor bukti transaksi harus unik.
13. Transaksi yang telah diposting tidak boleh dihapus langsung.
14. Koreksi transaksi harus memiliki alasan dan riwayat.
15. Koreksi transaksi harus disetujui Kepala Sekolah.
16. Jurnal harus seimbang, yaitu total debit sama dengan total kredit.
17. Transaksi pada periode tertutup tidak dapat diubah secara langsung.
18. Penutupan buku hanya dapat dilakukan setelah validasi transaksi dan
    jurnal.
19. RKAS diajukan Bendahara dan ditelaah serta disetujui atau ditolak
    Kepala Sekolah. RKAS yang ditolak kembali ke Bendahara untuk
    diperbaiki. Bendahara tidak dapat menyetujui RKAS, dan RKAS yang
    diajukan atau disetujui tidak dapat diedit.
20. Semua persetujuan dan perubahan penting harus tercatat dalam audit
    trail.
21. Pembayaran SPP tunai dicatat melalui Input Transaksi dan harus
    terhubung langsung dengan tagihan; nominal terisi otomatis sesuai
    sisa tagihan yang harus dibayar, tidak dapat diubah, dan hanya untuk
    satu tagihan per transaksi.
22. Tarif SPP ditentukan berdasarkan tahun ajaran dan tahun masuk
    (angkatan) siswa.
23. Status siswa, tarif, dan akun COA ditampilkan sebagai Aktif atau
    Tidak Aktif. Status tagihan dan transaksi tidak diubah.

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

Menguji: - Login dan logout. - CRUD data siswa. - CRUD tarif. -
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

Aplikasi dinyatakan memenuhi kebutuhan utama apabila:

1.  Pengguna dapat login dan hanya mengakses fitur sesuai perannya.
2.  Orang Tua/Wali dapat melihat tagihan dan riwayat pembayaran anak.
3.  Pembayaran yang valid memperbarui status tagihan secara benar.
4.  Kwitansi digital dapat diakses oleh pengguna yang berwenang.
5.  Bendahara dapat mencatat transaksi dan melakukan koreksi sesuai
    prosedur.
6.  Sistem menghasilkan jurnal umum dan buku besar dari transaksi yang
    telah diposting.
7.  Sistem menghasilkan laporan keuangan berdasarkan data transaksi.
8.  Kepala Sekolah dapat menyetujui atau menolak koreksi transaksi.
9.  Penutupan buku hanya dapat dilakukan setelah validasi.
10. RKAS dapat disusun dan diajukan Bendahara, disetujui atau ditolak
    Kepala Sekolah, dan yang ditolak kembali ke Bendahara.
11. Setiap tindakan penting tercatat dalam audit trail.
12. Pengujian fungsi utama dan authorization berhasil.
13. Jenis huruf dashboard sama dengan sidebar.
14. Menu Admin langsung menuju Data Siswa tanpa menu atau halaman
    tautan terpisah.
15. Tarif SPP ditentukan berdasarkan tahun ajaran dan tahun masuk
    siswa.
16. Pembayaran SPP tunai dapat dicatat pada Input Transaksi dengan
    filter kelas lalu nama siswa, terhubung ke tagihan, dan nominal
    terisi otomatis.
17. Bendahara dapat memverifikasi pembayaran, dan payment gateway tidak
    aktif sebelum disetujui sekolah.
18. Status siswa, tarif, dan akun COA hanya Aktif atau Tidak Aktif.
19. Logo tampil pada sidebar, halaman login, kwitansi, dan kop laporan
    PDF.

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

1.  TERJAWAB: RKAS disusun per satu tahun (mengikuti tahun ajaran).
    Catatan teknis: `academic_years` di kode memiliki baris per semester
    (Ganjil/Genap), sehingga RKAS harus mengacu pada tahun ajaran
    (misalnya 2026/2027) yang mencakup kedua semester.
2.  Pembaruan kelas siswa: apakah usulan pada F03 (per siswa dan
    kenaikan kelas massal) sesuai, siapa yang menjalankan, dan kapan?
3.  KEPUTUSAN SEMENTARA: selama payment gateway belum disetujui, metode
    non-tunai adalah transfer bank dengan unggah bukti oleh Wali, lalu
    diverifikasi Bendahara. Opsi QRIS/Virtual Account disembunyikan.
    Konfirmasi ke sekolah.
4.  KEPUTUSAN SEMENTARA: pembayaran tunai pada Input Transaksi selalu
    melunasi sisa tagihan yang dipilih (satu tagihan per transaksi,
    nominal otomatis dan tidak dapat diubah). Apakah pembayaran sebagian
    untuk tunai perlu diizinkan? Konfirmasi ke sekolah.
5.  Konfirmasi arti "tautan" pada menu Admin: PRD ini mengartikannya
    sebagai menu atau halaman terpisah untuk menghubungkan siswa dengan
    orang tua. Jika yang dimaksud hal lain, bagian F03 perlu disesuaikan.
6.  KEPUTUSAN SEMENTARA: status Aktif/Tidak Aktif berlaku untuk siswa,
    tarif, dan akun COA; tidak berlaku untuk status tagihan dan
    transaksi. Konfirmasi ke sekolah.
7.  TERJAWAB: tidak ada verifikator terpisah. Bendahara mengedit draf
    lalu mengajukan, Kepala Sekolah menelaah dan menyetujui atau menolak.
    Jika ditolak, RKAS kembali ke Bendahara.
8.  Status tagihan di kode saat ini ada empat (`unpaid`, `partial`,
    `paid`, `overdue`), sedangkan rule 8 menyebut tiga. Usulan: `overdue`
    tetap sebagai label turunan dari jatuh tempo, bukan status tersimpan.
9.  Nilai status siswa: PRD memakai `tidak_aktif`, kode memakai
    `nonaktif` dan `lulus`. Usulan: nilai tersimpan `aktif` dan
    `tidak_aktif`, label tampil "Aktif" dan "Tidak Aktif".
10. TERJAWAB: sistem memiliki 4 role: Admin, Bendahara, Kepala Sekolah,
    Orang Tua/Wali. Role Admin belum ada di kode dan ditambahkan di Fase 2.
    Data induk (siswa, kelas, wali, tahun ajaran, jenis pembayaran, tarif)
    dipindah dari Bendahara ke Admin sesuai matriks 2.2. Nilai role
    tersimpan `wali` dipertahankan (tanpa migrasi data); label tampil
    diubah dari "Wali Siswa" menjadi "Orang Tua/Wali".
11. TERJAWAB: pustaka PDF (misalnya dompdf) disetujui.
12. Logo: berkas baru adalah logo E-Skul, bukan lambang SMA Pasundan 4.
    Apakah lambang sekolah juga perlu ditampilkan (misalnya di kop
    laporan dan kwitansi)?
13. Draf RKAS dari AI: sumber data apa (transaksi historis dan RKAS
    tahun sebelumnya), dan apakah memakai layanan AI eksternal (perlu
    kunci API dan persetujuan sekolah) atau perhitungan berbasis aturan
    terlebih dahulu? Usulan: Fase 5a RKAS manual dengan alur lengkap, Fase
    5b draf otomatis berbasis data historis, layanan AI menyusul.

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
3.  Menu "Pembayaran" tunai yang sekarang ada dipertahankan sampai Input
    Transaksi selesai, lalu diarahkan ke Input Transaksi agar tidak ada dua
    jalur pencatatan tunai.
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
| 1 | Penyelarasan sistem SPP: logo, font dashboard, status siswa, `entry_year` dan tarif, form siswa dan penautan wali, pembaruan kelas | Fase 0 |
| 2 | Role Admin dan pemindahan data induk dari Bendahara | terjawab |
| 3 | Fondasi akuntansi: COA, transaksi, jurnal, Input Transaksi dan alur SPP tunai | Fase 2 |
| 4 | Koreksi transaksi, laporan keuangan PDF (dompdf disetujui), tutup buku | Fase 3 |
| 5a | RKAS manual: tahunan, Bendahara ajukan, Kepala Sekolah setujui/tolak, tolak kembali ke Bendahara | Fase 3 |
| 5b | Draf RKAS otomatis/AI untuk Bendahara | Fase 5a, butir 6.3 nomor 13 |
| 6 | Pengerasan: pengujian, UAT, build produksi, ekspor SQL | Fase 1 sampai 5 |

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
