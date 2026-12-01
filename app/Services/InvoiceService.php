<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Invoice;
use App\Models\PaymentType;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    /**
     * Resolve the applicable rate for a payment type / academic year / class.
     * Prefers a class-specific rate, falling back to a general (class_id NULL) rate.
     */
    public function resolveRate(int $paymentTypeId, int $academicYearId, ?int $classId): ?\App\Models\PaymentRate
    {
        $today = now()->toDateString();

        $base = \App\Models\PaymentRate::query()
            ->where('payment_type_id', $paymentTypeId)
            ->where('academic_year_id', $academicYearId)
            ->where('is_active', true)
            ->where('effective_date', '<=', $today)
            ->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $today));

        if ($classId) {
            $classRate = (clone $base)->where('class_id', $classId)->latest('id')->first();
            if ($classRate) {
                return $classRate;
            }
        }

        return (clone $base)->whereNull('class_id')->latest('id')->first();
    }

    /**
     * Create a single invoice. Snapshots the rate amount at creation time.
     *
     * @throws \Illuminate\Validation\ValidationException on duplicate or missing rate.
     */
    public function create(array $data, User $creator): Invoice
    {
        return DB::transaction(function () use ($data, $creator) {
            $student = Student::findOrFail($data['student_id']);
            $paymentTypeId = $data['payment_type_id'];
            $academicYearId = $data['academic_year_id'];
            $period = $data['period'];

            // Duplicate guard (unique constraint is the backstop).
            $exists = Invoice::where('student_id', $student->id)
                ->where('payment_type_id', $paymentTypeId)
                ->where('period', $period)
                ->exists();
            if ($exists) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'period' => 'Tagihan untuk siswa, jenis pembayaran, dan periode ini sudah ada.',
                ]);
            }

            // Resolve amount: explicit override or snapshot from applicable rate.
            if (isset($data['amount']) && $data['amount'] !== null && $data['amount'] !== '') {
                $amount = $data['amount'];
            } else {
                $rate = $this->resolveRate($paymentTypeId, $academicYearId, $student->class_id);
                if (! $rate) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'amount' => 'Tarif untuk jenis pembayaran, tahun ajaran, dan kelas ini tidak ditemukan. Silakan tentukan nominal secara manual atau buat tarif terlebih dahulu.',
                    ]);
                }
                $amount = $rate->amount;
            }

            $amount = (float) $amount;
            if ($amount <= 0) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'amount' => 'Nominal tagihan harus lebih dari 0.',
                ]);
            }

            try {
                $invoice = Invoice::create([
                    'invoice_number' => $this->generateInvoiceNumber(),
                    'student_id' => $student->id,
                    'payment_type_id' => $paymentTypeId,
                    'academic_year_id' => $academicYearId,
                    'period' => $period,
                    'amount' => $amount,
                    'due_date' => $data['due_date'],
                    'paid_amount' => 0,
                    'remaining_amount' => $amount,
                    'status' => 'unpaid',
                    'notes' => $data['notes'] ?? null,
                    'created_by' => $creator->id,
                ]);
            } catch (QueryException $e) {
                // Integrity constraint (duplicate) — surface friendly message.
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'period' => 'Tagihan untuk siswa, jenis pembayaran, dan periode ini sudah ada.',
                ]);
            }

            AuditLogger::log(
                'create_invoice',
                $invoice,
                "Membuat tagihan {$invoice->invoice_number} untuk {$student->name} ({$period}).",
                $creator,
            );

            return $invoice;
        });
    }

    /**
     * Generate invoices for all active students (optionally limited to a class)
     * for a given period. Skips students who already have an invoice for that
     * student/payment_type/period combination.
     *
     * @return array{created: int, skipped: int}
     */
    public function generateForPeriod(array $data, User $creator): array
    {
        $paymentTypeId = $data['payment_type_id'];
        $academicYearId = $data['academic_year_id'];
        $period = $data['period'];
        $dueDate = $data['due_date'];
        $classId = $data['class_id'] ?? null;

        $students = Student::query()
            ->where('status', 'aktif')
            ->when($classId, fn ($q) => $q->where('class_id', $classId))
            ->orderBy('name')
            ->get();

        $created = 0;
        $skipped = 0;

        foreach ($students as $student) {
            $exists = Invoice::where('student_id', $student->id)
                ->where('payment_type_id', $paymentTypeId)
                ->where('period', $period)
                ->exists();
            if ($exists) {
                $skipped++;
                continue;
            }

            try {
                $this->create([
                    'student_id' => $student->id,
                    'payment_type_id' => $paymentTypeId,
                    'academic_year_id' => $academicYearId,
                    'period' => $period,
                    'due_date' => $dueDate,
                    'notes' => $data['notes'] ?? null,
                ], $creator);
                $created++;
            } catch (\Illuminate\Validation\ValidationException $e) {
                $skipped++;
            }
        }

        AuditLogger::log(
            'generate_invoices',
            null,
            "Generate massal tagihan periode {$period}: {$created} dibuat, {$skipped} dilewati.",
            $creator,
        );

        return ['created' => $created, 'skipped' => $skipped];
    }

    protected function generateInvoiceNumber(): string
    {
        $prefix = 'INV-'.now()->format('Ym').'-';
        $seq = Invoice::where('invoice_number', 'like', $prefix.'%')->count() + 1;
        $number = $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
        while (Invoice::where('invoice_number', $number)->exists()) {
            $seq++;
            $number = $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
        }

        return $number;
    }
}
