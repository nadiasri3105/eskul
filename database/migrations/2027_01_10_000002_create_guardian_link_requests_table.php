<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 1c (PRD v1.4 F01, §6.3 no. 5) — permintaan penautan wali-siswa
 * dari pendaftaran mandiri Orang Tua/Wali.
 *
 * Alur: Orang Tua mendaftar dan memilih nama siswa → satu baris per
 * siswa yang dipilih dibuat di sini dengan status 'pending' → Admin
 * mengonfirmasi (approved) atau menolak (rejected) → jika disetujui,
 * sistem menambahkan baris ke guardian_student.
 *
 * Kolom:
 *   guardian_id  — wali yang mendaftar (FK ke guardians, cascade delete)
 *   student_id   — siswa yang diminta ditautkan (FK ke students,
 *                  cascade delete; siswa tidak dihapus, tapi jaga-jaga)
 *   status       — 'pending' | 'approved' | 'rejected'
 *   notes        — catatan Admin saat menolak (opsional)
 *   reviewed_by  — user Admin yang memutuskan (nullable FK ke users)
 *   reviewed_at  — waktu keputusan
 *
 * Kendali duplikat: satu permintaan aktif (pending/approved) per pasang
 * guardian-student ditegakkan via unique index partial-like: unique pada
 * (guardian_id, student_id) saja tidak cukup karena pasangan boleh
 * muncul lagi setelah ditolak. Kendali "satu pending aktif" ditegakkan
 * di GuardianLinkRequest::hasPending() pada service/komponen, bukan
 * di DB unique index (agar portabel SQLite↔MySQL).
 *
 * Idempoten: hasTable guard.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('guardian_link_requests')) {
            return;
        }

        Schema::create('guardian_link_requests', function (Blueprint $table) {
            $table->id();

            $table->foreignId('guardian_id')
                ->constrained('guardians')
                ->cascadeOnDelete();

            $table->foreignId('student_id')
                ->constrained('students')
                ->cascadeOnDelete();

            // 'pending' | 'approved' | 'rejected'
            $table->string('status', 20)->default('pending');

            $table->text('notes')->nullable()
                ->comment('Catatan penolakan dari Admin');

            $table->foreignId('reviewed_by')->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('reviewed_at')->nullable();

            $table->timestamps();

            // Indeks untuk query cepat per status dan per wali.
            $table->index(['guardian_id', 'status']);
            $table->index(['student_id', 'status']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guardian_link_requests');
    }
};
