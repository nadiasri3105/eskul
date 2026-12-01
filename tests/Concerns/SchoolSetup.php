<?php

namespace Tests\Concerns;

use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\ChartOfAccount;
use App\Models\Guardian;
use App\Models\PaymentRate;
use App\Models\PaymentType;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;

trait SchoolSetup
{
    /**
     * Create the base school dataset shared across tests.
     *
     * @return array<string, mixed>
     */
    protected function setUpSchool(): array
    {
        $standardAccounts = $this->ensureStandardAccounts();

        $ay = AcademicYear::create([
            'name' => '2026/2027', 'semester' => 'Ganjil',
            'start_date' => '2026-07-01', 'end_date' => '2026-12-31', 'is_active' => true,
        ]);

        $class = SchoolClass::create([
            'name' => 'X IPA 1', 'grade' => 'X',
            'academic_year_id' => $ay->id, 'is_active' => true,
        ]);

        $sppType = PaymentType::create(['name' => 'SPP Bulanan', 'description' => 'SPP', 'is_active' => true]);
        $rate = PaymentRate::create([
            'payment_type_id' => $sppType->id, 'academic_year_id' => $ay->id,
            'class_id' => null, 'amount' => 250000, 'effective_date' => '2026-07-01', 'is_active' => true,
        ]);

        $admin = User::factory()->admin()->create();
        $bendahara = User::factory()->bendahara()->create();
        $kepala = User::factory()->kepalaSekolah()->create();
        $waliUser = User::factory()->wali()->create();
        $otherWaliUser = User::factory()->wali()->create();

        $guardian = Guardian::create(['user_id' => $waliUser->id, 'phone' => '0811', 'address' => 'Jl. A']);
        $otherGuardian = Guardian::create(['user_id' => $otherWaliUser->id, 'phone' => '0812', 'address' => 'Jl. B']);

        $student = Student::create([
            'nis' => '20260001', 'name' => 'Andi Saputra', 'gender' => 'L',
            'class_id' => $class->id, 'academic_year_id' => $ay->id, 'entry_year' => 2026, 'status' => 'aktif',
            'address' => 'Jl. A', 'phone' => '081',
        ]);
        $otherStudent = Student::create([
            'nis' => '20260002', 'name' => 'Bunga Citra', 'gender' => 'P',
            'class_id' => $class->id, 'academic_year_id' => $ay->id, 'entry_year' => 2026, 'status' => 'aktif',
        ]);
        $guardian->students()->attach($student->id, ['relationship' => 'Ayah']);
        $otherGuardian->students()->attach($otherStudent->id, ['relationship' => 'Ibu']);

        return compact('ay', 'class', 'sppType', 'rate', 'admin', 'bendahara', 'kepala', 'waliUser', 'otherWaliUser', 'guardian', 'otherGuardian', 'student', 'otherStudent') + $standardAccounts;
    }

    /**
     * Akun standar untuk jurnal otomatis SPP (Fase 3 Butir 3).
     *
     * Kode sama dengan ChartOfAccountsSeeder: Kas 1-1000, Bank 1-1100,
     * Pendapatan SPP 4-4000. Dipakai PaymentService saat mencatat SPP
     * tunai dan memverifikasi transfer, jadi semua test yang memakai
     * trait ini otomatis punya akun yang dibutuhkan.
     *
     * @return array{kas: ChartOfAccount, bank: ChartOfAccount, pendapatanSpp: ChartOfAccount}
     */
    protected function ensureStandardAccounts(): array
    {
        $kas = ChartOfAccount::updateOrCreate(
            ['code' => '1-1000'],
            [
                'name' => 'Kas',
                'type' => 'aset',
                'normal_balance' => ChartOfAccount::normalBalanceFor('aset')->value,
                'is_active' => true,
            ],
        );

        $bank = ChartOfAccount::updateOrCreate(
            ['code' => '1-1100'],
            [
                'name' => 'Bank',
                'type' => 'aset',
                'normal_balance' => ChartOfAccount::normalBalanceFor('aset')->value,
                'is_active' => true,
            ],
        );

        $pendapatanSpp = ChartOfAccount::updateOrCreate(
            ['code' => '4-4000'],
            [
                'name' => 'Pendapatan SPP',
                'type' => 'pendapatan',
                'normal_balance' => ChartOfAccount::normalBalanceFor('pendapatan')->value,
                'is_active' => true,
            ],
        );

        return compact('kas', 'bank', 'pendapatanSpp');
    }

    protected function createInvoiceForStudent(array $s, int $studentId, string $period = '2026-07', ?float $amount = null): \App\Models\Invoice
    {
        return app(\App\Services\InvoiceService::class)->create([
            'student_id' => $studentId,
            'payment_type_id' => $s['sppType']->id,
            'academic_year_id' => $s['ay']->id,
            'period' => $period,
            'due_date' => now()->addMonths(2)->format('Y-m-d'), // always future
            'amount' => $amount,
        ], $s['bendahara']);
    }
}
