<?php

namespace App\Http\Controllers;

use App\Services\HistoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CgpaController extends Controller
{
    public function __construct(
        private readonly HistoryService $history,
    ) {}

    public function show(Request $request): View
    {
        return view('dashboard.cgpa-planner', [
            'cgpaGoal' => $request->user()->cgpa_goal,
        ]);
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
