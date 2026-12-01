<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Butir Fase 1/3 — penyeragaman status siswa (PRD F03, F04, 3.7.23, 6.3.9).
 *
 * Aman untuk dua kondisi awal di MySQL/MariaDB:
 *  - database lama: enum masih (aktif, nonaktif, lulus) dengan data lama
 *  - database baru : enum sudah (aktif, tidak_aktif) dari create_students_table
 * Perlebar enum sementara ke (aktif, tidak_aktif, nonaktif, lulus) valid untuk
 * kedua kondisi, lalu data lama dipetakan, lalu enum ciutkan kembali ke
 * (aktif, tidak_aktif) — pada database baru ini tanpa efek.
 *
 * Pada SQLite (driver test) Laravel menyusun enum sebagai VARCHAR dengan CHECK
 * constraint atas daftar nilai. Karena create_students_table sekarang sudah
 * memakai (aktif, tidak_aktif), ALTER enum tidak diperlukan; migrasi ini hanya
 * menjalankan pemetaan data nilai lama dan melewati ALTER.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            $this->mapLegacyStatuses();

            return;
        }

        Schema::table('students', function (Blueprint $table) {
            $table->enum('status', ['aktif', 'tidak_aktif', 'nonaktif', 'lulus'])->default('aktif')->change();
        });

        $this->mapLegacyStatuses();

        Schema::table('students', function (Blueprint $table) {
            $table->enum('status', ['aktif', 'tidak_aktif'])->default('aktif')->change();
        });
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            // CHECK constraint di SQLite kini hanya mengizinkan (aktif, tidak_aktif),
            // jadi pemetaan balik ke nilai lama tidak mungkin; tidak ada yang dilakukan.
            return;
        }

        Schema::table('students', function (Blueprint $table) {
            $table->enum('status', ['aktif', 'tidak_aktif', 'nonaktif', 'lulus'])->default('aktif')->change();
        });

        DB::table('students')->where('status', 'tidak_aktif')->update(['status' => 'nonaktif']);

        Schema::table('students', function (Blueprint $table) {
            $table->enum('status', ['aktif', 'nonaktif', 'lulus'])->default('aktif')->change();
        });
    }

    protected function mapLegacyStatuses(): void
    {
        DB::table('students')
            ->whereIn('status', ['nonaktif', 'lulus'])
            ->update(['status' => 'tidak_aktif']);
    }
};
