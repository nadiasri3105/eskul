<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PRD v1.5 F12 — Tutup Buku.
     *
     * Setiap baris mewakili satu periode (kombinasi academic_year_id + month)
     * yang sudah ditutup. Kombinasi keduanya unik.
     */
    public function up(): void
    {
        if (Schema::hasTable('period_closings')) {
            return;
        }

        Schema::create('period_closings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('academic_year_id')
                ->constrained('academic_years')
                ->restrictOnDelete();

            // Format: 'YYYY-MM' (bulan kalender tutup buku)
            $table->string('month', 7);

            $table->foreignId('closed_by')
                ->constrained('users');

            $table->timestamp('closed_at');

            $table->text('notes')->nullable();

            $table->timestamps();

            // Satu periode hanya boleh ditutup satu kali
            $table->unique(['academic_year_id', 'month'], 'period_closings_period_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('period_closings');
    }
};
