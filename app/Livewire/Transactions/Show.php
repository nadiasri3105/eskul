<?php

namespace App\Livewire\Transactions;

use App\Enums\TransactionStatus;
use App\Livewire\Concerns\RequiresBendahara;
use App\Models\ChartOfAccount;
use App\Models\Transaction;
use App\Services\CorrectionService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use RuntimeException;

/**
 * Fase 4 Butir 1 — detail transaksi Bendahara: data lengkap, riwayat
 * koreksi, dan form ajukan koreksi (alasan wajib; koreksi penggantian
 * menyertakan data baru). Semua guard tetap di CorrectionService.
 */
#[Layout('layouts.app', ['title' => 'Detail Transaksi'])]
class Show extends Component
{
    use RequiresBendahara;

    public Transaction $transaction;

    /** Jenis koreksi: pembatalan (pembalik saja) atau penggantian. */
    public string $correctionMode = 'pembatalan';

    public string $correctionReason = '';

    // Data pengganti (hanya dipakai bila mode penggantian).
    public string $afterDescription = '';

    public string $afterAmount = '';

    public ?int $afterDebitAccountId = null;

    public ?int $afterCreditAccountId = null;

    public function mount(Transaction $transaction): void
    {
        $this->transaction = $transaction;

        // Prefill data pengganti dengan nilai saat ini sebagai titik awal.
        $this->afterDescription = (string) $transaction->description;
        $this->afterAmount = number_format((float) $transaction->amount, 2, '.', '');
        $this->afterDebitAccountId = $transaction->debit_account_id;
        $this->afterCreditAccountId = $transaction->credit_account_id;
    }

    public function propose(): void
    {
        $service = app(CorrectionService::class);

        try {
            $dataAfter = null;

            if ($this->correctionMode === 'penggantian') {
                $dataAfter = [
                    'description' => $this->afterDescription,
                    'amount' => $this->afterAmount,
                    'debit_account_id' => $this->afterDebitAccountId,
                    'credit_account_id' => $this->afterCreditAccountId,
                ];
            }

            $service->propose($this->transaction->fresh(), $dataAfter, $this->correctionReason, auth()->user());

            $this->dispatch('notify', type: 'success', message: 'Pengajuan koreksi terkirim dan menunggu persetujuan Kepala Sekolah.');
            $this->correctionReason = '';
            $this->resetErrorBag();
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }
        } catch (RuntimeException $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function render()
    {
        $transaction = $this->transaction->fresh(['debitAccount', 'creditAccount', 'corrections.proposer', 'corrections.reviewer']);
        $blockReason = app(CorrectionService::class)->assessProposable($transaction);

        return view('livewire.transactions.show', [
            'transaction' => $transaction,
            'blockReason' => $blockReason,
            'accounts' => ChartOfAccount::where('is_active', true)->orderBy('code')->get(),
        ]);
    }
}
