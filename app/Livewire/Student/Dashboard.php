<?php

namespace App\Livewire\Student;

use App\Enums\CourseQuarterState;
use App\Enums\EnrollmentState;
use App\Enums\RoleName;
use App\Models\Certificate;
use App\Models\CourseQuarter;
use App\Models\Enrollment;
use App\Models\EngineResult;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Dashboard extends Component
{
    public ?Enrollment $enrollment = null;

    public ?CourseQuarter $currentOpenQuarter = null;

    public ?CourseQuarter $latestClosedQuarter = null;

    public ?EngineResult $latestClosedQuarterResult = null;

    public ?Certificate $certificate = null;

    public function mount(): void
    {
        $user = Auth::user();

        abort_unless($user?->hasRole(RoleName::STUDENT->value), 403);

        $this->enrollment = $user->enrollments()
            ->whereIn('state', [EnrollmentState::ASSIGNED->value, EnrollmentState::ACTIVE->value])
            ->with([
                'course.institution',
                'course.scenario.product',
                'course.primaryFaculty',
                'assignedFirm.activeMembers.user',
                'certificate',
            ])
            ->latest('assigned_at')
            ->latest('updated_at')
            ->first();

        $this->currentOpenQuarter = $this->enrollment?->course?->quarters()
            ->where('state', CourseQuarterState::OPEN->value)
            ->orderBy('quarter_number')
            ->first();

        $this->latestClosedQuarter = $this->enrollment?->course?->quarters()
            ->where('state', CourseQuarterState::CLOSED->value)
            ->orderByDesc('quarter_number')
            ->first();

        if ($this->latestClosedQuarter !== null && $this->enrollment?->assigned_to_firm_id !== null) {
            $this->latestClosedQuarterResult = EngineResult::query()
                ->where('course_quarter_id', $this->latestClosedQuarter->id)
                ->where('firm_id', $this->enrollment->assigned_to_firm_id)
                ->first();
        }

        $this->certificate = $this->enrollment?->certificate;
    }

    public function render()
    {
        return view('livewire.student.dashboard');
    }
}

