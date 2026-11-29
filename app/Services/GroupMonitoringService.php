<?php

namespace App\Services;

use App\Models\Report;
use App\Models\AcademicRecord;
use App\Models\Task;
use App\Models\TaskSubmission;use App\Models\User;
use App\Models\Workgroup;
use Illuminate\Support\Collection;

class GroupMonitoringService
{
    public function __construct(
        private readonly AcademicRiskService $academicRisk,
        private readonly ContributionService $contributions,
    ) {}

    /**
     * Aggregated monitoring data for one workgroup, matching the lecturer
     * dashboard: progress, contribution balance, plagiarism risk, per-member
     * rows, and generated alerts.
     *
     * @return array{
     *     workgroup_id: int,
     *     name: string,
     *     subject: string,
     *     overall_progress: int,
     *     contribution_status: string,
     *     plagiarism_risk: string,
     *     plagiarism_score: float,
     *     members: Collection,
     *     alerts: array<int, array{type: string, message: string}>,
     *     status_label: string,
     * }
     */
    public function statsFor(Workgroup $workgroup): array
    {
        $tasks = $workgroup->tasks;
        $approvedTaskIds = TaskSubmission::forTasks($tasks->pluck('id'))
            ->filter(fn (TaskSubmission $submission): bool => $submission->status === TaskSubmission::STATUS_APPROVED)
            ->pluck('task_id')
            ->unique()
            ->all();
        $members = $workgroup->members()->orderBy('name')->get();
        $cgpaRecords = AcademicRecord::query()
            ->whereIn('user_id', $members->pluck('id'))
            ->orderBy('recorded_at')
            ->get()
            ->groupBy('user_id');

        // Same rule as contribution: only work the team leader approved counts.
        $overallProgress = (int) round((float) ($tasks->avg(
            fn (Task $task): float => ! $task->requires_proof || in_array($task->id, $approvedTaskIds, true) ? (float) $task->completion_percentage : 0.0
        ) ?? 0));

        $memberRows = $this->memberRows($workgroup, $members, $tasks, $cgpaRecords);

        $scores = $memberRows->pluck('contribution');
        $contributionStatus = 'Unknown';

        if ($scores->isNotEmpty()) {
            $spread = $scores->max() - $scores->min();
            $contributionStatus = $spread >= 30 ? 'Imbalanced' : 'Balanced';
        }

        [$plagiarismRisk, $plagiarismScore] = $this->plagiarismRisk($workgroup);

        $alerts = $this->alerts($memberRows, $contributionStatus, $plagiarismRisk, $plagiarismScore);

        $inactive = $memberRows->where('status', 'Inactive')->count();
        $statusLabel = $memberRows->isNotEmpty() && $inactive > $memberRows->count() / 2
            ? 'Low Participation'
            : 'Active';

        return [
            'workgroup_id' => $workgroup->id,
            'name' => $workgroup->name,
            'subject' => $workgroup->subject?->code ?? '—',
            'overall_progress' => $overallProgress,
            'contribution_status' => $contributionStatus,
            'plagiarism_risk' => $plagiarismRisk,
            'plagiarism_score' => $plagiarismScore,
            'members' => $memberRows,
            'alerts' => $alerts,
            'status_label' => $statusLabel,
        ];
    }

    /**
     * Workgroups a user monitors (as lecturer, or all when admin), with stats.
     *
     * @return Collection<int, array>
     */
    public function forUser(User $user, ?int $subjectId = null): Collection
    {
        $workgroups = Workgroup::query()
            ->with(['subject', 'members', 'reports.plagiarismCheck'])
            ->when($user->role !== 'admin', fn ($query) => $query->where('lecturer_id', $user->id))
            ->when($subjectId !== null, fn ($query) => $query->where('subject_id', $subjectId))
            ->orderBy('name')
            ->get();

        return $workgroups->map(fn (Workgroup $workgroup): array => $this->statsFor($workgroup));
    }

