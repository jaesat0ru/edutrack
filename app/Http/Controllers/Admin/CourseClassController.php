<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseClass;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin manages the classes of each subject (e.g. WAD201 - SWE 5).
 */
class CourseClassController extends Controller
{
    public function index(): View
    {
        return view('admin.manage-classes', [
            'classes' => CourseClass::query()
                ->with(['subject:id,code,name', 'lecturer:id,name'])
                ->withCount('workgroups')
                ->get()
                ->sortBy(fn (CourseClass $class): string => $class->subject?->code.' '.$class->name, SORT_NATURAL)
                ->values(),
            'subjects' => Subject::query()->orderBy('code')->get(['id', 'code', 'name']),
            'lecturers' => User::query()->where('role', 'lecturer')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        CourseClass::create($this->validated($request));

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

        $courseClass->update($validated);

        return back()->with('status', 'Class updated.');
    }

    public function destroy(CourseClass $courseClass): RedirectResponse
    {
        return DB::transaction(function () use ($courseClass): RedirectResponse {
            $locked = CourseClass::query()->lockForUpdate()->findOrFail($courseClass->id);

            if ($locked->workgroups()->exists()) {
                return back()->with('error', 'Move or delete the class\'s workgroups before deleting the class.');
            }

            $locked->delete();

            return back()->with('status', 'Class deleted.');
        });
    }

    private function validated(Request $request, ?CourseClass $courseClass = null): array
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);

        return $request->validate([
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'name' => [
                'required', 'string', 'max:50',
                Rule::unique('course_classes', 'name')
                    ->where(fn ($query) => $query->where('subject_id', $request->integer('subject_id')))
                    ->ignore($courseClass?->id),
            ],
            'lecturer_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'lecturer')],
        ], [
            'name.unique' => 'This subject already has a class with that name.',
        ]);
    }
}
