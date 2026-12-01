<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Butir 4 Fase 1 — langkah (b). HANYA dijalankan SETELAH data entry_year
 * diverifikasi benar. File ini sengaja berada di database/pending/ supaya
 * TIDAK ikut tereksekusi oleh `php artisan migrate`.
 *
 * Jalankan manual setelah verifikasi, mis.:
 *   php artisan migrate --path=database/pending/2026_12_15_000000_drop_payment_rates_class_id.php
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_rates', function (Blueprint $table) {
            // Indeks lama memuat class_id; di-drop bersama kolomnya.
            $table->dropIndex('payment_rates_payment_type_id_academic_year_id_class_id_index');
            $table->dropColumn('class_id');
        });

        // Susun ulang indeks pencarian tarif berdasarkan angkatan.
        Schema::table('payment_rates', function (Blueprint $table) {
            $table->index(['payment_type_id', 'academic_year_id', 'entry_year'], 'payment_rates_lookup_index');
        });
    }

    public function down(): void
    {
        Schema::table('payment_rates', function (Blueprint $table) {
            $table->dropIndex('payment_rates_lookup_index');
        });
        Schema::table('payment_rates', function (Blueprint $table) {
            $table->foreignId('class_id')->nullable()->constrained('classes')->nullOnDelete();
        });
        Schema::table('payment_rates', function (Blueprint $table) {
            $table->index(['payment_type_id', 'academic_year_id', 'class_id']);
        });
    }
};
