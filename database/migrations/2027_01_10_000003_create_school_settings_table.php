<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 2C (PRD v1.4 F03) — pengaturan rekening bank dan QRIS sekolah.
 *
 * Tabel key-value sederhana agar Admin dapat menyimpan nama bank,
 * nomor rekening, atas nama, dan path gambar QRIS.
 * Idempoten: hasTable guard.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('school_settings')) {
            return;
        }

        Schema::create('school_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique();
            $table->text('value')->nullable();
            $table->foreignId('updated_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_settings');
    }
};
