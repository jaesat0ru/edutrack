<?php

namespace App\Services;

use App\Models\Workgroup;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Collection;
use Kreait\Firebase\Contract\Firestore;
use Illuminate\Support\Str;
use Throwable;

class FirestoreWorkgroupCatalog
{
    /**
     * Keep lecturer workgroups that have a corresponding Firestore workgroup document.
     *
     * @param  Collection<int, Workgroup>  $workgroups
     * @return Collection<int, Workgroup>
     */
    public function existingInFirestore(Collection $workgroups): Collection
    {
        try {
            $documents = app(Firestore::class)
                ->database()
                ->collection('workgroups')
                ->documents();
            $firestoreGroups = [];

            foreach ($documents as $document) {
                $firestoreGroups[] = [
                    'id' => $document->id(),
                    'data' => $document->data(),
                ];
            }

            $matchedFirestoreGroups = [];

            return $workgroups->filter(function (Workgroup $workgroup) use ($firestoreGroups, &$matchedFirestoreGroups): bool {
                foreach ($firestoreGroups as $firestoreGroup) {
                    if (isset($matchedFirestoreGroups[$firestoreGroup['id']])) {
                        continue;
                    }

                    $data = $firestoreGroup['data'];
                    $storedLecturerId = $data['lecturer_id'] ?? null;
                    if ($storedLecturerId !== null && (string) $storedLecturerId !== (string) $workgroup->lecturer_id) {
                        continue;
                    }

                    $sqlId = $data['sql_workgroup_id'] ?? $data['workgroup_id'] ?? null;

                    if ($sqlId !== null && (string) $sqlId === (string) $workgroup->getKey()) {
                        $matchedFirestoreGroups[$firestoreGroup['id']] = true;
                        return true;
                    }

                    if ($firestoreGroup['id'] === 'sql-'.$workgroup->getKey()) {
                        $matchedFirestoreGroups[$firestoreGroup['id']] = true;
                        return true;
                    }

                    $storedName = $data['name'] ?? null;
                    if (is_string($storedName) && mb_strtolower(trim($storedName)) === mb_strtolower(trim($workgroup->name))) {
                        if ($this->sameSubject($data, $workgroup)) {
                            $matchedFirestoreGroups[$firestoreGroup['id']] = true;
                            return true;
                        }
                    }

                    if (Str::slug($firestoreGroup['id']) === Str::slug($workgroup->name)) {
                        if ($this->sameSubject($data, $workgroup)) {
                            $matchedFirestoreGroups[$firestoreGroup['id']] = true;
                            return true;
                        }
                    }
                }

                return false;
            })->values();
        } catch (Throwable $exception) {
            Log::warning('Firestore workgroup catalog failed; using SQL workgroups.', [
                'message' => $exception->getMessage(),
            ]);

            return $workgroups->values();
        }
    }

    private function sameSubject(array $firestoreGroup, Workgroup $workgroup): bool
    {
        $storedSubjectId = $firestoreGroup['subject_id'] ?? data_get($firestoreGroup, 'subject.id');
        if ($storedSubjectId === null) {
            return true;
        }

        $subject = $workgroup->subject;
        return (string) $storedSubjectId === (string) $subject?->getKey()
            || (string) $storedSubjectId === (string) $subject?->code
            || (string) data_get($firestoreGroup, 'subject.code') === (string) $subject?->code;
    }
}
