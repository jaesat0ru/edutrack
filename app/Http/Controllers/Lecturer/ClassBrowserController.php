<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\Subject;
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

        return view('lecturer.class', [
            'subject' => $subject,
            'className' => $className,
            'workgroups' => $this->catalog->groupsInClass($request->user(), $subject, $className),
        ]);
    }

    /** The monitoring page of one group. */
    public function monitor(Workgroup $workgroup, GroupMonitoringService $monitoring): View
    {
        Gate::authorize('view', $workgroup);

        $workgroup->load(['subject', 'teamLeader', 'courseClass']);

        return view('lecturer.workgroup-monitor', [
            'workgroup' => $workgroup,
            'stats' => $monitoring->statsFor($workgroup),
            'reports' => $workgroup->reports()
                ->where('file_path', 'like', ReportController::GENERATED_PATH.'%')
                ->latest()
                ->get(['id', 'title', 'created_at']),
        ]);
    }
}
