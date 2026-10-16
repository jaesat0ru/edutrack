<?php

namespace App\Services;

use App\Models\Workgroup;
use Kreait\Firebase\Contract\Firestore;
use RuntimeException;

class FirestoreTaskStore
{
    public function __construct(
        private readonly Firestore $firestore,
    ) {}

    public function create(Workgroup $workgroup, array $task): string
    {
        $database = $this->firestore->database();
        $documentId = 'sql-'.$workgroup->getKey();
        $groupDocument = $database->collection('workgroups')->document($documentId);
        $snapshot = $groupDocument->snapshot();
        if ($snapshot->exists()
            && (string) ($snapshot->data()['workgroup_id'] ?? $snapshot->data()['sql_workgroup_id'] ?? '') !== (string) $workgroup->getKey()) {
            throw new RuntimeException("Firestore workgroup document {$documentId} already belongs to another workgroup.");
        }

        $groupDocument->set([
            'workgroup_id' => (string) $workgroup->getKey(),
            'sql_workgroup_id' => (string) $workgroup->getKey(),
            'name' => $workgroup->name,
            'subject_id' => (string) $workgroup->subject_id,
            'lecturer_id' => (string) $workgroup->lecturer_id,
            'students' => $workgroup->members->map(fn ($student): array => [
                'student_id' => (string) $student->id,
                'name' => $student->name,
                'email' => $student->email,
            ])->values()->all(),
            'student_ids' => $workgroup->members->pluck('id')->map(fn ($id): string => (string) $id)->values()->all(),
        ], ['merge' => true]);

        $taskDocument = $database->collection('tasks')->newDocument();
        $taskId = $taskDocument->id();
        $taskDocument->set($task + [
            'task_id' => $taskId,
            'workgroup_id' => (string) $workgroup->getKey(),
            'workgroup_document_id' => $documentId,
            'sql_workgroup_id' => (string) $workgroup->getKey(),
            'workgroup_name' => $workgroup->name,
        ]);

        return $taskId;
    }

    public function put(string $workgroupDocumentId, string $taskId, array $task): void
    {
        $this->firestore
            ->database()
            ->collection('workgroups')
            ->document($workgroupDocumentId)
            ->collection('tasks')
            ->document($taskId)
            ->set($task);
    }
}
