<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\CourseClass;
use App\Models\Subject;
use App\Models\Task;
use App\Models\User;
use App\Models\Workgroup;
use App\Services\AcademicRiskService;
use App\Services\GroupMonitoringService;
use App\Services\HistoryService;
use App\Services\LecturerClassCatalog;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TaskAssignmentController extends Controller
{
    public function dashboard(Request $request, LecturerClassCatalog $classCatalog, GroupMonitoringService $monitoring): View
    {
        $workgroups = Workgroup::query()
            ->where('lecturer_id', $request->user()->id)
            ->with(['subject', 'members', 'courseClass'])
            ->orderBy('name')
            ->get();

        return view('dashboard.lecturer', [
            'workgroups' => $workgroups,
            // Sidebar dot per group (On Track / Needs Attention / At Risk), so problems show without opening every group.
            'groupStatuses' => $this->groupStatuses($monitoring->forUser($request->user())),
            'subjects' => $workgroups->pluck('subject')
                ->filter()
                ->unique('id')
                ->sortBy('code')
                ->values(),
            // "Subjects and Classes": one card per subject with its classes (empty classes too).
            'subjectCards' => $classCatalog->subjectCards($request->user()),
            'courseClasses' => CourseClass::query()
                ->visibleTo($request->user())
                ->with('subject:id,code')
                ->get()
                ->sortBy(fn (CourseClass $class): string => $class->subject?->code.' '.$class->name, SORT_NATURAL)
                ->values(),
            'availableSubjects' => Subject::query()->orderBy('code')->get(['id', 'code', 'name']),
            'classRosters' => CourseClass::query()
                ->visibleTo($request->user())
                ->with('students:id')
                ->get()
                ->mapWithKeys(fn (CourseClass $class): array => [
                    $class->id => $class->students->pluck('id')->map(fn ($id): string => (string) $id)->values()->all(),
                ])->all(),
            // Only active students can be put into a new workgroup.
            'students' => User::query()
                ->whereIn('role', ['team_member', 'team_leader'])
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'profile_photo_path']),
            'workgroupMembers' => $workgroups->mapWithKeys(fn (Workgroup $workgroup): array => [
                $workgroup->id => $workgroup->members->map(fn (User $member): array => [
                    'id' => (string) $member->id,
                    'name' => $member->name,
                    'email' => $member->email,
                ])->values()->all(),
            ])->all(),
        ]);
    }

    /**
     * The most serious academic status in each group, and who caused it (shown on hover).
     *
     * @param  Collection<int, array>  $stats  GroupMonitoringService::forUser()
     * @return array<int, array{level: string, label: string, why: string}>
     */
    private function groupStatuses(Collection $stats): array
    {
        return $stats->mapWithKeys(function (array $group): array {
            $level = AcademicRiskService::ON_TRACK;
            $why = [];

            foreach ($group['members'] as $member) {
                $risk = $member['academic_risk'];

                if ($risk['level'] !== AcademicRiskService::ON_TRACK) {
                    $level = AcademicRiskService::worst($level, $risk['level']);
                    $why[] = "{$member['name']} ({$risk['status']}): ".implode('; ', array_merge($risk['reasons'], $risk['warnings']));
                }
            }

            return [$group['workgroup_id'] => [
                'level' => $level,
                'label' => AcademicRiskService::label($level),
                'why' => implode("\n", $why),
            ]];
        })->all();
    }

    public function createWorkgroup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            // The subject is taken from the class; these older fields are still accepted.
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'subject_name' => ['nullable', 'string', 'max:255'],
            'course_class_id' => [
                'required',
                'integer',
                Rule::exists('course_classes', 'id'),
            ],
            'workgroup_member_ids' => ['required', 'array', 'min:1'],
            'workgroup_member_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('users', 'id')->whereIn('role', ['team_member', 'team_leader']),
            ],
        ]);

        $lecturer = $request->user();
        value(function () use ($validated, $lecturer): void {
            // The class must be one this lecturer may use; the workgroup's subject is the class's subject.
            $courseClass = CourseClass::query()
                ->visibleTo($lecturer)
                ->with('subject')
                ->whereKey($validated['course_class_id'])
                ->first();

            if ($courseClass === null
                || (! empty($validated['subject_id']) && (int) $courseClass->subject_id !== (int) $validated['subject_id'])) {
                throw ValidationException::withMessages([
                    'course_class_id' => 'Choose a class that belongs to the selected subject.',
                ]);
            }

            $subject = $courseClass->subject;

            $students = User::query()
                ->whereIn('id', $validated['workgroup_member_ids'])
                ->orderBy('name')
                ->get(['id', 'name', 'email']);

            // A workgroup is a smaller group made only of students on its class roster.
            $outside = $students->whereNotIn('id', $courseClass->rosterIds());

            if ($outside->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'workgroup_member_ids' => 'These students are not on the class roster: '
                        .$outside->pluck('name')->implode(', ').'. Ask the admin to add them to the class.',
                ]);
            }

            $workgroup = Workgroup::create([
                'name' => trim($validated['name']),
                'subject_id' => $subject->id,
                'course_class_id' => $courseClass?->id,
                'lecturer_id' => $lecturer->id,
            ]);
            $workgroup->members()->sync($students->pluck('id'));
        });

        return redirect()
            ->route('lecturer.dashboard')
            ->with('status', 'Workgroup created successfully.');
    }

    public function store(Request $request, HistoryService $history): RedirectResponse
    {
        $validated = $request->validate([
            'workgroup_id' => [
                'required',
                'integer',
                Rule::exists('workgroups', 'id')->where('lecturer_id', $request->user()->id),
            ],
            'task_name' => ['required', 'string', 'max:255'],
            'deadline' => ['nullable', 'date'],
            'member_ids' => ['required', 'array', 'min:1'],
            'member_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('users', 'id')->whereIn('role', ['team_member', 'team_leader']),
            ],
            'team_leader_id' => ['required', 'integer'],
        ]);

        $workgroup = Workgroup::query()
            ->where('lecturer_id', $request->user()->id)
            ->with(['subject', 'members'])
            ->findOrFail($validated['workgroup_id']);

        $memberIds = collect($validated['member_ids'])->map(fn ($id): string => (string) $id);
        $leaderId = (string) $validated['team_leader_id'];
        $workgroupMemberIds = $workgroup->members->pluck('id')->map(fn ($id): string => (string) $id);

        if ($memberIds->diff($workgroupMemberIds)->isNotEmpty()) {
            throw ValidationException::withMessages([
                'member_ids' => 'Choose students who belong to the selected workgroup.',
            ]);
        }

        if (! $memberIds->contains($leaderId)) {
            throw ValidationException::withMessages([
                'team_leader_id' => 'The team leader must be one of the students assigned to this task.',
            ]);
        }

        $students = User::query()
            ->whereIn('id', $memberIds)
            ->get(['id', 'name', 'email'])
            ->keyBy(fn (User $student): string => (string) $student->id);
        $members = $memberIds->map(function (string $memberId) use ($students, $leaderId): array {
            $student = $students->get($memberId);

            return [
                'student_id' => $memberId,
                'name' => $student->name,
                'email' => $student->email,
                'role' => $memberId === $leaderId ? 'team_leader' : 'team_member',
            ];
        })->all();
        $dueDate = isset($validated['deadline'])
            ? Carbon::parse($validated['deadline'])->toIso8601String()
            : null;

        // Workgroup and leader live in Firestore.
        value(function () use ($workgroup, $leaderId): void {
            // The lecturer decides who leads the workgroup. The student's account role stays the same.
            $workgroup->update([
                'team_leader_id' => (int) $leaderId,
                'finalized_at' => null,
            ]);
        });

        try {
            $existing = Task::forWorkgroup($workgroup);

            foreach ($memberIds as $memberId) {
                $task = $existing->first(fn (Task $task): bool => $task->assigned_to === (int) $memberId
                    && $task->title === $validated['task_name']);

                if ($task === null) {
                    Task::create([
                        'workgroup_id' => $workgroup->id,
                        'assigned_to' => (int) $memberId,
                        'title' => $validated['task_name'],
                        'description' => 'Assigned by your lecturer. Your team leader can describe your part here.',
                        'status' => 'pending',
                        'due_date' => $dueDate !== null ? Carbon::parse($dueDate) : null,
                        'requires_proof' => true,
                    ]);
                } elseif ($dueDate !== null) {
                    $task->update(['due_date' => Carbon::parse($dueDate)]);
                }
            }
        } catch (\Throwable $exception) {
            Log::error('Saving tasks to Firestore failed', ['message' => $exception->getMessage()]);

            return back()->withInput()->with('error', 'The task could not be saved. Please try again.');
        }

        foreach ($workgroup->members->whereIn('id', $memberIds->map(fn (string $id): int => (int) $id)->all()) as $student) {
            $history->record(
                $student,
                'deadline',
                'New task: '.$validated['task_name'],
                $dueDate !== null
                    ? 'Due '.Carbon::parse($dueDate)->format('d M Y, h:i A').' in '.$workgroup->name.'.'
                    : 'Assigned in '.$workgroup->name.'.',
                $workgroup,
            );
        }

        return redirect()
            ->route('lecturer.dashboard')
            ->with('status', 'Task assigned successfully.');
    }
}
