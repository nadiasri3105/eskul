<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PRD v1.5 F16 — Jurnal Pembalik (Reversal Request).
     *
     * Alur: Draft → Diajukan → Disetujui / Ditolak / Dibatalkan.
     * Satu jurnal hanya bisa dibalik satu kali (unik pada source_journal_entry_id
     * untuk status Diajukan/Disetujui).
     */
    public function up(): void
    {
        if (Schema::hasTable('reversal_requests')) {
            return;
        }

        Schema::create('reversal_requests', function (Blueprint $table) {
            $table->id();

            // Jurnal yang akan dibalik
            $table->foreignId('source_journal_entry_id')
                ->constrained('journal_entries')
                ->restrictOnDelete();

            // Jurnal pembalik yang sudah diposting (diisi saat disetujui)
            $table->foreignId('reversal_journal_entry_id')
                ->nullable()
                ->constrained('journal_entries')
                ->nullOnDelete();

            $table->date('reversal_date');
            $table->text('reason');

            // Status: draft, diajukan, disetujui, ditolak, dibatalkan
            $table->string('status', 20)->default('draft');

            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();

            $table->timestamps();

            $table->index('status');
            $table->index('source_journal_entry_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reversal_requests');
    }
};
