<?php

namespace App\Services;

use Google\Cloud\Firestore\CollectionReference;
use Kreait\Firebase\Contract\Firestore;
use RuntimeException;

class FirestoreTaskMigration
{
    public function __construct(
        private readonly Firestore $firestore,
        private readonly FirestoreTaskStore $taskStore,
    ) {}

    public function transfer(bool $dryRun = false): int
    {
        $database = $this->firestore->database();
        $sourceCollection = $database->collection('Tasks');
        $workgroups = $database->collection('workgroups');
        $plannedTransfers = [];

        foreach ($sourceCollection->documents() as $source) {
            $task = $source->data();
            $workgroup = $this->resolveWorkgroup(
                $workgroups,
                $task['group_id'] ?? null,
                $task['group_name'] ?? null,
                $source->id(),
            );

            $plannedTransfers[] = [
                'task_id' => $source->id(),
                'task' => $this->normalizeTask($task, $workgroup, $source->id()),
            ];
        }

        if ($dryRun) {
            return count($plannedTransfers);
        }

        foreach ($plannedTransfers as $transfer) {
            $this->taskStore->put(
                $transfer['task']['workgroup_id'],
                $transfer['task_id'],
                $transfer['task'],
            );

            $sourceCollection->document($transfer['task_id'])->delete();
        }

        return count($plannedTransfers);
    }

    private function resolveWorkgroup(
        CollectionReference $workgroups,
        mixed $groupId,
        mixed $groupName,
        string $taskId,
    ): array {
        if (is_string($groupId) || is_int($groupId)) {
            $groupId = (string) $groupId;
            $snapshot = $workgroups->document($groupId)->snapshot();

            if ($snapshot->exists()) {
                return ['id' => $snapshot->id(), 'data' => $snapshot->data()];
            }

            $sqlGroup = $workgroups->document('sql-'.$groupId)->snapshot();
            if ($sqlGroup->exists()) {
                return ['id' => $sqlGroup->id(), 'data' => $sqlGroup->data()];
            }
        }

        if (is_string($groupName) && $groupName !== '') {
            $matches = $workgroups->where('name', '=', $groupName)->documents();
            $matchingGroups = [];

            foreach ($matches as $match) {
                $matchingGroups[] = $match;
            }

            if (count($matchingGroups) === 1) {
                return [
                    'id' => $matchingGroups[0]->id(),
                    'data' => $matchingGroups[0]->data(),
                ];
            }

            if (count($matchingGroups) > 1) {
                throw new RuntimeException("Task {$taskId} matches multiple workgroups named {$groupName}.");
            }
        }

        throw new RuntimeException("Task {$taskId} does not resolve to an existing Firestore workgroup.");
    }

    private function normalizeTask(
        array $task,
        array $workgroup,
        string $taskId,
    ): array {
        $groupData = $workgroup['data'];
        $members = $task['assigned_students'] ?? $task['members'] ?? [];

        if (! is_array($members)) {
            throw new RuntimeException("Task {$taskId} has invalid assigned student data.");
        }

        $normalizedMembers = [];
        $assignedLeader = null;

        foreach ($members as $member) {
            if (is_string($member) || is_int($member)) {
                $member = ['student_id' => (string) $member, 'role' => 'team_member'];
            }

            if (! is_array($member)) {
                throw new RuntimeException("Task {$taskId} contains an invalid assigned student.");
            }

            $memberId = $member['student_id'] ?? $member['user_id'] ?? $member['id'] ?? null;
            if ($memberId !== null) {
                $member['student_id'] = (string) $memberId;
            }
            $member['role'] = $member['role'] ?? 'team_member';
            $normalizedMembers[] = $member;

            if ($member['role'] === 'team_leader') {
                $assignedLeader = $member;
            }
        }

        $leader = $task['leader'] ?? $assignedLeader;
        $leaderId = $task['leader_id']
            ?? $task['team_leader_id']
            ?? (is_array($leader) ? ($leader['student_id'] ?? $leader['user_id'] ?? $leader['id'] ?? null) : $leader)
            ?? null;

        if (is_string($leader) || is_int($leader)) {
            $leaderId = (string) $leader;
            $leader = ['student_id' => (string) $leader, 'role' => 'team_leader'];
        } elseif (! is_array($leader) && $leaderId !== null) {
            $leader = ['student_id' => (string) $leaderId, 'role' => 'team_leader'];
        }

        if (is_array($leader) && $leaderId !== null) {
            $leader['student_id'] = (string) $leaderId;
            $leader['role'] = 'team_leader';
        }

        if ($leaderId === null) {
            throw new RuntimeException("Task {$taskId} has no task-specific team leader.");
        }

        if ($leaderId !== null) {
            $leaderId = (string) $leaderId;
            $leaderIndex = null;

            foreach ($normalizedMembers as $index => $member) {
                if (($member['student_id'] ?? null) === $leaderId) {
                    $leaderIndex = $index;
                    break;
                }
            }

            if ($leaderIndex === null) {
                throw new RuntimeException("Task {$taskId} designates a team leader who is not assigned to it.");
            }

            $normalizedMembers[$leaderIndex]['role'] = 'team_leader';
            $leader = $normalizedMembers[$leaderIndex];
        }

        return array_merge($task, [
            'task_name' => $task['task_name'] ?? $task['name'] ?? $task['title'] ?? $taskId,
            'deadline' => $task['deadline'] ?? $task['due_date'] ?? null,
            'members' => $normalizedMembers,
            'leader' => $leader,
            'leader_id' => $leaderId === null ? null : (string) $leaderId,
            'status' => $task['status'] ?? 'pending',
            'workgroup_id' => (string) ($groupData['workgroup_id'] ?? $groupData['sql_workgroup_id'] ?? $workgroup['id']),
            'workgroup_document_id' => $workgroup['id'],
            'workgroup_name' => $groupData['name'] ?? $task['group_name'] ?? null,
            'source_task_id' => $taskId,
        ]);
    }
}
