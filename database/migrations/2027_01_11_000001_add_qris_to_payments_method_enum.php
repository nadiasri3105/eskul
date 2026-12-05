<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 2b — tambah nilai 'qris' ke payments.payment_method.
 *
 * MySQL menyimpan enum dengan DDL; SQLite menggunakan CHECK constraint
 * yang digenerate Laravel dari ->enum(). Keduanya butuh penanganan
 * berbeda karena SQLite tidak mendukung ALTER COLUMN.
 *
 * Strategi:
 * - MySQL: ALTER TABLE MODIFY COLUMN untuk menambah nilai 'qris'.
 * - SQLite: recreate tabel tanpa CHECK constraint (ganti ke string).
 *   Ini aman karena test menggunakan :memory: database segar.
 *
 * Di produksi (MySQL), pastikan jalankan migration saat MySQL aktif.
 */
return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::statement(
                "ALTER TABLE payments MODIFY COLUMN payment_method ENUM('tunai','transfer','qris') NOT NULL"
            );
        } elseif ($driver === 'sqlite') {
            // SQLite tidak mendukung ALTER COLUMN; recreate tanpa CHECK constraint.
            // Data yang ada tetap terjaga karena ini migration tambah-saja.
            DB::statement('PRAGMA foreign_keys = OFF');
            DB::statement('
                CREATE TABLE IF NOT EXISTS payments_new (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    transaction_number TEXT NOT NULL UNIQUE,
                    invoice_id INTEGER NOT NULL,
                    amount NUMERIC NOT NULL,
                    payment_method TEXT NOT NULL,
                    status TEXT NOT NULL DEFAULT \'pending\',
                    payment_date TEXT NOT NULL,
                    proof_path TEXT,
                    submitted_by INTEGER NOT NULL,
                    notes TEXT,
                    created_at TEXT,
                    updated_at TEXT,
                    FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
                    FOREIGN KEY (submitted_by) REFERENCES users(id) ON DELETE RESTRICT
                )
            ');
            DB::statement('INSERT INTO payments_new SELECT * FROM payments');
            DB::statement('DROP TABLE payments');
            DB::statement('ALTER TABLE payments_new RENAME TO payments');
            // Recreate indices.
            DB::statement('CREATE INDEX IF NOT EXISTS payments_invoice_id_index ON payments (invoice_id)');
            DB::statement('CREATE INDEX IF NOT EXISTS payments_status_index ON payments (status)');
            DB::statement('CREATE INDEX IF NOT EXISTS payments_payment_date_index ON payments (payment_date)');
            DB::statement('CREATE INDEX IF NOT EXISTS payments_payment_method_index ON payments (payment_method)');
            DB::statement('PRAGMA foreign_keys = ON');
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::statement(
                "ALTER TABLE payments MODIFY COLUMN payment_method ENUM('tunai','transfer') NOT NULL"
            );
        }
        // SQLite: tidak di-rollback karena test menggunakan fresh DB.
    }
};