    /**
     * Workgroups led by a user, with the same performance metrics as lecturer monitoring.
     *
     * @return Collection<int, array>
     */
    public function forTeamLeader(User $user): Collection
    {
        return Workgroup::query()
            ->with('subject')
            ->where('team_leader_id', $user->id)
            ->orderBy('name')
            ->get()
            ->map(fn (Workgroup $workgroup): array => $this->statsFor($workgroup));
    }

    /**
     * @param  Collection<int, User>  $members
     * @param  Collection<int, Task>  $tasks
     * @return Collection<int, array{id: int, name: string, profile_photo_path: ?string, contribution: float, task_completion: float, activity_count: int, status: string, deadline_status: string, academic_risk: array}>
     */
    private function memberRows(Workgroup $workgroup, Collection $members, Collection $tasks, Collection $cgpaRecords): Collection
    {
        $contributions = $this->contributions->memberRowsFor($workgroup, $members)->keyBy('id');
        // Before anyone has approved work, everyone is at 0%; that is not a warning sign yet.
        $groupHasApprovedWork = $contributions->sum('contribution') > 0;

        return $members->map(function (User $member) use ($tasks, $cgpaRecords, $contributions, $groupHasApprovedWork, $members): array {
            $assigned = $tasks->where('assigned_to', $member->id);
            $contribution = $contributions->get($member->id);
            $academicRisk = $this->academicRisk->assess(
                $assigned,
                $cgpaRecords->get($member->id, collect()),
                $groupHasApprovedWork ? (float) ($contribution['contribution'] ?? 0) : null,
                $members->count(),
            );

            $overdue = $assigned->contains(
                fn (Task $task): bool => $task->status !== 'completed'
                    && $task->due_date !== null
                    && $task->due_date->isPast()
            );

            return [
                'id' => $member->id,
                'name' => $member->name,
                'profile_photo_path' => $member->profile_photo_path,
                'contribution' => $contribution['contribution'] ?? 0,
                'task_completion' => $contribution['task_completion'] ?? 0,
                'activity_count' => $contribution['activity_count'] ?? 0,
                'status' => $contribution['status'] ?? 'Inactive',
                'deadline_status' => $overdue ? 'Overdue' : 'On Time',
                'academic_risk' => $academicRisk,
            ];
        });
    }

    /**
     * @return array{0: string, 1: float}
     */
    private function plagiarismRisk(Workgroup $workgroup): array
    {
        $scores = Report::query()
            ->where('workgroup_id', $workgroup->id)
            ->with('plagiarismCheck')
            ->get()
            ->pluck('plagiarismCheck')
            ->filter(fn ($check): bool => $check !== null
                && $check->status === 'completed'
                && data_get($check->details, 'outcome') !== 'original')
            ->pluck('similarity_score');

        $max = (float) ($scores->max() ?? 0);

        $risk = match (true) {
            $scores->isEmpty() => 'None',
            $max >= 60 => 'High',
            $max >= 30 => 'Medium',
            default => 'Low',
        };

        return [$risk, round($max, 2)];
    }

    /**
     * @param  Collection<int, array>  $memberRows
     * @return array<int, array{type: string, message: string}>
     */
    private function alerts(Collection $memberRows, string $contributionStatus, string $plagiarismRisk, float $plagiarismScore): array
    {
        $alerts = [];

        foreach ($memberRows as $row) {
            if ($row['academic_risk']['at_risk']) {
                $alerts[] = [
                    'type' => 'academic_risk',
                    'student_id' => $row['id'],
                    'message' => "{$row['name']} is at risk: ".implode('; ', $row['academic_risk']['reasons']),
                ];
            }

            if ($row['deadline_status'] === 'Overdue') {
                $alerts[] = ['type' => 'deadline', 'message' => "{$row['name']} has overdue tasks"];
            }
        }

        if ($contributionStatus === 'Imbalanced') {
            $alerts[] = ['type' => 'contribution', 'message' => 'Group has an imbalanced contribution status'];
        }

        if ($plagiarismRisk === 'High' || $plagiarismRisk === 'Medium') {
            $alerts[] = ['type' => 'plagiarism', 'message' => "Plagiarism risk: {$plagiarismScore}% similarity detected"];
        }

        return $alerts;
    }
}
