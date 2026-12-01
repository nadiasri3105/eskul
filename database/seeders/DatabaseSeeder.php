<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentType;
use App\Models\PaymentVerification;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Ensure storage dirs exist and clean previous proofs.
        Storage::disk('local')->makeDirectory('proofs');

        $invoiceService = app(InvoiceService::class);
        $paymentService = app(PaymentService::class);

        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        $truncate = ['activity_logs', 'payment_verifications', 'payments', 'invoices', 'guardian_student', 'students', 'guardians', 'payment_rates', 'payment_types', 'classes', 'academic_years', 'users'];
        foreach ($truncate as $t) {
            DB::table($t)->truncate();
        }
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        // ----------------------------------------------------------------
        // Chart of accounts (Fase 3 Butir 1). Dijalankan SESUDAH truncate;
        // chart_of_accounts sengaja TIDAK ada di daftar truncate di atas
        // agar data pembukuan tidak pernah terhapus.
        // ----------------------------------------------------------------
        $this->call(ChartOfAccountsSeeder::class);

        // ----------------------------------------------------------------
        // Users
        // ----------------------------------------------------------------
        // Admin: pengelola data induk (PRD 2.2, 6.3 no. 1B). firstOrCreate
        // agar aman dijalankan ulang.
        $admin = User::firstOrCreate(
            ['email' => 'admin@smait.sch.id'],
            [
                'name' => 'Admin Sekolah',
                'password' => bcrypt('password'),
                'role' => Role::Admin->value,
                'email_verified_at' => now(),
            ]
        );

        $bendahara = User::create([
            'name' => 'Ibu Siti Rahmawati',
            'email' => 'bendahara@smait.sch.id',
            'password' => bcrypt('password'),
            'role' => Role::Bendahara->value,
            'email_verified_at' => now(),
        ]);

        $kepala = User::create([
            'name' => 'Bapak Drs. H. Ahmad Fauzi, M.Pd',
            'email' => 'kepala@smait.sch.id',
            'password' => bcrypt('password'),
            'role' => Role::KepalaSekolah->value,
            'email_verified_at' => now(),
        ]);

        $waliNames = [
            ['Bapak Budi Santoso', 'wali1@smait.sch.id'],
            ['Ibu Dewi Lestari', 'wali2@smait.sch.id'],
            ['Bapak Eko Prasetyo', 'wali3@smait.sch.id'],
            ['Ibu Fitri Handayani', 'wali4@smait.sch.id'],
            ['Bapak Gunawan Wibowo', 'wali5@smait.sch.id'],
            ['Ibu Hartini Sari', 'wali6@smait.sch.id'],
        ];
        $walis = collect();
        foreach ($waliNames as [$name, $email]) {
            $u = User::create([
                'name' => $name,
                'email' => $email,
                'password' => bcrypt('password'),
                'role' => Role::Wali->value,
                'email_verified_at' => now(),
            ]);
            $walis->push($u);
        }

        // ----------------------------------------------------------------
        // Academic Year + Classes
        // ----------------------------------------------------------------
        $ay = AcademicYear::create([
            'name' => '2026/2027',
            'semester' => 'Ganjil',
            'start_date' => '2026-07-01',
            'end_date' => '2026-12-31',
            'is_active' => true,
        ]);

        $classData = [
            ['X IPA 1', 'X'],
            ['XI IPA 1', 'XI'],
            ['XII IPA 1', 'XII'],
        ];
        $classes = collect();
        foreach ($classData as [$name, $grade]) {
            $classes->push(SchoolClass::create([
                'name' => $name, 'grade' => $grade,
                'academic_year_id' => $ay->id, 'is_active' => true,
            ]));
        }

        // ----------------------------------------------------------------
        // Payment Types + Rates
        // ----------------------------------------------------------------
        $sppType = PaymentType::create(['name' => 'SPP Bulanan', 'description' => 'Sumbangan Pengembangan Pendidikan bulanan', 'is_active' => true]);
        $kegiatanType = PaymentType::create(['name' => 'Uang Kegiatan', 'description' => 'Uang kegiatan semester ganjil', 'is_active' => true]);

        \App\Models\PaymentRate::create([
            'payment_type_id' => $sppType->id, 'academic_year_id' => $ay->id,
            'entry_year' => null, 'amount' => 250000, 'effective_date' => '2026-07-01', 'is_active' => true,
        ]);
        \App\Models\PaymentRate::create([
            'payment_type_id' => $kegiatanType->id, 'academic_year_id' => $ay->id,
            'entry_year' => null, 'amount' => 500000, 'effective_date' => '2026-07-01', 'is_active' => true,
        ]);

        // ----------------------------------------------------------------
        // Students + guardian links
        // ----------------------------------------------------------------
        $studentNames = [
            ['Andi Saputra', 'L'], ['Bunga Citra', 'P'], ['Candra Wijaya', 'L'], ['Dina Permata', 'P'],
            ['Eka Nugraha', 'L'], ['Fani Maharani', 'P'], ['Galang Pratama', 'L'], ['Hana Kirana', 'P'],
            ['Irfan Maulana', 'L'], ['Jihan Salsabila', 'P'], ['Krisna Adi', 'L'], ['Laras Wulan', 'P'],
        ];

        $students = collect();
        $addresses = ['Jl. Melati No. 1', 'Jl. Mawar No. 5', 'Jl. Anggrek No. 12', 'Jl. Kenanga No. 8'];
        foreach ($studentNames as $i => [$name, $gender]) {
            $class = $classes[intdiv($i, 4) % 3]; // 4 students per class
            // Angkatan: X = tahun ajaran berjalan, XI = -1, XII = -2.
            $offset = ['X' => 0, 'XI' => 1, 'XII' => 2][$class->grade] ?? 0;
            $students->push(Student::create([
                'nis' => '2026'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'name' => $name,
                'gender' => $gender,
                'class_id' => $class->id,
                'academic_year_id' => $ay->id,
                'entry_year' => 2026 - $offset,
                'status' => 'aktif',
                'address' => $addresses[$i % 4],
                'phone' => '08'.rand(11, 89).str_pad((string) rand(100000, 999999), 8, '0', STR_PAD_LEFT),
            ]));
        }

        // Link each wali to 2 students (students 1-12 → walis 1-6, two each)
        $addresses = ['Jl. Melati No. 1', 'Jl. Mawar No. 5', 'Jl. Anggrek No. 12', 'Jl. Kenanga No. 8'];
        $guardianCache = [];
        foreach ($students as $i => $student) {
            $wali = $walis[intdiv($i, 2)];
            $guardian = $guardianCache[$wali->id] ?? null;
            if (! $guardian) {
                $guardian = Guardian::create([
                    'user_id' => $wali->id,
                    'phone' => '08'.rand(11, 89).str_pad((string) rand(100000, 999999), 8, '0', STR_PAD_LEFT),
                    'address' => $addresses[$i % 4],
                ]);
                $guardianCache[$wali->id] = $guardian;
            }
            DB::table('guardian_student')->insert([
                'guardian_id' => $guardian->id,
                'student_id' => $student->id,
                'relationship' => $i % 2 === 0 ? 'Ayah' : 'Ibu',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        // ----------------------------------------------------------------
        // Invoices (SPP monthly Jul–Nov + Uang Kegiatan)
        // ----------------------------------------------------------------
        $sppMonths = [
            ['2026-07', '2026-08-05'],
            ['2026-08', '2026-09-05'],
            ['2026-09', '2026-10-05'],
            ['2026-10', '2026-11-05'],
            ['2026-11', '2026-12-05'],
        ];

        // invoices[$studentIndex][$period] = Invoice
        $invoices = [];
        foreach ($students as $i => $student) {
            foreach ($sppMonths as [$period, $due]) {
                $inv = $invoiceService->create([
                    'student_id' => $student->id,
                    'payment_type_id' => $sppType->id,
                    'academic_year_id' => $ay->id,
                    'period' => $period,
                    'due_date' => $due,
                ], $bendahara);
                $invoices[$i][$period] = $inv;
            }
            // Uang Kegiatan
            $invoices[$i]['kegiatan'] = $invoiceService->create([
                'student_id' => $student->id,
                'payment_type_id' => $kegiatanType->id,
                'academic_year_id' => $ay->id,
                'period' => 'Ganjil 2026/2027',
                'due_date' => '2026-08-30',
            ], $bendahara);
        }

        // ----------------------------------------------------------------
        // Cash payments (verified) — vary statuses across student groups
        // ----------------------------------------------------------------
        // Group A (students 0-3): Jul, Aug, Sep, Oct fully paid. Nov unpaid.
        // Group B (students 4-7): Jul fully paid, Aug partial (100k), rest unpaid.
        // Group C (students 8-11): all SPP unpaid (overdue).
        foreach ($students as $i => $student) {
            $sppFull = (float) 250000;
            $group = $i < 4 ? 'A' : ($i < 8 ? 'B' : 'C');

            if ($group === 'A') {
                foreach (['2026-07', '2026-08', '2026-09', '2026-10'] as $period) {
                    $paymentService->recordCashPayment($invoices[$i][$period], $sppFull, $bendahara);
                }
            } elseif ($group === 'B') {
                $paymentService->recordCashPayment($invoices[$i]['2026-07'], $sppFull, $bendahara);
                $paymentService->recordCashPayment($invoices[$i]['2026-08'], 100000, $bendahara);
            }
            // Group C: no SPP payments → all overdue

            // Uang Kegiatan: fully paid for first 6 students, unpaid for the rest
            if ($i < 6) {
                $paymentService->recordCashPayment($invoices[$i]['kegiatan'], 500000, $bendahara);
            }
        }

        // ----------------------------------------------------------------
        // Transfer payments (pending + rejected) — created directly
        // ----------------------------------------------------------------
        $pendingTargets = [
            [4, '2026-09'], // group B student unpaid → pending
            [0, '2026-11'],  // group A student Nov (unpaid) → pending
            [8, '2026-07'],  // group C student → pending
        ];
        foreach ($pendingTargets as [$i, $period]) {
            $this->createTransferPayment(
                invoice: $invoices[$i][$period],
                amount: 250000,
                wali: $walis[intdiv($i, 2)],
                status: 'pending',
            );
        }

        // Rejected transfer with reason
        $rejected = $this->createTransferPayment(
            invoice: $invoices[5]['2026-09'],
            amount: 250000,
            wali: $walis[intdiv(5, 2)],
            status: 'rejected',
        );
        PaymentVerification::create([
            'payment_id' => $rejected->id,
            'verified_by' => $bendahara->id,
            'status' => 'rejected',
            'rejection_reason' => 'Bukti transfer tidak jelas dan nominal tidak sesuai. Mohon unggah ulang bukti yang dapat dibaca.',
            'verified_at' => now(),
        ]);

        // Re-run the invoice status so overdue is reflected (cash payments already recomputed).
        // Mark overdue for unpaid past-due invoices.
        Invoice::where('status', '!=', 'paid')
            ->where('due_date', '<', now()->toDateString())
            ->update(['status' => 'overdue']);

        $this->command->info('Database seeded successfully.');
        $this->command->info('Demo accounts — password for all: password');
        $this->command->info('  Admin: admin@smait.sch.id'.($admin->wasRecentlyCreated ? '' : ' (sudah ada)'));
        $this->command->info('  Bendahara: bendahara@smait.sch.id');
        $this->command->info('  Kepala: kepala@smait.sch.id');
        $this->command->info('  Wali: wali1@smait.sch.id ... wali6@smait.sch.id');
    }

    /**
     * Create a transfer payment record (pending or rejected) with a demo proof file.
     */
    protected function createTransferPayment(Invoice $invoice, float $amount, User $wali, string $status): Payment
    {
        $proofPath = $this->makeProofImage($invoice->invoice_number, $wali->name);

        return Payment::create([
            'transaction_number' => 'TRX-DEMO-'.str_pad((string) Payment::count(), 4, '0', STR_PAD_LEFT),
            'invoice_id' => $invoice->id,
            'amount' => $amount,
            'payment_method' => 'transfer',
            'status' => $status,
            'payment_date' => now()->subDays(rand(1, 10))->toDateString(),
            'proof_path' => $proofPath,
            'submitted_by' => $wali->id,
            'notes' => 'Transfer bank via ATM',
        ]);
    }

    /**
     * Generate a small placeholder PNG "proof of transfer" image.
     */
    protected function makeProofImage(string $invoiceNumber, string $waliName): string
    {
        if (! function_exists('imagecreatetruecolor')) {
            // Fallback to a text file if GD is unavailable.
            $path = 'proofs/proof-'.uniqid().'.txt';
            Storage::disk('local')->put($path, "Bukti transfer demo\nInvoice: {$invoiceNumber}\nWali: {$waliName}");

            return $path;
        }

        $img = imagecreatetruecolor(640, 380);
        $bg = imagecolorallocate($img, 245, 247, 250);
        $dark = imagecolorallocate($img, 36, 59, 83);
        $brand = imagecolorallocate($img, 37, 99, 235);
        $gray = imagecolorallocate($img, 100, 116, 139);
        imagefilledrectangle($img, 0, 0, 640, 380, $bg);
        imagefilledrectangle($img, 0, 0, 640, 70, $brand);
        imagestring($img, 5, 24, 24, '  BUKTI TRANSFER — SPP SMA', $bg);
        imagestring($img, 4, 24, 96, 'Tagihan: '.$invoiceNumber, $dark);
        imagestring($img, 4, 24, 124, 'Wali   : '.$waliName, $dark);
        imagestring($img, 4, 24, 152, 'Metode : Transfer Bank', $dark);
        imagestring($img, 4, 24, 180, 'Tanggal: '.now()->format('d M Y'), $dark);
        imagestring($img, 5, 24, 230, 'Nominal: Rp 250.000', $dark);
        imagestring($img, 3, 24, 340, '* Ini adalah gambar bukti transfer DEMO yang dibuat otomatis.', $gray);

        ob_start();
        imagepng($img);
        $contents = ob_get_clean();
        imagedestroy($img);

        $path = 'proofs/proof-'.uniqid().'.png';
        Storage::disk('local')->put($path, $contents);

        return $path;
    }
}
