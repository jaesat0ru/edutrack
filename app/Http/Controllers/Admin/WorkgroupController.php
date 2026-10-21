<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseClass;
use App\Models\Subject;
use App\Models\User;
use App\Models\Workgroup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WorkgroupController extends Controller
{
    public function index(): View
    {
        return view('admin.manage-workgroups', [
            'workgroups' => Workgroup::query()
                ->with(['subject', 'courseClass', 'teamLeader', 'lecturer', 'members'])
                ->orderBy('name')
                ->get(),
            'subjects' => Subject::query()->orderBy('code')->get(['id', 'code', 'name']),
            'classes' => CourseClass::query()->with('subject:id,code')->get()
                ->sortBy(fn (CourseClass $class): string => $class->subject?->code.' '.$class->name, SORT_NATURAL)
                ->values(),
            'lecturers' => User::query()->where('role', 'lecturer')->orderBy('name')->get(['id', 'name', 'is_active']),
            'leaders' => User::query()->whereIn('role', ['team_member', 'team_leader'])->orderBy('name')->get(['id', 'name', 'is_active']),
            'students' => User::query()->whereIn('role', ['team_member', 'team_leader'])->orderBy('name')->get(['id', 'name', 'email', 'role', 'profile_photo_path', 'is_active']),
            // Lets the form show only the chosen class's students.
            'classRosters' => CourseClass::query()->get()
                ->mapWithKeys(fn (CourseClass $class): array => [$class->id => collect($class->rosterIds())->map(fn ($id): int => (int) $id)->values()]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);
        $memberIds = $this->memberIds($validated);
        $this->assertInClassRoster((int) $validated['course_class_id'], $memberIds);

        // One write, so a failure cannot leave a workgroup without its members.
        Workgroup::create(Arr::only($validated, [
            'subject_id', 'course_class_id', 'name', 'lecturer_id', 'team_leader_id',
        ]) + ['member_ids' => $memberIds]);

        return back()->with('status', 'Workgroup created.');
    }

    public function update(Request $request, Workgroup $workgroup): RedirectResponse
    {
        $validated = $this->validated($request, $workgroup);
        $memberIds = $this->memberIds($validated);
        $this->assertInClassRoster((int) $validated['course_class_id'], $memberIds);
        $assignedMemberIds = $workgroup->tasks
            ->pluck('assigned_to')
            ->filter()
            ->unique()
            ->map(fn ($id): int => (int) $id);

        if ($assignedMemberIds->diff($memberIds)->isNotEmpty()) {
            return back()->withInput()->withErrors([
                'member_ids' => 'Reassign this workgroup\'s tasks before removing assigned students.',
            ]);
        }

        $workgroup->update(Arr::only($validated, [
            'subject_id', 'course_class_id', 'name', 'lecturer_id', 'team_leader_id',
        ]) + ['member_ids' => array_values(array_unique(array_map('intval', $memberIds)))]);

        return back()->with('status', 'Workgroup updated.');
    }

    public function destroy(Workgroup $workgroup): RedirectResponse
    {
        return value(function () use ($workgroup): RedirectResponse {
            $lockedWorkgroup = Workgroup::query()->lockForUpdate()->findOrFail($workgroup->id);

            if ($lockedWorkgroup->tasks->isNotEmpty() || $lockedWorkgroup->reports()->exists()) {
                return back()->with('error', 'Workgroups with tasks or reports cannot be deleted.');
            }

            $lockedWorkgroup->delete();

            return back()->with('status', 'Workgroup deleted.');
        });
    }

    public function addMember(Request $request, Workgroup $workgroup): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
        ]);

        $member = User::findOrFail($validated['user_id']);

        if (! in_array($member->role, ['team_member', 'team_leader'], true)) {
            return back()->with('error', 'Only students can join a workgroup.');
        }

        if ($workgroup->course_class_id === null
            || ! $workgroup->courseClass->students()->whereKey($member->id)->exists()) {
            return back()->with('error', 'Only students on the workgroup\'s class roster can join it. Add the student to the class first.');
        }

        $workgroup->members()->syncWithoutDetaching([$member->id]);

        return back()->with('status', 'Member added.');
    }

    public function removeMember(Request $request, Workgroup $workgroup): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
        ]);
        $member = User::findOrFail($validated['user_id']);

        if (! in_array($member->role, ['team_member', 'team_leader'], true)
            || ! $workgroup->members()->whereKey($member->id)->exists()) {
            return back()->with('error', 'That student is not a member of this workgroup.');
        }

        if ((int) $workgroup->team_leader_id === (int) $validated['user_id']
            || $workgroup->tasks->contains('assigned_to', (int) $validated['user_id'])) {
            return back()->with('error', 'The workgroup leader or a student with assigned tasks cannot be removed.');
        }

        $workgroup->members()->detach($validated['user_id']);

        return back()->with('status', 'Member removed.');
    }

    private function validated(Request $request, ?Workgroup $workgroup = null): array
    {
        // The form only asks for the class; its subject is taken from the class.
        if (! $request->filled('subject_id') && $request->filled('course_class_id')) {
            $request->merge(['subject_id' => CourseClass::query()->whereKey($request->integer('course_class_id'))->value('subject_id')]);
        }

        $validated = $request->validate([
            'subject_id' => ['required', 'exists:subjects,id'],
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('workgroups')->where(
                    fn ($query) => $query->where('subject_id', $request->integer('subject_id'))
                )->ignore($workgroup?->id),
            ],
            'lecturer_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'lecturer')],
            // The class must belong to the chosen subject.
            'course_class_id' => [
                'required', 'integer',
                Rule::exists('course_classes', 'id')->where('subject_id', $request->integer('subject_id')),
            ],
            // Optional: the lecturer normally picks the leader when assigning a task.
            // The admin only sets it to fix a mistake. Any student account can lead.
            'team_leader_id' => ['nullable', 'integer', Rule::exists('users', 'id')->whereIn('role', ['team_member', 'team_leader'])],
            'member_names' => ['nullable', 'string', 'max:10000'],
            'member_ids' => ['nullable', 'array'],
            'member_ids.*' => ['integer', Rule::exists('users', 'id')->whereIn('role', ['team_member', 'team_leader'])],
        ], [
            'course_class_id.exists' => 'Choose a class that belongs to the selected subject.',
        ]);

        // No lecturer chosen: use the class's lecturer, so the group shows up for them.
        if (empty($validated['lecturer_id']) && ! empty($validated['course_class_id'])) {
            $validated['lecturer_id'] = CourseClass::query()->whereKey($validated['course_class_id'])->value('lecturer_id');
        }

        return $validated;
    }

    /** A workgroup is a smaller group made only of students on its class roster. */
    private function assertInClassRoster(int $classId, array $memberIds): void
    {
        $outside = User::query()
            ->whereIn('id', $memberIds)
            ->whereNotIn('id', CourseClass::findOrFail($classId)->rosterIds())
            ->orderBy('name')
            ->pluck('name');

        if ($outside->isNotEmpty()) {
            throw ValidationException::withMessages([
                'member_ids' => 'These students are not on the class roster: '.$outside->implode(', ').'. Add them to the class first.',
            ]);
        }
    }

    private function memberIds(array $validated): array
    {
        if (array_key_exists('member_names', $validated)) {
            $names = collect(preg_split('/\R/', $validated['member_names'] ?? '') ?: [])
                ->map(fn (string $name): string => trim($name))
                ->filter()
                ->unique(fn (string $name): string => mb_strtolower($name))
                ->values();

            $leaderIds = array_filter([(int) ($validated['team_leader_id'] ?? 0)]);

            if ($names->isEmpty()) {
                return array_values($leaderIds);
            }

            $normalizedNames = $names->map(fn (string $name): string => mb_strtolower($name));
            $matches = User::query()
                ->whereIn('role', ['team_member', 'team_leader'])
                ->whereIn('name', $normalizedNames->all())
                ->get(['id', 'name'])
                ->groupBy(fn (User $user): string => mb_strtolower($user->name));

            $memberIds = $leaderIds;

            foreach ($names as $name) {
                $nameMatches = $matches->get(mb_strtolower($name), collect());

                if ($nameMatches->count() !== 1) {
                    throw ValidationException::withMessages([
                        'member_names' => $nameMatches->isEmpty()
                            ? "No existing team member named {$name} was found."
                            : "More than one team member is named {$name}; use member IDs instead.",
                    ]);
                }

                $memberIds[] = (int) $nameMatches->first()->id;
            }

            return array_values(array_unique($memberIds));
        }

        return collect($validated['member_ids'] ?? [])
            ->push($validated['team_leader_id'] ?? null)
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }
}
