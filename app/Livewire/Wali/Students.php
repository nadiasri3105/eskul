<?php

namespace App\Livewire\Wali;

use App\Livewire\Concerns\GuardianScoped;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'Data Anak'])]
class Students extends Component
{
    use GuardianScoped;

    public function render()
    {
        $students = $this->guardian()?->students()->with(['class', 'academicYear'])->get() ?? collect();

        return view('livewire.wali.students', compact('students'));
    }
}
