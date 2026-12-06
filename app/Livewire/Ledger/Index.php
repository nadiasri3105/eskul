<?php

namespace App\Livewire\Ledger;

use App\Livewire\Concerns\RequiresBendahara;
use App\Models\ChartOfAccount;
use App\Models\JournalEntryLine;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Fase 3 Butir 2 Bagian B (PRD F10) — Buku Besar (hanya baca).
 *
 * Filter periode dan akun. Menampilkan saldo awal (semua baris
 * jurnal posted sebelum tanggal awal), baris mutasi berurutan
 * dengan saldo berjalan, dan saldo akhir. Saldo mengikuti saldo
 * normal akun (debit normal: debit - kredit; kredit normal:
 * kredit - debit). Hanya data posted; draft tidak pernah masuk
 * karena jurnal hanya dibuat saat posting.
 *
 * Semua penjumlahan memakai bcmath (string decimal), bukan float.
 */
#[Layout('layouts.app', ['title' => 'Buku Besar'])]
class Index extends Component
{
    use RequiresBendahara;

    #[Url(history: true)]
    public string $dateFrom = '';

    #[Url(history: true)]
    public string $dateTo = '';

    #[Url(history: true)]
    public ?int $accountId = null;

    public function render()
    {
        // Akun pilihan: semua akun (aktif maupun tidak) yang bisa
        // dipakai untuk menelusuri riwayat; akun dinonaktifkan tetap
        // punya saldo historis.
        $accounts = ChartOfAccount::query()->orderBy('code')->get();

        $account = $this->accountId
            ? ChartOfAccount::find($this->accountId)
            : null;

        $rows = collect();
        $openingBalance = '0.00';
        $closingBalance = '0.00';
        $totalDebit = '0.00';
        $totalCredit = '0.00';

        if ($account !== null) {
            // Hanya baris jurnal milik transaksi posted.
            $baseQuery = JournalEntryLine::query()
                ->where('chart_of_account_id', $account->id)
                ->whereHas('entry.transaction', fn ($q) => $q->where('status', 'posted'));

            // Saldo awal: semua baris jurnal posted sebelum tanggal awal.
            // Jika dateFrom kosong, tidak ada periode pembatas → saldo awal = 0.
            $openingBalance = '0.00';
            if ($this->dateFrom !== '') {
                $openingQuery = (clone $baseQuery)
                    ->whereHas('entry', fn ($q) => $q->where('entry_date', '<', $this->dateFrom));

                $openingDebit = '0.00';
                $openingCredit = '0.00';
                foreach ($openingQuery->get() as $line) {
                    $openingDebit = bcadd($openingDebit, (string) $line->debit, 2);
                    $openingCredit = bcadd($openingCredit, (string) $line->credit, 2);
                }
                $openingBalance = $this->signedBalance($account, $openingDebit, $openingCredit);
            }

            // Baris mutasi dalam periode, urut tanggal.
            $periodQuery = (clone $baseQuery)
                ->with('entry.transaction')
                ->whereHas('entry', function ($q) {
                    if ($this->dateFrom !== '') {
                        $q->where('entry_date', '>=', $this->dateFrom);
                    }
                    if ($this->dateTo !== '') {
                        $q->where('entry_date', '<=', $this->dateTo);
                    }
                })
                ->get()
                ->sortBy(fn ($line) => $line->entry->entry_date->format('Ymd').'_'.$line->entry->id);

            $running = $openingBalance;
            foreach ($periodQuery as $line) {
                $totalDebit = bcadd($totalDebit, (string) $line->debit, 2);
                $totalCredit = bcadd($totalCredit, (string) $line->credit, 2);
                $running = $this->applyToBalance($account, $running, (string) $line->debit, (string) $line->credit);

                $rows->push((object) [
                    'entry_date' => $line->entry->entry_date,
                    'number' => $line->entry->transaction?->transaction_number,
                    'transaction_id' => $line->entry->transaction_id,
                    'description' => $line->entry->description,
                    'debit' => (string) $line->debit,
                    'credit' => (string) $line->credit,
                    'balance' => $running,
                ]);
            }

            $closingBalance = $running;
        }

        return view('livewire.ledger.index', [
            'accounts' => $accounts,
            'account' => $account,
            'rows' => $rows,
            'openingBalance' => $openingBalance,
            'closingBalance' => $closingBalance,
            'totalDebit' => $totalDebit,
            'totalCredit' => $totalCredit,
        ]);
    }

    /**
     * Saldo mengikuti saldo normal akun:
     * debit normal = debit - kredit; kredit normal = kredit - debit.
     */
    protected function signedBalance(ChartOfAccount $account, string $debit, string $credit): string
    {
        return $account->normal_balance === 'debit'
            ? bcsub($debit, $credit, 2)
            : bcsub($credit, $debit, 2);
    }

    /**
     * Tambahkan mutasi satu baris ke saldo berjalan.
     */
    protected function applyToBalance(ChartOfAccount $account, string $balance, string $debit, string $credit): string
    {
        return $account->normal_balance === 'debit'
            ? bcsub(bcadd($balance, $debit, 2), $credit, 2)
            : bcsub(bcadd($balance, $credit, 2), $debit, 2);
    }
}
