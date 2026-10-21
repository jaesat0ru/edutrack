<?php

namespace App\Support;

use App\Models\CourseClass;
use App\Models\Report;
use App\Models\Subject;
use App\Models\User;
use App\Models\Workgroup;
use Illuminate\Validation\DatabasePresenceVerifier;

/**
 * Lets exists:/unique: rules check the Firestore-backed collections by their old
 * table names. Any name not listed here would fall back to the SQL connection, so
 * every table a validation rule uses must be listed.
 */
class DocumentPresenceVerifier extends DatabasePresenceVerifier
{
    private const MODELS = [
        'users' => User::class,
        'subjects' => Subject::class,
        'workgroups' => Workgroup::class,
        'course_classes' => CourseClass::class,
        'reports' => Report::class,
    ];

    public function getMultiCount($collection, $column, array $values, array $extra = [])
    {
        if (! isset(self::MODELS[$collection])) {
            return parent::getMultiCount($collection, $column, $values, $extra);
        }

        return $this->addConditions($this->table($collection)->whereIn($column, $values), $extra)
            ->get()
            ->pluck($column)
            ->unique()
            ->count();
    }

    protected function table($table)
    {
        $model = self::MODELS[$table] ?? null;

        return $model === null ? parent::table($table) : $model::query();
    }
}
