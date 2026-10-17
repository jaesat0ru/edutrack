<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\CourseClass;
use App\Models\Subject;
use App\Models\Task;
use App\Models\User;
use App\Models\Workgroup;
use App\Services\FirestoreTaskStore;
use App\Services\FirestoreWorkgroupStore;
use App\Services\HistoryService;
use App\Services\LecturerClassCatalog;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TaskAssignmentController extends Controller
{
    public function dashboard(Request $request, LecturerClassCatalog $classCatalog): View
    {
        // MySQL is the source of truth; Firestore is only a mirror and must not hide groups.
        $workgroups = Workgroup::query()
            ->where('lecturer_id', $request->user()->id)
            ->with(['subject', 'members', 'courseClass'])
            ->orderBy('name')
            ->get();

        return view('dashboard.lecturer', [
            'workgroups' => $workgroups,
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
            'students' => User::query()
                ->whereIn('role', ['team_member', 'team_leader'])
                ->orderBy('name')
                ->get(['id', 'name', 'email']),
            'workgroupMembers' => $workgroups->mapWithKeys(fn (Workgroup $workgroup): array => [
                $workgroup->id => $workgroup->members->map(fn (User $member): array => [
                    'id' => (string) $member->id,
                    'name' => $member->name,
                    'email' => $member->email,
                ])->values()->all(),
            ])->all(),
        ]);
    }

    public function createWorkgroup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'subject_name' => ['required', 'string', 'max:255'],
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
        $subjectName = trim($validated['subject_name']);
        $firestoreFailed = false;
        DB::transaction(function () use ($validated, $lecturer, $subjectName, &$firestoreFailed): void {
            if (! empty($validated['subject_id'])) {
                $subject = Subject::query()->findOrFail($validated['subject_id']);
            } else {
                $subject = Subject::query()
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower($subjectName)])
                    ->first();

                $subject ??= Subject::create([
                    'code' => 'NEW-'.Str::upper(Str::random(12)),
                    'name' => $subjectName,
                    'lecturer_id' => $lecturer->id,
                    'credits' => 3,
                ]);
            }

            // The class must be one this lecturer may use, in the chosen subject.
            $courseClass = empty($validated['course_class_id']) ? null : CourseClass::query()
                ->visibleTo($lecturer)
                ->whereKey($validated['course_class_id'])
                ->first();

            if (! empty($validated['course_class_id']) && ($courseClass === null || $courseClass->subject_id !== $subject->id)) {
                throw ValidationException::withMessages([
                    'course_class_id' => 'Choose a class that belongs to the selected subject.',
                ]);
            }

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

            try {
                app(FirestoreWorkgroupStore::class)->create(
                    $workgroup,
                    $subject,
                    $students->map(fn (User $student): array => [
                        'student_id' => (string) $student->id,
                        'name' => $student->name,
                        'email' => $student->email,
                    ])->all(),
                );
            } catch (\Throwable $exception) {
                $firestoreFailed = true;
                Log::warning('Firestore workgroup mirror failed', ['message' => $exception->getMessage()]);
            }
        });

        $redirect = redirect()
            ->route('lecturer.dashboard')
            ->with('status', 'Workgroup created successfully.');

        if ($firestoreFailed) {
            $redirect->with('warning', 'The workgroup was saved, but the Firestore copy could not be updated.');
        }

        return $redirect;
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

        // MySQL is the source of truth: students, leaders and contribution pages read
        // these rows. Firestore below is only a mirror.
        DB::transaction(function () use ($workgroup, $memberIds, $leaderId, $validated, $dueDate): void {
            // The lecturer decides who leads the workgroup. The student's account role stays the same.
            $workgroup->update([
                'team_leader_id' => (int) $leaderId,
                'finalized_at' => null,
            ]);

            foreach ($memberIds as $memberId) {
                $task = Task::firstOrCreate(
                    [
                        'workgroup_id' => $workgroup->id,
                        'assigned_to' => (int) $memberId,
                        'title' => $validated['task_name'],
                    ],
                    [
                        'description' => 'Assigned by your lecturer. Your team leader can describe your part here.',
                        'status' => 'pending',
                        'due_date' => $dueDate !== null ? Carbon::parse($dueDate) : null,
                        'requires_proof' => true,
                    ]
                );

                if (! $task->wasRecentlyCreated && $dueDate !== null) {
                    $task->update(['due_date' => Carbon::parse($dueDate)]);
                }
            }
        });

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

        try {
            app(FirestoreTaskStore::class)->create($workgroup, [
                'title' => $validated['task_name'],
                'assigned_to' => $members,
                'due_date' => $dueDate,
                'task_name' => $validated['task_name'],
                'deadline' => $dueDate,
                'members' => $members,
                'member_ids' => $memberIds->all(),
                'team_leader_id' => $leaderId,
                'team_leader' => collect($members)->firstWhere('student_id', $leaderId),
                'status' => 'pending',
                'lecturer_id' => (string) $request->user()->id,
                'created_at' => now()->toIso8601String(),
            ]);
        } catch (\Throwable $exception) {
            // The task is already saved in MySQL, so the student side keeps working.
            Log::warning('Firestore task mirror failed', ['message' => $exception->getMessage()]);

            return redirect()
                ->route('lecturer.dashboard')
                ->with('status', 'Task assigned successfully.')
                ->with('warning', 'The task was saved, but the Firestore copy could not be updated.');
        }

        return redirect()
            ->route('lecturer.dashboard')
            ->with('status', 'Task assigned successfully.');
    }
}
