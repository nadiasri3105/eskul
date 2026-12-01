<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 3 Butir 3 (PRD F09, aturan 3.7 nomor 21) — jaminan satu
 * transaksi per pembayaran: unique index pada transactions.payment_id.
 *
 * - Kolom payment_id nullable; NULL tidak dibatasi unique (benar:
 *   transaksi "umum" tidak terhubung pembayaran).
 * - Idempoten: nama index dicek lewat Schema::getIndexes, aman
 *   diulang di SQLite dan MySQL, tanpa drop kolom/tabel.
 * - Bila ditemukan payment_id duplikat historis, migrasi berhenti
 *   dengan pesan jelas (tidak ada data yang diubah/dihapus).
 */
return new class extends Migration
{
    public const INDEX_NAME = 'transactions_payment_id_unique';

    public function up(): void
    {
        if (! Schema::hasTable('transactions') || ! Schema::hasColumn('transactions', 'payment_id')) {
            return;
        }

        $duplicates = DB::table('transactions')
            ->whereNotNull('payment_id')
            ->select('payment_id', DB::raw('count(*) as total'))
            ->groupBy('payment_id')
            ->having('total', '>', 1)
            ->pluck('total', 'payment_id');

        if ($duplicates->isNotEmpty()) {
            throw new RuntimeException(
                'Tidak dapat memasang unique index transactions.payment_id: ditemukan payment_id duplikat '
                .$duplicates->map(fn ($total, $paymentId) => "payment {$paymentId} ({$total} transaksi)")->implode(', ')
                .'. Perbaiki duplikasi data terlebih dahulu secara manual.'
            );
        }

        $exists = collect(Schema::getIndexes('transactions'))
            ->contains(fn (array $index) => ($index['name'] ?? '') === self::INDEX_NAME);

        if (! $exists) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->unique('payment_id', self::INDEX_NAME);
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('transactions') || ! Schema::hasColumn('transactions', 'payment_id')) {
            return;
        }

        $exists = collect(Schema::getIndexes('transactions'))
            ->contains(fn (array $index) => ($index['name'] ?? '') === self::INDEX_NAME);

        if ($exists) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->dropUnique(self::INDEX_NAME);
            });
        }
    }
};
