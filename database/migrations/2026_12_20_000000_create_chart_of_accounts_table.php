<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fase 3 Butir 1 (PRD F06) — Chart of Accounts.
     *
     * Tipe dan saldo normal disimpan sebagai string biasa (bukan enum DB)
     * agar aman di SQLite test. Validasi nilai ada di backend
     * (App\Enums\AccountType + komponen Livewire).
     */
    public function up(): void
    {
        if (Schema::hasTable('chart_of_accounts')) {
            return;
        }

        Schema::create('chart_of_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique(); // mis. 1-1000
            $table->string('name', 120);
            $table->string('type', 20);           // aset/kewajiban/ekuitas/pendapatan/beban
            $table->string('normal_balance', 10); // debit/kredit
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('type');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        // Tabel baru milik butir ini; dropIfExists hanya menyentuh tabel ini.
        Schema::dropIfExists('chart_of_accounts');
    }
};
