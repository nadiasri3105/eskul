<?php

namespace App\Livewire\Concerns;

use App\Models\Guardian;
use App\Models\Invoice;
use Illuminate\Support\Collection;

/**
 * Provides ownership-scoping helpers for Wali Livewire components,
 * enforcing that a wali can only access data for students linked to them.
 */
trait GuardianScoped
{
    protected function guardian(): ?Guardian
    {
        return auth()->user()?->guardian;
    }

    protected function scopedStudentIds(): Collection
    {
        $guardian = $this->guardian();

        return $guardian ? $guardian->students()->pluck('students.id') : collect();
    }

    protected function ensureOwnsInvoice(Invoice $invoice): void
    {
        if (! $this->scopedStudentIds()->contains($invoice->student_id)) {
            abort(403, 'Anda tidak memiliki akses ke tagihan ini.');
        }
    }
}
