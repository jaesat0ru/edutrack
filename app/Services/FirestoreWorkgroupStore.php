<?php

namespace App\Services;

use App\Models\Subject;
use App\Models\Workgroup;
use Kreait\Firebase\Contract\Firestore;
use RuntimeException;

class FirestoreWorkgroupStore
{
    public function __construct(
        private readonly Firestore $firestore,
    ) {}

    public function create(Workgroup $workgroup, Subject $subject, array $students): void
    {
        $documentId = 'sql-'.$workgroup->getKey();
        $groupDocument = $this->firestore
            ->database()
            ->collection('workgroups')
            ->document($documentId);
        $snapshot = $groupDocument->snapshot();

        if ($snapshot->exists()
            && (string) ($snapshot->data()['workgroup_id'] ?? $snapshot->data()['sql_workgroup_id'] ?? '') !== (string) $workgroup->getKey()) {
            throw new RuntimeException("Firestore workgroup document {$documentId} already belongs to another workgroup.");
        }

        $groupDocument->set([
                'workgroup_id' => (string) $workgroup->getKey(),
                'name' => $workgroup->name,
                'subject_id' => (string) $subject->getKey(),
                'subject' => [
                    'id' => (string) $subject->getKey(),
                    'code' => $subject->code,
                    'name' => $subject->name,
                ],
                'students' => array_values($students),
                'student_ids' => array_values(array_map(
                    fn (array $student): string => (string) $student['student_id'],
                    $students,
                )),
                'lecturer_id' => (string) $workgroup->lecturer_id,
                'created_at' => $workgroup->created_at?->toIso8601String(),
            ]);
    }
}
