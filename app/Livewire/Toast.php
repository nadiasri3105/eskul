<?php

namespace App\Livewire;

use Livewire\Attributes\On;
use Livewire\Component;

class Toast extends Component
{
    public bool $show = false;
    public string $type = 'success';
    public string $message = '';

    #[On('notify')]
    public function show(string $type, string $message): void
    {
        $this->type = $type;
        $this->message = $message;
        $this->show = true;
    }

    public function dismiss(): void
    {
        $this->show = false;
    }

    public function render()
    {
        return view('livewire.toast');
    }
}
