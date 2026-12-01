<?php

namespace App\Livewire\ActivityLogs;

use App\Livewire\Concerns\RequiresBendahara;
use App\Models\ActivityLog;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Riwayat Aktivitas'])]
class Index extends Component
{
    use RequiresBendahara, WithPagination;

    #[Url(history: true)]
    public string $search = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $logs = ActivityLog::query()
            ->with('user')
            ->when($this->search, function ($q) {
                $q->where('activity', 'like', "%{$this->search}%")
                  ->orWhere('description', 'like', "%{$this->search}%")
                  ->orWhereHas('user', fn ($qu) => $qu->where('name', 'like', "%{$this->search}%"));
            })
            ->latest()
            ->paginate(25);

        return view('livewire.activity-logs.index', compact('logs'));
    }
}
