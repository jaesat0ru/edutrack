<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseClass;
use App\Models\Subject;
use App\Models\Task;
use App\Models\User;
use App\Models\Workgroup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Admin manages the classes of each subject (e.g. WAD201 - SWE 5).
 */
class CourseClassController extends Controller
{
    public function index(): View
    {
        // Read each collection once; the per-class lookups below are then answered from memory.
        User::query()->get();
        Workgroup::query()->get();
        Subject::query()->get();

        return view('admin.manage-classes', [
            'classes' => CourseClass::query()
                ->with(['subject:id,code,name,semester', 'lecturer:id,name,profile_photo_path', 'students:id,name,profile_photo_path'])
                ->withCount(['workgroups', 'students'])
                ->get()
                ->sortBy(fn (CourseClass $class): string => $class->subject?->code.' '.$class->name, SORT_NATURAL)
                ->values(),
            'subjects' => Subject::query()->orderBy('code')->get(['id', 'code', 'name', 'semester']),
            'lecturers' => User::query()->where('role', 'lecturer')->orderBy('name')->get(['id', 'name', 'is_active']),
            'students' => User::query()->whereIn('role', ['team_member', 'team_leader'])->orderBy('name')->get(['id', 'name', 'email', 'profile_photo_path', 'is_active']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);

        $class = value(function () use ($validated): CourseClass {
            $class = CourseClass::create(Arr::except($validated, 'student_ids'));
            $this->syncRoster($class, $validated['student_ids']);

            return $class;
        });

        return back()->with('status', 'Class created. The lecturer can see it now.');
    }

    public function update(Request $request, CourseClass $courseClass): RedirectResponse
    {
        $validated = $this->validated($request, $courseClass);

        if ((int) $validated['subject_id'] !== (int) $courseClass->subject_id && $courseClass->workgroups()->exists()) {
            return back()->withInput()->withErrors([
                'subject_id' => 'Move this class\'s workgroups first, then change its subject.',
            ]);
        }

        $removedIds = array_diff($courseClass->rosterIds(), $validated['student_ids']);
        $blocked = $this->blockedRemovals($courseClass, $removedIds);

        if ($blocked->isNotEmpty()) {
            return back()->withInput()->withErrors([
                'student_ids' => 'Remove or reassign these students from their workgroup roles first: '.$blocked->implode(', ').'.',
            ]);
        }

        value(function () use ($courseClass, $validated, $removedIds): void {
            $courseClass->update(Arr::except($validated, 'student_ids'));
            $this->syncRoster($courseClass, $validated['student_ids']);

            // A workgroup only holds students of its own class.
            if ($removedIds !== []) {
                $courseClass->workgroups()->get()->each(fn (Workgroup $group) => $group->members()->detach($removedIds));
            }
        });

        return back()->with('status', 'Class updated.');
    }

    public function destroy(CourseClass $courseClass): RedirectResponse
    {
        return value(function () use ($courseClass): RedirectResponse {
            $locked = CourseClass::query()->lockForUpdate()->findOrFail($courseClass->id);

            if ($locked->workgroups()->exists()) {
                return back()->with('error', 'Move or delete the class\'s workgroups before deleting the class.');
            }

            $locked->delete();

            return back()->with('status', 'Class deleted.');
        });
    }

    /** @param array<int, int|string> $studentIds */
    private function syncRoster(CourseClass $class, array $studentIds): void
    {
        $class->students()->sync(collect($studentIds)->mapWithKeys(
            fn ($id): array => [(int) $id => ['subject_id' => $class->subject_id]]
        )->all());
    }

    /**
     * Names of students who cannot leave the roster because they lead one of the
     * class's workgroups or have tasks assigned in it.
     *
     * @param  array<int, int|string>  $removedIds
     */
    private function blockedRemovals(CourseClass $class, array $removedIds)
    {
        if ($removedIds === []) {
            return collect();
        }

        $groupIds = $class->workgroups()->pluck('id');
        $busy = $class->workgroups()->whereIn('team_leader_id', $removedIds)->pluck('team_leader_id')
            ->merge(Task::forWorkgroups($groupIds)->whereIn('assigned_to', collect($removedIds)->map(fn ($id): int => (int) $id)->all())->pluck('assigned_to'))
            ->unique();

        return User::query()->whereIn('id', $busy)->orderBy('name')->pluck('name');
    }

    private function validated(Request $request, ?CourseClass $courseClass = null): array
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);

        $validated = $request->validate([
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'name' => [
                'required', 'string', 'max:50',
                Rule::unique('course_classes', 'name')
                    ->where(fn ($query) => $query->where('subject_id', $request->integer('subject_id')))
                    ->ignore($courseClass?->id),
            ],
            'lecturer_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'lecturer')],
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => ['integer', 'distinct', Rule::exists('users', 'id')->whereIn('role', ['team_member', 'team_leader'])],
        ], [
            'name.unique' => 'This subject already has a class with that name.',
        ]);

        $validated['student_ids'] = array_map('intval', $validated['student_ids'] ?? []);

        // One class per subject for each student.
        $conflicts = CourseClass::query()
            ->where('subject_id', (int) $validated['subject_id'])
            ->get()
            ->reject(fn (CourseClass $other): bool => $courseClass !== null && (int) $other->id === (int) $courseClass->id)
            ->flatMap(fn (CourseClass $other) => User::query()
                ->whereIn('id', array_intersect($other->rosterIds(), $validated['student_ids']))
                ->get()
                ->map(fn (User $student): object => (object) ['student' => $student->name, 'class' => $other->name]));

        if ($conflicts->isNotEmpty()) {
            throw ValidationException::withMessages([
                'student_ids' => 'Already in another class of this subject: '
                    .$conflicts->map(fn ($row): string => "{$row->student} ({$row->class})")->implode(', ').'.',
            ]);
        }

        return $validated;
    }
}
