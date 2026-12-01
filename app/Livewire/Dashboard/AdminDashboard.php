<?php

namespace App\Livewire\Dashboard;

use App\Livewire\Concerns\RequiresAdmin;
use App\Models\AcademicYear;
use App\Models\Guardian;
use App\Models\PaymentRate;
use App\Models\PaymentType;
use App\Models\SchoolClass;
use App\Models\Student;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Dashboard Admin (PRD 2.2, 6.3 no. 1B) — ringkasan data induk.
 */
#[Layout('layouts.app', ['title' => 'Dashboard Admin'])]
class AdminDashboard extends Component
{
    use RequiresAdmin;

    public function render()
    {
        $activeAy = AcademicYear::active()->first();

        return view('livewire.dashboard.admin', [
            'activeAy' => $activeAy,
            'studentActiveCount' => Student::active()->count(),
            'studentTotalCount' => Student::count(),
            'classCount' => SchoolClass::active()->count(),
            'guardianCount' => Guardian::count(),
            'activeRateCount' => PaymentRate::where('is_active', true)->count(),
            'activeTypeCount' => PaymentType::where('is_active', true)->count(),
            'studentsByGrade' => Student::active()
                ->join('classes', 'classes.id', '=', 'students.class_id')
                ->selectRaw('classes.grade as grade, COUNT(*) as total')
                ->groupBy('classes.grade')
                ->orderBy('classes.grade')
                ->get(),
        ]);
    }
}
