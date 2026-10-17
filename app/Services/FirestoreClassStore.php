<?php

namespace App\Services;

use App\Models\CourseClass;
use Kreait\Firebase\Contract\Firestore;

class FirestoreClassStore
{
    public function __construct(
        private readonly Firestore $firestore,
    ) {}

    public function put(CourseClass $class): void
    {
        $class->loadMissing('subject:id,code,name');

        $this->document($class->getKey())->set([
            'sql_id' => (string) $class->getKey(),
            'id' => $class->getKey(),
            'subject_id' => (string) $class->subject_id,
            'subject' => [
                'id' => (string) $class->subject_id,
                'code' => $class->subject?->code,
                'name' => $class->subject?->name,
            ],
            'name' => $class->name,
            'lecturer_id' => $class->lecturer_id === null ? null : (string) $class->lecturer_id,
            'student_ids' => $class->students()->pluck('users.id')->map(fn ($id): string => (string) $id)->all(),
            'created_at' => $class->created_at?->toIso8601String(),
            'updated_at' => $class->updated_at?->toIso8601String(),
        ]);
    }

    public function delete(int $classId): void
    {
        $this->document($classId)->delete();
    }

    private function document(int $classId)
    {
        return $this->firestore->database()->collection('course_classes')->document('sql-'.$classId);
    }
}
