<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->unique();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('payment_type_id')->constrained('payment_types')->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->string('period'); // e.g. "2024-07" (SPP bulanan) atau "Ganjil" (kegiatan)
            $table->decimal('amount', 12, 2); // snapshot tarif saat dibuat
            $table->date('due_date');
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('remaining_amount', 12, 2)->default(0);
            $table->enum('status', ['unpaid', 'partial', 'paid', 'overdue'])->default('unpaid');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            // Tagihan tidak boleh ganda untuk siswa, jenis pembayaran, dan periode yang sama
            $table->unique(['student_id', 'payment_type_id', 'period'], 'uniq_invoice_student_type_period');
            $table->index('status');
            $table->index('academic_year_id');
            $table->index('due_date');
            $table->index('period');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
