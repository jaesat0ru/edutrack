<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\CourseClass;
use App\Models\Subject;
use App\Models\User;
use App\Models\Workgroup;
use App\Services\GroupMonitoringService;
use App\Services\LecturerClassCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Lecturer browsing: Subject -> Class -> Group -> monitoring.
 */
class ClassBrowserController extends Controller
{
    public function __construct(
        private readonly LecturerClassCatalog $catalog,
    ) {}

    /** The classes of one subject, shown as tiles. */
    public function subject(Request $request, Subject $subject): View
    {
        Gate::authorize('view', $subject);

        return view('lecturer.subject', [
            'subject' => $subject,
            'classes' => $this->catalog->classLabels($request->user(), $subject),
        ]);
    }

    /** The groups of one class in a subject. */
    public function classGroups(Request $request, Subject $subject, string $className): View
    {
        Gate::authorize('view', $subject);

        $workgroups = $this->catalog->groupsInClass($request->user(), $subject, $className);

        // For "+ Create Workgroup": the real class (none for "No class"), and which
        // students are already in a group of this class.
        $courseClass = $className === Workgroup::NO_CLASS ? null : CourseClass::query()
            ->visibleTo($request->user())
            ->where('subject_id', $subject->id)
            ->where('name', $className)
            ->first();

        $takenBy = [];
        foreach ($workgroups->load('members:id') as $workgroup) {
            foreach ($workgroup->members as $member) {
                $takenBy[$member->id] = $workgroup->name;
            }
        }

        return view('lecturer.class', [
            'subject' => $subject,
            'className' => $className,
            'workgroups' => $workgroups,
            'canCreate' => $className === Workgroup::NO_CLASS || $courseClass !== null,
            'courseClass' => $courseClass,
            'students' => User::query()->whereIn('role', ['team_member', 'team_leader'])->orderBy('name')->get(['id', 'name', 'email']),
            'takenBy' => $takenBy,
        ]);
    }

    /** The monitoring page of one group. */
    public function monitor(Workgroup $workgroup, GroupMonitoringService $monitoring): View
    {
        Gate::authorize('view', $workgroup);

        $workgroup->load(['subject', 'teamLeader', 'courseClass', 'members' => fn ($query) => $query->orderBy('name')]);

        return view('lecturer.workgroup-monitor', [
            'workgroup' => $workgroup,
            'stats' => $monitoring->statsFor($workgroup),
        ]);
    }
}
