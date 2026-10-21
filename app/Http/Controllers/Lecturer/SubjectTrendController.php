<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class SubjectTrendController extends Controller
{
    /**
     * "View subject trend": completion trend for every workgroup of a subject
     * the lecturer is responsible for.
     */
    public function show(Request $request, Subject $subject): JsonResponse
    {
        $user = $request->user();

        try {
            $owns = $user->role === 'admin'
                || $subject->workgroups()->where('lecturer_id', $user->id)->exists();
        } catch (Throwable $exception) {
            return $this->retryResponse($exception);
        }

        abort_unless($owns, 403, 'Access denied.');

        try {
            // A lecturer sees only their own groups; another lecturer's groups stay private.
            $workgroups = $subject->workgroups()
                ->when($user->role !== 'admin', fn ($query) => $query->where('lecturer_id', $user->id))
                ->orderBy('name')
                ->with('progressTrends')
                ->get()
                ->map(function ($workgroup): array {
                    $series = $workgroup->progressTrends
                        ->sortBy('recorded_at')
                        ->map(fn ($trend): array => [
                            'date' => $trend->recorded_at->toDateString(),
                            'completion_percentage' => $trend->completion_percentage,
                        ])->values();

                    return [
                        'workgroup_id' => $workgroup->id,
                        'name' => $workgroup->name,
                        'latest_completion_percentage' => $series->last()['completion_percentage'] ?? null,
                        'series' => $series,
                    ];
                });
        } catch (Throwable $exception) {
            return $this->retryResponse($exception);
        }

        $hasProgressData = $workgroups->contains(fn (array $workgroup): bool => $workgroup['series']->isNotEmpty());

        return response()->json([
            'subject' => $subject->only(['id', 'code', 'name']),
            'status' => $hasProgressData ? 'success' : 'no_data',
            'message' => $hasProgressData ? null : 'No progress data available for this subject.',
            'workgroups' => $workgroups,
        ]);
    }

    private function retryResponse(Throwable $exception): JsonResponse
    {
        Log::error('Unable to retrieve subject progress trend.', ['exception' => $exception]);

        return response()->json([
            'status' => 'error',
            'message' => 'Unable to retrieve progress data right now. Please retry.',
            'retry' => true,
        ], 503);
    }
}
