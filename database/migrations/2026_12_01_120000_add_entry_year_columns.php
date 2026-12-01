<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Butir 4 Fase 1 — tarif berdasarkan tahun masuk (PRD F04, 3.7-22, 6.4-4/5).
 *
 * Langkah (a): tambah kolom entry_year pada students dan payment_rates,
 * plus payment_rate_id pada invoices agar nominal tarif yang sudah dipakai
 * tagihan dapat dikunci.
 *
 * - Idempotent: aman dijalankan ulang bila eksekusi sebelumnya gagal
 *   setelah DDL (kolom sudah ada). Kolom dan indeks dicek sebelum dibuat.
 * - Backfill memakai DB facade / query builder, TIDAK memakai model
 *   Eloquent, supaya migrasi tidak bergantung pada kode aplikasi
 *   (relasi model bisa berubah, lihat kegagalan RelationNotFoundException).
 * - Aman untuk SQLite (test) maupun MySQL.
 */
return new class extends Migration
{
    public function up(): void
    {
        // --- students.entry_year -------------------------------------------
        if (! Schema::hasColumn('students', 'entry_year')) {
            Schema::table('students', function (Blueprint $table) {
                $table->unsignedSmallInteger('entry_year')->nullable()->after('academic_year_id')->comment('Tahun masuk (angkatan), mis. 2024');
            });
        }
        if (! Schema::hasIndex('students', 'students_entry_year_index')) {
            Schema::table('students', function (Blueprint $table) {
                $table->index('entry_year');
            });
        }

        // --- payment_rates.entry_year -------------------------------------
        if (! Schema::hasColumn('payment_rates', 'entry_year')) {
            Schema::table('payment_rates', function (Blueprint $table) {
                $table->unsignedSmallInteger('entry_year')->nullable()->after('academic_year_id')->comment('Angkatan (tahun masuk) tujuan tarif; NULL = semua angkatan');
            });
        }
        if (! Schema::hasIndex('payment_rates', 'payment_rates_entry_year_index')) {
            Schema::table('payment_rates', function (Blueprint $table) {
                $table->index('entry_year');
            });
        }

        // --- invoices.payment_rate_id --------------------------------------
        if (! Schema::hasColumn('invoices', 'payment_rate_id')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->foreignId('payment_rate_id')->nullable()->after('academic_year_id')
                    ->constrained('payment_rates')->nullOnDelete();
            });
        } elseif (! Schema::hasIndex('invoices', 'invoices_payment_rate_id_foreign')) {
            // Kolom ada (run sebelumnya setengah jalan) tapi FK belum terpasang.
            Schema::table('invoices', function (Blueprint $table) {
                $table->foreign('payment_rate_id')->references('id')->on('payment_rates')->nullOnDelete();
            });
        }

        $this->backfill();
    }

    public function down(): void
    {
        if (Schema::hasColumn('invoices', 'payment_rate_id')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->dropConstrainedForeignId('payment_rate_id');
            });
        }
        if (Schema::hasColumn('payment_rates', 'entry_year')) {
            Schema::table('payment_rates', function (Blueprint $table) {
                $table->dropIndex(['entry_year']);
                $table->dropColumn('entry_year');
            });
        }
        if (Schema::hasColumn('students', 'entry_year')) {
            Schema::table('students', function (Blueprint $table) {
                $table->dropIndex(['entry_year']);
                $table->dropColumn('entry_year');
            });
        }
    }

    /**
     * Backfill data lama via query builder (idempotent: hanya baris yang
     * masih NULL yang diproses).
     *
     * Siswa: entry_year = tahun mulai tahun ajaran "tahun masuk" siswa;
     * jika kosong, dihitung dari tingkat kelas (X=0, XI=1, XII=2) relatif
     * tahun ajaran acuan (aktif, fallback terbaru).
     *
     * Tarif: tarif yang spesifik kelas diisi angkatan sesuai offset tingkat
     * kelas tersebut terhadap tahun ajaran tarif; tarif umum dibiarkan NULL.
     */
    protected function backfill(): void
    {
        $gradeOffset = ['X' => 0, 'XI' => 1, 'XII' => 2];

        // Tahun acuan: tahun mulai tahun ajaran aktif, fallback terbaru.
        $refStart = DB::table('academic_years')
            ->orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->value('start_date');
        $refYear = $refStart ? (int) substr((string) $refStart, 0, 4) : null;

        // ---- students ------------------------------------------------------
        if ($refYear) {
            $classes = DB::table('classes')->get()->keyBy('id');

            DB::table('students')->whereNull('entry_year')->orderBy('id')->chunkById(200, function ($students) use ($gradeOffset, $refYear, $classes) {
                foreach ($students as $student) {
                    // Prioritas: tahun mulai tahun ajaran "tahun masuk" siswa.
                    $entry = null;
                    if ($student->academic_year_id) {
                        $start = DB::table('academic_years')->where('id', $student->academic_year_id)->value('start_date');
                        if ($start) {
                            $entry = (int) substr((string) $start, 0, 4);
                        }
                    }
                    if (! $entry) {
                        $grade = ($classes[$student->class_id] ?? null)?->grade;
                        $offset = $gradeOffset[$grade] ?? 0;
                        $entry = $refYear - $offset;
                    }

                    DB::table('students')->where('id', $student->id)->update(['entry_year' => $entry]);
                }
            });
        }

        // ---- payment_rates -------------------------------------------------
        $rateYears = DB::table('academic_years')->pluck('start_date', 'id');
        $classes = DB::table('classes')->get()->keyBy('id');

        DB::table('payment_rates')
            ->whereNull('entry_year')
            ->whereNotNull('class_id')
            ->orderBy('id')
            ->chunkById(200, function ($rates) use ($gradeOffset, $rateYears, $classes) {
                foreach ($rates as $rate) {
                    $start = $rateYears[$rate->academic_year_id] ?? null;
                    $grade = ($classes[$rate->class_id] ?? null)?->grade;
                    if (! $start || ! $grade) {
                        continue;
                    }
                    $offset = $gradeOffset[$grade] ?? 0;
                    DB::table('payment_rates')->where('id', $rate->id)->update([
                        'entry_year' => ((int) substr((string) $start, 0, 4)) - $offset,
                    ]);
                }
            });
    }
};
