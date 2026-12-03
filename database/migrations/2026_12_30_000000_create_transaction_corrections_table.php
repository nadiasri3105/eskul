<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fase 4 Butir 1 (PRD workflow C, rule 13–15, 17) — pengajuan
     * koreksi transaksi posted dan persetujuan Kepala Sekolah.
     *
     * - Murni aditif: tabel baru, tanpa drop kolom/tabel.
     * - Status disimpan string (bukan enum DB) agar aman di SQLite test;
     *   validasi nilai ada di App\Enums\CorrectionStatus.
     * - data_before/data_after JSON (TEXT di SQLite, JSON di MySQL).
     * - FK reversal/replacement ke transactions nullOnDelete: transaksi
     *   posted tidak bisa dihapus, jadi praktis tidak pernah null.
     * - "Satu pengajuan aktif per transaksi" ditegakkan di
     *   CorrectionService lewat lockForUpdate + re-cek (partial unique
     *   index tidak portabel ke MySQL).
     */
    public function up(): void
    {
        if (Schema::hasTable('transaction_corrections')) {
            return;
        }

        Schema::create('transaction_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')
                ->constrained('transactions')->restrictOnDelete();
            $table->text('reason');
            $table->json('data_before');
            $table->json('data_after')->nullable();
            $table->string('status', 20)->default('diajukan'); // diajukan / disetujui / ditolak
            $table->foreignId('proposed_by')->constrained('users');
            $table->foreignId('reviewed_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('reversal_transaction_id')->nullable()
                ->constrained('transactions')->nullOnDelete();
            $table->foreignId('replacement_transaction_id')->nullable()
                ->constrained('transactions')->nullOnDelete();
            $table->timestamps();

            $table->index(['transaction_id', 'status']);
            $table->index('status');
            $table->index('proposed_by');
        });
    }

    public function down(): void
    {
        // Tabel milik butir ini saja; tidak menyentuh tabel lain.
        Schema::dropIfExists('transaction_corrections');
    }
};
