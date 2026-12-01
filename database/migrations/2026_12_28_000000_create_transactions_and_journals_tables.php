<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fase 3 Butir 2 (PRD F09 dan F10) — transaksi keuangan dan jurnal.
     *
     * Tiga tabel: transactions (transaksi input Bendahara, status draft/
     * posted), journal_entries (jurnal per transaksi yang diposting),
     * journal_entry_lines (baris debit/kredit jurnal).
     *
     * - Status disimpan sebagai string (bukan enum DB) agar aman di SQLite
     *   test; validasi nilai ada di App\Enums\TransactionStatus.
     * - Uang DECIMAL(12,2).
     * - FK ke chart_of_accounts pakai restrict supaya akun yang dipakai
     *   transaksi/jurnal tidak bisa dihapus lewat DB (backstop; penolakan
     *   ramah sudah ditangani model dan komponen).
     * - Idempoten: hasTable guard, aman diulang di SQLite dan MySQL.
     */
    public function up(): void
    {
        if (! Schema::hasTable('transactions')) {
            Schema::create('transactions', function (Blueprint $table) {
                $table->id();
                $table->string('transaction_number', 40)->unique();
                $table->string('transaction_type', 30)->default('umum'); // umum / spp_tunai
                $table->date('transaction_date');
                $table->text('description')->nullable();
                $table->decimal('amount', 12, 2);
                $table->string('status', 20)->default('draft'); // draft / posted
                $table->unsignedBigInteger('debit_account_id');
                $table->unsignedBigInteger('credit_account_id');
                $table->foreignId('payment_id')->nullable()
                    ->constrained('payments')->nullOnDelete();
                $table->foreignId('created_by')->constrained('users');
                $table->foreignId('posted_by')->nullable()
                    ->constrained('users')->nullOnDelete();
                $table->timestamp('posted_at')->nullable();
                $table->timestamps();

                $table->foreign('debit_account_id')
                    ->references('id')->on('chart_of_accounts')->restrictOnDelete();
                $table->foreign('credit_account_id')
                    ->references('id')->on('chart_of_accounts')->restrictOnDelete();

                $table->index('transaction_type');
                $table->index('transaction_date');
                $table->index('status');
                $table->index('debit_account_id');
                $table->index('credit_account_id');
                $table->index('payment_id');
            });
        }

        if (! Schema::hasTable('journal_entries')) {
            Schema::create('journal_entries', function (Blueprint $table) {
                $table->id();
                $table->foreignId('transaction_id')
                    ->constrained('transactions')->cascadeOnDelete();
                $table->date('entry_date');
                $table->text('description')->nullable();
                $table->timestamps();

                $table->unique('transaction_id'); // satu jurnal per transaksi
                $table->index('entry_date');
            });
        }

        if (! Schema::hasTable('journal_entry_lines')) {
            Schema::create('journal_entry_lines', function (Blueprint $table) {
                $table->id();
                $table->foreignId('journal_entry_id')
                    ->constrained('journal_entries')->cascadeOnDelete();
                $table->unsignedBigInteger('chart_of_account_id');
                $table->decimal('debit', 12, 2)->default(0);
                $table->decimal('credit', 12, 2)->default(0);
                $table->timestamps();

                $table->foreign('chart_of_account_id')
                    ->references('id')->on('chart_of_accounts')->restrictOnDelete();

                $table->index(['journal_entry_id']);
                $table->index('chart_of_account_id');
            });
        }
    }

    public function down(): void
    {
        // Tabel baru milik butir ini; drop hanya menyentuh tiga tabel ini.
        Schema::dropIfExists('journal_entry_lines');
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('transactions');
    }
};
