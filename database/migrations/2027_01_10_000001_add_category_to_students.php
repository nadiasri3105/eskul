<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 1a (PRD v1.4 F03, butir 7) — tambah kolom category pada students.
 *
 * Nilai: 'reguler' | 'beasiswa', default 'reguler'.
 *
 * - Idempoten: cek hasColumn sebelum DDL.
 * - Backfill: semua baris yang NULL diisi 'reguler'.
 * - Memakai query builder (bukan model) supaya migrasi tidak
 *   bergantung pada kode aplikasi yang bisa berubah.
 * - Aman di SQLite (test) dan MySQL.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('students', 'category')) {
            Schema::table('students', function (Blueprint $table) {
                // Ditempatkan setelah entry_year agar urutan kolom logis.
                $table->string('category', 20)->default('reguler')->after('entry_year')
                    ->comment('Kategori siswa: reguler atau beasiswa');
            });
        }

        // Backfill: baris yang masih NULL (tidak seharusnya ada, tapi
        // aman dijalankan idempoten).
        DB::table('students')
            ->whereNull('category')
            ->update(['category' => 'reguler']);

        // Indeks untuk filter cepat pada daftar siswa.
        if (! Schema::hasIndex('students', 'students_category_index')) {
            Schema::table('students', function (Blueprint $table) {
                $table->index('category');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('students', 'category')) {
            Schema::table('students', function (Blueprint $table) {
                // Drop indeks sebelum kolom (MySQL wajib).
                $table->dropIndex(['category']);
                $table->dropColumn('category');
            });
        }
    }
};
