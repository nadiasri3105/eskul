<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Butir 4 Fase 1 — langkah (b): hapus payment_rates.class_id setelah data
 * entry_year diverifikasi. Jalur MySQL sudah tercatat sukses dan TIDAK
 * diubah.
 *
 * SQLite (driver test) tidak mendukung DROP FOREIGN KEY by name, jadi
 * jalurnya: hapus indeks komposit lama, lalu dropColumn. dropColumn pada
 * SQLite >= 3.35 bersifat native; karena kolom masih terikat klausa
 * foreign key di definisi tabel, native drop bisa ditolak — bila itu
 * terjadi, tabel dibangun ulang tanpa class_id (create-copy-drop-rename)
 * lalu semua indeks dipasang ulang. Hasil akhirnya identik di kedua
 * driver: payment_rates tanpa class_id, dengan entry_year dan indeks
 * lookup. Setiap langkah dicek dulu supaya aman dijalankan ulang.
 */
return new class extends Migration
{
    /** Nama indeks lama (komposit, memuat class_id) — buatan bawaan Laravel. */
    protected string $oldIndex = 'payment_rates_payment_type_id_academic_year_id_class_id_index';

    /** Nama foreign key class_id — buatan bawaan Laravel (MySQL). */
    protected string $classFk = 'payment_rates_class_id_foreign';

    /** Nama indeks pengganti (berbasis entry_year). */
    protected string $newIndex = 'payment_rates_lookup_index';

    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $this->upSqlite();

            return;
        }

        // --- MySQL: jalur asli, tidak diubah --------------------------------

        // (a) Indeks baru berbasis angkatan lebih dulu, bila belum ada.
        if (! Schema::hasIndex('payment_rates', $this->newIndex)) {
            Schema::table('payment_rates', function (Blueprint $table) {
                $table->index(['payment_type_id', 'academic_year_id', 'entry_year'], $this->newIndex);
            });
        }

        // (b) Hapus FK class_id bila masih terpasang (dicek, bukan ditebak).
        if ($this->hasForeignKey()) {
            Schema::table('payment_rates', function (Blueprint $table) {
                $table->dropForeign($this->classFk);
            });
        }

        // (c) Hapus indeks lama yang memuat class_id (kini sudah tidak
        //     dibutuhkan FK mana pun, jadi tidak error 1553).
        if (Schema::hasIndex('payment_rates', $this->oldIndex)) {
            Schema::table('payment_rates', function (Blueprint $table) {
                $table->dropIndex($this->oldIndex);
            });
        }

        // (d) Hapus kolom class_id.
        if (Schema::hasColumn('payment_rates', 'class_id')) {
            Schema::table('payment_rates', function (Blueprint $table) {
                $table->dropColumn('class_id');
            });
        }
    }

    /**
     * Jalur SQLite: tanpa dropForeign by name.
     */
    protected function upSqlite(): void
    {
        if (! Schema::hasColumn('payment_rates', 'class_id')) {
            $this->ensureSqliteIndexes();

            return;
        }

        // Hapus indeks komposit lama bila masih ada (SQLite menolak
        // DROP COLUMN pada kolom yang masih terindeks).
        if (Schema::hasIndex('payment_rates', $this->oldIndex)) {
            Schema::table('payment_rates', function (Blueprint $table) {
                $table->dropIndex($this->oldIndex);
            });
        }

        if (Schema::hasColumn('payment_rates', 'class_id')) {
            try {
                Schema::table('payment_rates', function (Blueprint $table) {
                    $table->dropColumn('class_id');
                });
            } catch (\Throwable $e) {
                // Native DROP COLUMN ditolak karena kolom masih terikat
                // klausa foreign key; bangun ulang tabel tanpa class_id.
                $this->rebuildWithoutClassId();
            }
        }

        $this->ensureSqliteIndexes();
    }

    /**
     * Pastikan semua indeks payment_rates ada (dipanggil setelah
     * drop/rebuild, karena rebuild membuat ulang tabel kosong indeks).
     */
    protected function ensureSqliteIndexes(): void
    {
        $indexes = [
            'payment_rates_lookup_index' => fn (Blueprint $table) => $table->index(
                ['payment_type_id', 'academic_year_id', 'entry_year'], 'payment_rates_lookup_index'),
            'payment_rates_entry_year_index' => fn (Blueprint $table) => $table->index('entry_year'),
            'payment_rates_effective_date_index' => fn (Blueprint $table) => $table->index('effective_date'),
            'payment_rates_is_active_index' => fn (Blueprint $table) => $table->index('is_active'),
        ];

        foreach ($indexes as $name => $definition) {
            if (! Schema::hasIndex('payment_rates', $name)) {
                Schema::table('payment_rates', $definition);
            }
        }
    }

    /**
     * Bangun ulang payment_rates tanpa class_id (create-copy-drop-rename).
     * Skema target identik dengan hasil migrasi create + add_entry_year
     * dikurangi class_id. PRAGMA foreign_keys dimatikan sementara agar
     * DROP TABLE induk tidak diblokir FK invoices.payment_rate_id.
     */
    protected function rebuildWithoutClassId(): void
    {
        $fkEnabled = (bool) (DB::selectOne('pragma foreign_keys')->foreign_keys ?? 0);
        DB::statement('pragma foreign_keys = off');

        DB::statement(
            'create table "payment_rates__temp__" (
                "id" integer primary key autoincrement not null,
                "payment_type_id" integer not null,
                "academic_year_id" integer not null,
                "entry_year" integer,
                "amount" numeric not null,
                "effective_date" text not null,
                "end_date" text,
                "is_active" integer not null default 1,
                "created_at" datetime,
                "updated_at" datetime,
                foreign key ("payment_type_id") references "payment_types" ("id") on delete cascade,
                foreign key ("academic_year_id") references "academic_years" ("id") on delete cascade
            )'
        );

        DB::statement(
            'insert into "payment_rates__temp__" ("id", "payment_type_id", "academic_year_id", "entry_year", "amount", "effective_date", "end_date", "is_active", "created_at", "updated_at")
            select "id", "payment_type_id", "academic_year_id", "entry_year", "amount", "effective_date", "end_date", "is_active", "created_at", "updated_at" from "payment_rates"'
        );

        DB::statement('drop table "payment_rates"');
        DB::statement('alter table "payment_rates__temp__" rename to "payment_rates"');

        DB::statement('pragma foreign_keys = '.($fkEnabled ? 'on' : 'off'));
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            // SQLite: kembalikan kolom tanpa FK (grammar tidak bisa menambah
            // constraint ke tabel yang sudah ada).
            if (! Schema::hasColumn('payment_rates', 'class_id')) {
                Schema::table('payment_rates', function (Blueprint $table) {
                    $table->unsignedBigInteger('class_id')->nullable();
                });
            }
        } else {
            // MySQL: kembalikan kolom + FK-nya, atau pasang ulang FK saja.
            if (! Schema::hasColumn('payment_rates', 'class_id')) {
                Schema::table('payment_rates', function (Blueprint $table) {
                    $table->foreignId('class_id')->nullable()->constrained('classes')->nullOnDelete();
                });
            } elseif (! $this->hasForeignKey()) {
                Schema::table('payment_rates', function (Blueprint $table) {
                    $table->foreign('class_id')->references('id')->on('classes')->nullOnDelete();
                });
            }
        }

        // Kembalikan indeks lama bila belum ada (kedua driver).
        if (! Schema::hasIndex('payment_rates', $this->oldIndex)) {
            Schema::table('payment_rates', function (Blueprint $table) {
                $table->index(['payment_type_id', 'academic_year_id', 'class_id'], $this->oldIndex);
            });
        }

        // Hapus indeks baru bila masih ada (kedua driver).
        if (Schema::hasIndex('payment_rates', $this->newIndex)) {
            Schema::table('payment_rates', function (Blueprint $table) {
                $table->dropIndex($this->newIndex);
            });
        }
    }

    /**
     * Apakah FK class_id masih terpasang pada payment_rates (jalur MySQL).
     * Memakai daftar FK aktual dari skema (Schema::getForeignKeys).
     * Di Laravel 12 hasilnya array asosiatif, jadi akses via array key.
     */
    protected function hasForeignKey(): bool
    {
        $foreignKeys = Schema::getForeignKeys('payment_rates');

        foreach ($foreignKeys as $definition) {
            $name = (string) ($definition['name'] ?? '');
            if ($name === $this->classFk) {
                return true;
            }
        }

        // Fallback: cocokkan berdasarkan kolom (beberapa driver menamai FK beda).
        foreach ($foreignKeys as $definition) {
            $columns = (array) ($definition['columns'] ?? []);
            if (in_array('class_id', $columns, true)) {
                return true;
            }
        }

        return false;
    }
};
