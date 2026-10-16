<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Workgroup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AcademicRecordController extends Controller
{
    public function store(Request $request, User $student): JsonResponse
    {
        abort_unless(in_array($student->role, ['team_member', 'team_leader'], true), 404);

        $lecturer = $request->user();
        $monitorsStudent = Workgroup::query()
            ->where('lecturer_id', $lecturer->id)
            ->where(function ($query) use ($student): void {
                $query->where('team_leader_id', $student->id)
                    ->orWhereHas('members', fn ($members) => $members->whereKey($student->id));
            })
            ->exists();

        abort_unless($monitorsStudent, 403, 'You can only record CGPA for students in your workgroups.');

        $validated = $request->validate([
            'cgpa' => ['required', 'numeric', 'between:0,4'],
            'recorded_at' => ['required', 'date', 'before_or_equal:today'],
        ]);

        $record = $student->academicRecords()
            ->whereDate('recorded_at', $validated['recorded_at'])
            ->first();

        if ($record === null) {
            $record = $student->academicRecords()->create([
                'cgpa' => $validated['cgpa'],
                'recorded_at' => $validated['recorded_at'],
            ]);
        } else {
            $record->update(['cgpa' => $validated['cgpa']]);
        }

        return response()->json([
            'record' => $record->only(['id', 'user_id', 'cgpa', 'recorded_at']),
        ], 201);
    }
}
