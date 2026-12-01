<?php

namespace App\Livewire\Journals;

use App\Livewire\Concerns\RequiresBendahara;
use App\Models\JournalEntry;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Fase 3 Butir 2 Bagian B (PRD F10) — Jurnal Umum (hanya baca).
 *
 * Menampilkan entri jurnal yang berasal dari transaksi posted,
 * filter periode, dengan subtotal per entri dan total umum yang
 * seimbang (debit = kredit, dihitung dengan bcmath, bukan float).
 */
#[Layout('layouts.app', ['title' => 'Jurnal Umum'])]
class Index extends Component
{
    use RequiresBendahara, WithPagination;

    #[Url(history: true)]
    public string $dateFrom = '';

    #[Url(history: true)]
    public string $dateTo = '';

    public function updatingDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatingDateTo(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $entries = JournalEntry::query()
            ->whereHas('transaction', fn ($q) => $q->where('status', 'posted'))
            ->with([
                'transaction',
                'lines.account' => fn ($q) => $q->select('id', 'code', 'name'),
            ])
            ->when($this->dateFrom !== '', fn ($q) => $q->where('entry_date', '>=', $this->dateFrom))
            ->when($this->dateTo !== '', fn ($q) => $q->where('entry_date', '<=', $this->dateTo))
            ->orderBy('entry_date')
            ->orderBy('id')
            ->paginate(15);

        // Subtotal per entri dan total umum, dijumlah dengan bcmath
        // (string decimal) supaya tidak ada pembulatan float.
        $entries->getCollection()->transform(function (JournalEntry $entry) {
            $debit = '0.00';
            $credit = '0.00';

            foreach ($entry->lines as $line) {
                $debit = bcadd($debit, (string) $line->debit, 2);
                $credit = bcadd($credit, (string) $line->credit, 2);
            }

            $entry->totalDebitAmount = $debit;
            $entry->totalCreditAmount = $credit;

            return $entry;
        });

        $grandDebit = '0.00';
        $grandCredit = '0.00';

        foreach ($entries->getCollection() as $entry) {
            $grandDebit = bcadd($grandDebit, $entry->totalDebitAmount, 2);
            $grandCredit = bcadd($grandCredit, $entry->totalCreditAmount, 2);
        }

        return view('livewire.journals.index', [
            'entries' => $entries,
            'grandDebit' => $grandDebit,
            'grandCredit' => $grandCredit,
        ]);
    }
}
