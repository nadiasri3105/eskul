<?php

namespace Tests\Feature;

use App\Exceptions\RateLockedException;
use App\Livewire\PaymentRates\Index as PaymentRatesIndex;
use App\Models\Invoice;
use App\Models\PaymentRate;
use App\Models\SchoolClass;
use App\Services\InvoiceService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\Concerns\SchoolSetup;
use Tests\TestCase;

/**
 * Butir Fase 1/4 — tarif berdasarkan tahun masuk (PRD F04, 3.7-22,
 * 6.4 keputusan 4 & 5).
 */
class PaymentRateEntryYearTest extends TestCase
{
    use RefreshDatabase, SchoolSetup;

    // -------------------------------------------------------------------------
    // 1. Tarif dipilih per angkatan (entry_year), fallback ke tarif umum
    // -------------------------------------------------------------------------

    public function test_rate_resolved_by_student_entry_year(): void
    {
        $s = $this->setUpSchool();

        // Tarif khusus angkatan 2026 dan 2025; tarif umum (250.000) sudah ada.
        PaymentRate::create([
            'payment_type_id' => $s['sppType']->id, 'academic_year_id' => $s['ay']->id,
            'entry_year' => 2026, 'amount' => 300000, 'effective_date' => '2026-07-01', 'is_active' => true,
        ]);
        PaymentRate::create([
            'payment_type_id' => $s['sppType']->id, 'academic_year_id' => $s['ay']->id,
            'entry_year' => 2025, 'amount' => 200000, 'effective_date' => '2026-07-01', 'is_active' => true,
        ]);

        // Siswa angkatan 2026 -> tarif khusus 300.000.
        $inv2026 = $this->createInvoiceForStudent($s, $s['student']->id, '2026-07');
        $this->assertSame('300000.00', (string) $inv2026->amount);

        // Siswa angkatan 2025 -> tarif khusus 200.000.
        $s['otherStudent']->update(['entry_year' => 2025]);
        $inv2025 = $this->createInvoiceForStudent($s, $s['otherStudent']->id, '2026-07');
        $this->assertSame('200000.00', (string) $inv2025->amount);

        // Siswa angkatan 2024 tanpa tarif khusus -> fallback tarif umum 250.000.
        $s['otherStudent']->update(['entry_year' => 2024]);
        $inv2024 = $this->createInvoiceForStudent($s, $s['otherStudent']->id, '2026-08');
        $this->assertSame('250000.00', (string) $inv2024->amount);
    }

    // -------------------------------------------------------------------------
    // 2. Tagihan ditolak bila tidak ada tarif untuk angkatan siswa
    // -------------------------------------------------------------------------

    public function test_invoice_fails_when_no_rate_for_entry_year(): void
    {
        $s = $this->setUpSchool();
        $s['otherStudent']->update(['entry_year' => 2024]);

        // Hapus tarif umum sehingga tidak ada tarif untuk angkatan 2024.
        $s['rate']->delete();

        try {
            $this->createInvoiceForStudent($s, $s['otherStudent']->id, '2026-07');
            $this->fail('Pembuatan tagihan tanpa tarif untuk angkatan seharusnya ditolak.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertStringContainsString('angkatan 2024', $e->errors()['amount'][0] ?? '');
        }

        $this->assertDatabaseMissing('invoices', ['student_id' => $s['otherStudent']->id]);
    }

    // -------------------------------------------------------------------------
    // 3. Nominal tarif yang sudah dipakai tagihan terkunci
    // -------------------------------------------------------------------------

    public function test_used_rate_amount_is_locked(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id, '2026-07');
        $this->assertDatabaseHas('invoices', ['id' => $invoice->id, 'payment_rate_id' => $s['rate']->id]);

        try {
            $s['rate']->update(['amount' => 999999]);
            $this->fail('Update nominal tarif terpakai seharusnya ditolak.');
        } catch (RateLockedException $e) {
            $this->assertStringContainsString('tidak dapat diubah', $e->getMessage());
        }

        // Tagihan tetap memakai snapshot nominal lama.
        $this->assertSame('250000.00', (string) $invoice->fresh()->amount);
    }

    public function test_rate_lock_rejected_on_livewire_form_with_message(): void
    {
        $s = $this->setUpSchool();
        $this->createInvoiceForStudent($s, $s['student']->id, '2026-07');

        $this->actingAs($s['bendahara']);

        Livewire::test(PaymentRatesIndex::class)
            ->call('edit', $s['rate']->id)
            ->set('amount', '999999')
            ->call('save')
            ->assertHasErrors(['amount' => 'Nominal tarif tidak dapat diubah karena sudah digunakan pada tagihan yang telah terbit. Nonaktifkan tarif ini dan buat tarif baru untuk nominal yang berbeda.']);

        $this->assertDatabaseHas('payment_rates', ['id' => $s['rate']->id, 'amount' => 250000]);
    }

    // -------------------------------------------------------------------------
    // 4. Kenaikan kelas tidak mengubah tagihan yang sudah terbit
    // -------------------------------------------------------------------------

    public function test_promotion_does_not_change_issued_invoice(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id, '2026-07');

        $classXii = SchoolClass::create([
            'name' => 'XII IPA 1', 'grade' => 'XII',
            'academic_year_id' => $s['ay']->id, 'is_active' => true,
        ]);

