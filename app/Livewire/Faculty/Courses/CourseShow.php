<?php

namespace App\Livewire\Faculty\Courses;

use App\Enums\PermissionName;
use App\Models\Course;
use App\Support\Faculty\FacultyCourseActionResolver;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.faculty')]
class CourseShow extends Component
{
    public Course $course;

    public string $currentFacultyRole;

    public function mount(Course $course): void
    {
        $user = Auth::user();

        abort_unless($user?->can(PermissionName::FACULTY_COURSES_VIEW->value), 403);

        $assignment = $course->facultyAssignments()
            ->where('user_id', $user->id)
            ->first();

        abort_if($assignment === null, 403);

        $this->currentFacultyRole = $assignment->role;
        $this->course = $course->load([
            'institution',
            'scenario.product',
            'quarters' => fn ($query) => $query->orderBy('quarter_number'),
            'decisionEnablements.scenarioDecisionCategory',
            'primaryFaculty',
            'facultyAssignments.user',
            'firms' => fn ($query) => $query->orderBy('firm_number'),
        ]);
    }

    public function render(FacultyCourseActionResolver $actionResolver)
    {
        return view('livewire.faculty.courses.course-show', [
            'action' => $actionResolver->resolve($this->course->state, ['course' => $this->course->id]),
            'coFaculty' => $this->coFacultyUsers(),
            'decisionSummary' => $this->decisionEnablementSummary(),
        ]);
    }

    public function prettyJson(mixed $value): string
    {
        return json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '{}';
    }

    /**
     * @return Collection<int, \App\Models\User>
     */
    private function coFacultyUsers(): Collection
    {
        return $this->course->facultyAssignments
            ->where('role', 'co')
            ->pluck('user')
            ->filter()
            ->values();
    }

    /**
     * @return Collection<int, array{quarter_number: int, enabled: int, read_only: int, total: int}>
     */
    private function decisionEnablementSummary(): Collection
    {
        return $this->course->decisionEnablements
            ->groupBy('quarter_number')
            ->sortKeys()
            ->map(fn (Collection $records, int|string $quarterNumber): array => [
                'quarter_number' => (int) $quarterNumber,
                'enabled' => $records->where('enabled', true)->count(),
                'read_only' => $records->where('read_only', true)->count(),
                'total' => $records->count(),
            ])
            ->values();
    }
}
