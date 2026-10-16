<?php

namespace App\Services;

use App\Models\CourseClass;
use App\Models\Subject;
use App\Models\User;
use App\Models\Workgroup;
use Illuminate\Support\Collection;

/**
 * What a lecturer sees when browsing Subject -> Class -> Group: classes the
 * admin assigned to them (even empty ones) plus classes holding their groups.
 */
class LecturerClassCatalog
{
    /**
     * One card per subject with its class labels, for the dashboard.
     *
     * @return Collection<int, array{subject: Subject, classes: Collection<int, string>}>
     */
    public function subjectCards(User $lecturer): Collection
    {
        $classes = CourseClass::query()->visibleTo($lecturer)->with('subject')->get();
        $workgroups = $this->ownWorkgroups($lecturer)->get();

        return $classes->pluck('subject')
            ->merge($workgroups->pluck('subject'))
            ->filter()
            ->unique('id')
            ->sortBy('code')
            ->values()
            ->map(fn (Subject $subject): array => [
                'subject' => $subject,
                'classes' => $this->labelsFrom($classes, $workgroups, $subject),
            ]);
    }

    /** @return Collection<int, string> */
    public function classLabels(User $lecturer, Subject $subject): Collection
    {
        return $this->labelsFrom(
            CourseClass::query()->visibleTo($lecturer)->where('subject_id', $subject->id)->get(),
            $this->ownWorkgroups($lecturer)->where('subject_id', $subject->id)->get(),
            $subject,
        );
    }

    /**
     * The lecturer's own workgroups in one class ("No class" = groups without a class).
     *
     * @return Collection<int, Workgroup>
     */
    public function groupsInClass(User $lecturer, Subject $subject, string $label): Collection
    {
        return $this->ownWorkgroups($lecturer)
            ->where('subject_id', $subject->id)
            ->when(
                $label === Workgroup::NO_CLASS,
                fn ($query) => $query->whereNull('course_class_id'),
                fn ($query) => $query->whereHas('courseClass', fn ($classes) => $classes->where('name', $label)),
            )
            ->with(['teamLeader:id,name'])
            ->withCount('members')
            ->orderBy('name')
            ->get();
    }

    private function ownWorkgroups(User $lecturer)
    {
        return Workgroup::query()
            ->where('lecturer_id', $lecturer->id)
            ->with(['subject', 'courseClass']);
    }

    /** @return Collection<int, string> */
    private function labelsFrom(Collection $classes, Collection $workgroups, Subject $subject): Collection
    {
        return Workgroup::sortClassLabels(
            $classes->where('subject_id', $subject->id)->pluck('name')
                ->merge($workgroups->where('subject_id', $subject->id)
                    ->map(fn (Workgroup $workgroup): string => $workgroup->classLabel()))
        );
    }
}