        // Naik kelas: pindah kelas, entry_year (angkatan) tidak berubah.
        $s['student']->update(['class_id' => $classXii->id]);
        $s['student']->refresh();

        $this->assertEquals($classXii->id, $s['student']->class_id);
        $this->assertSame(2026, $s['student']->entry_year);

        $fresh = $invoice->fresh();
        $this->assertSame('250000.00', (string) $fresh->amount);
        $this->assertSame('unpaid', $fresh->status);
        $this->assertSame('2026-07', $fresh->period);
    }

    // -------------------------------------------------------------------------
    // 5. Generate massal bisa difilter per angkatan
    // -------------------------------------------------------------------------

    public function test_bulk_generation_filters_by_entry_year(): void
    {
        $s = $this->setUpSchool();
        $s['otherStudent']->update(['entry_year' => 2025]);

        $result = app(InvoiceService::class)->generateForPeriod([
            'payment_type_id' => $s['sppType']->id,
            'academic_year_id' => $s['ay']->id,
            'period' => '2026-09',
            'due_date' => '2026-10-05',
            'entry_year' => 2026,
        ], $s['bendahara']);

        $this->assertSame(1, $result['created']);
        $this->assertDatabaseHas('invoices', ['student_id' => $s['student']->id, 'period' => '2026-09']);
        $this->assertDatabaseMissing('invoices', ['student_id' => $s['otherStudent']->id, 'period' => '2026-09']);
    }

    // -------------------------------------------------------------------------
    // 6. Backfill migrasi mengisi entry_year tanpa relasi model Eloquent
    // -------------------------------------------------------------------------

    public function test_migration_backfill_fills_entry_year_from_class_grade(): void
    {
        $s = $this->setUpSchool();

        $oldAy = \App\Models\AcademicYear::create([
            'name' => '2025/2026', 'semester' => 'Ganjil',
            'start_date' => '2025-07-01', 'end_date' => '2025-12-31', 'is_active' => false,
        ]);
        $classXi = SchoolClass::create([
            'name' => 'XI IPA 1', 'grade' => 'XI', 'academic_year_id' => $s['ay']->id, 'is_active' => true,
        ]);
        $classXii = SchoolClass::create([
            'name' => 'XII IPA 1', 'grade' => 'XII', 'academic_year_id' => $s['ay']->id, 'is_active' => true,
        ]);

        $makeStudent = fn (string $nis, ?int $classId, ?int $ayId) => \App\Models\Student::create([
            'nis' => $nis, 'name' => 'Siswa '.$nis, 'gender' => 'L',
            'class_id' => $classId, 'academic_year_id' => $ayId,
            'entry_year' => null, 'status' => 'aktif',
        ]);

        $withOldAy = $makeStudent('20260101', $s['class']->id, $oldAy->id);   // prioritas AY masuk
        $gradeX = $makeStudent('20260102', $s['class']->id, null);              // X -> 2026
        $gradeXi = $makeStudent('20260103', $classXi->id, null);                // XI -> 2025
        $gradeXii = $makeStudent('20260104', $classXii->id, null);              // XII -> 2024

        // Skema final (setelah migrasi langkah b) tidak lagi punya
        // payment_rates.class_id. Tambahkan sementara kolom warisan lama
        // supaya jalur backfill tarif berbasis kelas bisa diuji.
        Schema::table('payment_rates', function (Blueprint $table) {
            $table->unsignedBigInteger('class_id')->nullable();
        });

        // Tarif lama berbasis kelas (insert langsung; class_id tidak lagi
        // mass-assignable di model).
        $insertRate = fn (int $classId, float $amount) => DB::table('payment_rates')->insertGetId([
            'payment_type_id' => $s['sppType']->id, 'academic_year_id' => $s['ay']->id,
            'class_id' => $classId, 'entry_year' => null,
            'amount' => $amount, 'effective_date' => '2026-07-01', 'end_date' => null,
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $rateXiId = $insertRate($classXi->id, 220000);
        $rateXiiId = $insertRate($classXii->id, 210000);

        // Jalankan ulang migrasi (idempotent) — kolom sudah ada dari
        // RefreshDatabase, jadi yang dieksekusi hanyalah backfill.
        $migration = require database_path('migrations/2026_12_01_120000_add_entry_year_columns.php');
        $migration->up();

        $this->assertSame(2025, $withOldAy->fresh()->entry_year);
        $this->assertSame(2026, $gradeX->fresh()->entry_year);
        $this->assertSame(2025, $gradeXi->fresh()->entry_year);
        $this->assertSame(2024, $gradeXii->fresh()->entry_year);

        $this->assertSame(2025, (int) DB::table('payment_rates')->where('id', $rateXiId)->value('entry_year'));
        $this->assertSame(2024, (int) DB::table('payment_rates')->where('id', $rateXiiId)->value('entry_year'));

        // Tarif umum tetap NULL (berlaku semua angkatan).
        $this->assertNull($s['rate']->fresh()->entry_year);

        // Idempoten: run kedua tidak mengubah apa pun.
        $migration->up();
        $this->assertSame(2026, $gradeX->fresh()->entry_year);

        // Bersihkan kolom sementara.
        Schema::table('payment_rates', function (Blueprint $table) {
            $table->dropColumn('class_id');
        });
    }
}
