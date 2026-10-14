<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SubjectController extends Controller
{
    public function index(): View
    {
        return view('admin.manage-subjects', [
            'subjects' => Subject::query()->with('lecturer')->withCount('workgroups')->orderBy('code')->get(),
            'lecturers' => User::query()->where('role', 'lecturer')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Subject::create($this->validated($request));

        return back()->with('status', 'Subject created.');
    }

    public function update(Request $request, Subject $subject): RedirectResponse
    {
        $subject->update($this->validated($request, $subject));

        return back()->with('status', 'Subject updated.');
    }

    public function destroy(Subject $subject): RedirectResponse
    {
        return DB::transaction(function () use ($subject): RedirectResponse {
            $lockedSubject = Subject::query()->lockForUpdate()->findOrFail($subject->id);

            if ($lockedSubject->workgroups()->exists()) {
                return back()->with('error', 'Move or delete the subject\'s workgroups before deleting the subject.');
            }

            $lockedSubject->delete();

            return back()->with('status', 'Subject deleted.');
        });
    }

    private function validated(Request $request, ?Subject $subject = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:255', Rule::unique('subjects', 'code')->ignore($subject?->id)],
            'name' => ['required', 'string', 'max:255'],
            'lecturer_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'lecturer')],
            'credits' => ['required', 'integer', 'between:1,30'],
            'semester' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
