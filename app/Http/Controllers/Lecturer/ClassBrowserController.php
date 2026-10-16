<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use App\Models\Workgroup;
use App\Services\FirestoreWorkgroupCatalog;
use App\Services\GroupMonitoringService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/**
 * Lecturer browsing: Subject -> Class -> Group -> monitoring.
 */
class ClassBrowserController extends Controller
{
    public function __construct(
        private readonly FirestoreWorkgroupCatalog $firestoreWorkgroups,
    ) {}

    /** The classes of one subject, shown as tiles. */
    public function subject(Request $request, Subject $subject): View
    {
        Gate::authorize('view', $subject);

        $classes = Workgroup::classLabelsOf($this->groupsIn($request, $subject));

        return view('lecturer.subject', [
            'subject' => $subject,
            'classes' => $classes,
        ]);
    }

    /** The groups of one class in a subject. */
    public function classGroups(Request $request, Subject $subject, string $className): View
    {
        Gate::authorize('view', $subject);

        $workgroups = $this->groupsIn($request, $subject)
            ->filter(fn (Workgroup $workgroup): bool => $workgroup->classLabel() === $className)
            ->values();

        return view('lecturer.class', [
            'subject' => $subject,
            'className' => $className,
            'workgroups' => $workgroups,
        ]);
    }

    /** The monitoring page of one group. */
    public function monitor(Workgroup $workgroup, GroupMonitoringService $monitoring): View
    {
        Gate::authorize('view', $workgroup);

        $workgroup->load(['subject', 'teamLeader']);

        return view('lecturer.workgroup-monitor', [
            'workgroup' => $workgroup,
            'stats' => $monitoring->statsFor($workgroup),
        ]);
    }

    /**
     * The lecturer's own workgroups in a subject (same list as the dashboard).
     *
     * @return Collection<int, Workgroup>
     */
    private function groupsIn(Request $request, Subject $subject): Collection
    {
        $workgroups = Workgroup::query()
            ->where('lecturer_id', $request->user()->id)
            ->where('subject_id', $subject->id)
            ->with(['teamLeader:id,name'])
            ->withCount('members')
            ->orderBy('name')
            ->get();

        return $this->firestoreWorkgroups->existingInFirestore($workgroups);
    }
}
