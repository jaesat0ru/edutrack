<?php

namespace App\Http\Controllers;

use App\Models\AcademicRecord;
use App\Services\HistoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CgpaController extends Controller
{
    public function __construct(
        private readonly HistoryService $history,
    ) {}

    public function show(Request $request): View
    {
        $results = $request->user()->academicRecords()
            ->whereNotNull('semester')
            ->orderBy('semester')
            ->get();

        return view('dashboard.cgpa-planner', [
            'cgpaGoal' => $request->user()->cgpa_goal,
            'results' => $results,
            'latestCgpa' => $results->last()?->cgpa,
            'prediction' => $this->prediction($results),
        ]);
    }

    /** Save (or correct) the student's CGPA for one semester. */
    public function storeResult(Request $request): RedirectResponse
    {
        Gate::authorize('create', AcademicRecord::class);

        $validated = $request->validate([
            'semester' => ['required', 'integer', 'between:1,8'],
            'cgpa' => ['required', 'numeric', 'between:0,4'],
        ], [
            'cgpa.between' => 'CGPA must be between 0.00 and 4.00.',
        ]);

        $request->user()->academicRecords()->updateOrCreate(
            ['semester' => (int) $validated['semester']],
            ['cgpa' => $validated['cgpa'], 'recorded_at' => today()],
        );

        $this->history->record(
            $request->user(),
            'cgpa',
            'CGPA update',
            "You saved your Semester {$validated['semester']} CGPA.",
        );

        return back()->with('status', "Semester {$validated['semester']} result saved.");
    }

    public function destroyResult(AcademicRecord $record): RedirectResponse
    {
        Gate::authorize('delete', $record);

        $record->delete();

        return back()->with('status', "Semester {$record->semester} result removed.");
    }

    /**
     * Trend from the last two saved semesters.
     *
     * @return array{trend: string, text: string}|null
     */
    private function prediction(Collection $results): ?array
    {
        if ($results->count() < 2) {
            return null;
        }

        [$previous, $latest] = [$results[$results->count() - 2], $results->last()];
        $change = round((float) $latest->cgpa - (float) $previous->cgpa, 2);
        $from = sprintf('Your CGPA went from %s (Sem %d) to %s (Sem %d).', number_format((float) $previous->cgpa, 2), $previous->semester, number_format((float) $latest->cgpa, 2), $latest->semester);

        return match (true) {
            $change >= 0.05 => ['trend' => 'Improving', 'text' => $from.' Keep it up!'],
            $change <= -0.05 => ['trend' => 'Declining', 'text' => $from.' Check your overdue tasks and plan extra study time.'],
            default => ['trend' => 'Stable', 'text' => $from.' Steady. Small improvements each semester add up.'],
        };
    }

    public function updateGoal(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'cgpa_goal' => ['required', 'numeric', 'min:0', 'max:4'],
        ]);

        $user = $request->user();
        $user->update(['cgpa_goal' => $validated['cgpa_goal']]);

        $this->history->record(
            $user,
            'cgpa',
            'CGPA update',
            'You have updated your new CGPA goal.',
        );

        return back()->with('status', 'CGPA goal saved.');
    }
}
