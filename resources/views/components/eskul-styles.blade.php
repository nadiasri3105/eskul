{{--
  E-Skul Global CSS Override (MP9 UI Style Guide)
  Mengganti semua class slate/brand/navy ke token E-Skul secara global
  sehingga view lama yang belum dimigrasi tetap tampil dengan benar.
--}}
<style>
/* =========================================================
   WARNA MAPPING — brand → utama (merah #B5121B)
   ========================================================= */

/* Latar */
.bg-brand-50,  .hover\:bg-brand-50:hover   { background-color: #FFF1F1 !important; }
.bg-brand-100, .hover\:bg-brand-100:hover  { background-color: #FFE1E2 !important; }
.bg-brand-500, .hover\:bg-brand-500:hover  { background-color: #ED1B24 !important; }
.bg-brand-600, .hover\:bg-brand-600:hover  { background-color: #B5121B !important; }
.bg-brand-700, .hover\:bg-brand-700:hover  { background-color: #6B0F14 !important; }

/* Teks */
.text-brand-500, .hover\:text-brand-500:hover { color: #ED1B24 !important; }
.text-brand-600, .hover\:text-brand-600:hover { color: #B5121B !important; }
.text-brand-700, .hover\:text-brand-700:hover { color: #6B0F14 !important; }

/* Border */
.border-brand-500 { border-color: #ED1B24 !important; }
.border-brand-600 { border-color: #B5121B !important; }
.border-brand-700 { border-color: #6B0F14 !important; }

/* Focus */
.focus\:border-brand-500:focus { border-color: #1E40AF !important; } /* fokus = informasi (WCAG) */
.focus\:ring-brand-500:focus   { --tw-ring-color: #1E40AF !important; }

/* Ring */
.ring-brand-500 { --tw-ring-color: #1E40AF !important; }

/* File input */
.file\:bg-brand-50 { --tw-file-selector-button-bg: #FFF1F1; }
.file\:text-brand-700 { --tw-file-selector-button-color: #6B0F14; }
.hover\:file\:bg-brand-100:hover { --tw-file-selector-button-bg: #FFE1E2; }

/* =========================================================
   WARNA MAPPING — navy → utama (merah #B5121B)
   ========================================================= */
.bg-navy-50,  .bg-navy-100 { background-color: #FFF1F1 !important; }
.bg-navy-700, .bg-navy-800 { background-color: #B5121B !important; }
.bg-navy-900              { background-color: #6B0F14 !important; }
.text-navy-700, .text-navy-800, .text-navy-900 { color: #B5121B !important; }
.border-navy-700 { border-color: #6B0F14 !important; }
.border-navy-900 { border-color: #6B0F14 !important; }
.hover\:bg-navy-800:hover { background-color: rgba(255,241,241,0.5) !important; }

/* =========================================================
   SLATE → NETRAL
   ========================================================= */
/* Hanya yang berdampak signifikan pada keterbacaan */
.text-slate-400 { color: #9CA3AF !important; }
.text-slate-500 { color: #6B7280 !important; }
.text-slate-600 { color: #4B5563 !important; }
.text-slate-700 { color: #374151 !important; }
.text-slate-800 { color: #1F2937 !important; }
.bg-slate-50    { background-color: #F9FAFB !important; }
.bg-slate-100   { background-color: #F3F4F6 !important; }

/* =========================================================
   INPUT FOCUS GLOBAL — semua input pakai warna fokus informasi
   ========================================================= */
input:focus, select:focus, textarea:focus {
    outline: none !important;
    border-color: #1E40AF !important;
    box-shadow: 0 0 0 1px #1E40AF !important;
}

/* =========================================================
   TIPOGRAFI GLOBAL (MP9 Tugas 6)
   ========================================================= */
body {
    font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
    font-variant-numeric: tabular-nums; /* angka selalu lebar tetap */
    font-size: 14px;
    line-height: 1.5;
    color: #1F2937; /* netral-800 */
}

/* Tabel — teks 13px, baris rapat 34px (MP9 Tugas 8) */
table td, table th { font-size: 13px !important; }
table tr { min-height: 34px; }

/* Judul halaman 24px/700, judul bagian 18px/600 */
h1 { font-size: 24px !important; font-weight: 700 !important; line-height: 1.25 !important; }
h2 { font-size: 18px !important; font-weight: 600 !important; line-height: 1.30 !important; }
h3 { font-size: 16px !important; font-weight: 600 !important; }

/* =========================================================
   TOMBOL — radius-kecil = 4px, tinggi minimal 44px mobile
   ========================================================= */
.rounded-lg { border-radius: 8px !important; }  /* radius-sedang */
.rounded-xl { border-radius: 8px !important; }
.rounded-2xl { border-radius: 8px !important; }
.rounded-full { border-radius: 999px !important; } /* radius-lencana */

/* =========================================================
   SHADOW — hanya shadow-menu yang digunakan (MP9)
   ========================================================= */
.shadow-sm, .shadow, .shadow-md, .shadow-lg, .shadow-xl {
    box-shadow: 0 2px 8px rgba(0,0,0,.12) !important;
}
</style>
