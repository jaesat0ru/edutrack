<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseClass;
use App\Models\Subject;
use App\Models\Task;
use App\Models\User;
use App\Services\FirestoreClassStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

/**
 * Admin manages the classes of each subject (e.g. WAD201 - SWE 5).
 */
class CourseClassController extends Controller
{
    public function index(): View
    {
        return view('admin.manage-classes', [
            'classes' => CourseClass::query()
                ->with(['subject:id,code,name', 'lecturer:id,name', 'students:id'])
                ->withCount(['workgroups', 'students'])
                ->get()
                ->sortBy(fn (CourseClass $class): string => $class->subject?->code.' '.$class->name, SORT_NATURAL)
                ->values(),
            'subjects' => Subject::query()->orderBy('code')->get(['id', 'code', 'name']),
            'lecturers' => User::query()->where('role', 'lecturer')->orderBy('name')->get(['id', 'name']),
            'students' => User::query()->whereIn('role', ['team_member', 'team_leader'])->orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);

        $class = DB::transaction(function () use ($validated): CourseClass {
            $class = CourseClass::create(Arr::except($validated, 'student_ids'));
            $this->syncRoster($class, $validated['student_ids']);

            return $class;
        });

        return $this->withMirrorWarning(
            back()->with('status', 'Class created. The lecturer can see it now.'),
            fn () => app(FirestoreClassStore::class)->put($class),
        );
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

        DB::transaction(function () use ($courseClass, $validated, $removedIds): void {
            $courseClass->update(Arr::except($validated, 'student_ids'));
            $this->syncRoster($courseClass, $validated['student_ids']);

            // A workgroup only holds students of its own class.
            if ($removedIds !== []) {
                DB::table('workgroup_user')
                    ->whereIn('workgroup_id', $courseClass->workgroups()->pluck('id'))
                    ->whereIn('user_id', $removedIds)
                    ->delete();
            }
        });

        return $this->withMirrorWarning(
            back()->with('status', 'Class updated.'),
            fn () => app(FirestoreClassStore::class)->put($courseClass->fresh()),
        );
    }

    public function destroy(CourseClass $courseClass): RedirectResponse
    {
        $response = DB::transaction(function () use ($courseClass): RedirectResponse {
            $locked = CourseClass::query()->lockForUpdate()->findOrFail($courseClass->id);

            if ($locked->workgroups()->exists()) {
                return back()->with('error', 'Move or delete the class\'s workgroups before deleting the class.');
            }

            $locked->delete();

            return back()->with('status', 'Class deleted.');
        });

        if ($response->getSession()?->has('status') && ! CourseClass::query()->whereKey($courseClass->id)->exists()) {
            return $this->withMirrorWarning($response, fn () => app(FirestoreClassStore::class)->delete($courseClass->id));
        }

        return $response;
    }

    // MySQL is the source of truth; a Firestore failure only adds a warning.
    private function withMirrorWarning(RedirectResponse $response, callable $mirror): RedirectResponse
    {
        try {
            $mirror();
        } catch (Throwable $exception) {
            Log::warning('Firestore class mirror failed', ['message' => $exception->getMessage()]);

            return $response->with('warning', 'The class was saved, but the Firestore copy could not be updated.');
        }

        return $response;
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
            ->merge(Task::query()->whereIn('workgroup_id', $groupIds)->whereIn('assigned_to', $removedIds)->pluck('assigned_to'))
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
        $conflicts = DB::table('course_class_user')
            ->join('course_classes', 'course_classes.id', '=', 'course_class_user.course_class_id')
            ->join('users', 'users.id', '=', 'course_class_user.user_id')
            ->where('course_class_user.subject_id', $validated['subject_id'])
            ->whereIn('course_class_user.user_id', $validated['student_ids'])
            ->when($courseClass, fn ($query) => $query->where('course_class_user.course_class_id', '!=', $courseClass->id))
            ->get(['users.name as student', 'course_classes.name as class']);

        if ($conflicts->isNotEmpty()) {
            throw ValidationException::withMessages([
                'student_ids' => 'Already in another class of this subject: '
                    .$conflicts->map(fn ($row): string => "{$row->student} ({$row->class})")->implode(', ').'.',
            ]);
        }

        return $validated;
    }
}
