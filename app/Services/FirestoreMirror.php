<?php

namespace App\Services;

use App\Models\AcademicRecord;
use App\Models\CourseClass;
use App\Models\HistoryEvent;
use App\Models\PlagiarismCheck;
use App\Models\ProgressTrend;
use App\Models\Report;
use App\Models\Subject;
use App\Models\Task;
use App\Models\TaskActivityLog;
use App\Models\TaskComment;
use App\Models\TaskSubmission;
use App\Models\User;
use App\Models\Workgroup;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Kreait\Firebase\Contract\Firestore;

/**
 * Copies MySQL rows to Firestore as {table}/sql-{id}. MySQL stays the source of truth.
 * Tasks are nested under workgroups/sql-{workgroup_id}/tasks like the existing mirror.
 */
class FirestoreMirror
{
    public const MODELS = [
        User::class, Subject::class, CourseClass::class, Workgroup::class, Task::class,
        Report::class, PlagiarismCheck::class, ProgressTrend::class, HistoryEvent::class,
        TaskActivityLog::class, TaskComment::class, TaskSubmission::class, AcademicRecord::class,
    ];

    private const NEVER_MIRRORED = ['password', 'remember_token'];

    /** @var array<string, array<string, array>> */
    private array $columns = [];

    public function __construct() {}

    public static function enabled(): bool
    {
        return filled(config('firebase.projects.'.config('firebase.default', 'app').'.credentials'));
    }

    public function sync(string $table, int $id, ?int $parentId = null): void
    {
        $row = DB::table($table)->where('id', $id)->first();
        $parentId = $table === 'tasks' ? ($row->workgroup_id ?? $parentId) : null;

        if ($table === 'tasks' && $parentId === null) {
            return;
        }

        $document = $this->document($table, $id, $parentId);

        if ($row === null) {
            $document->delete();

            return;
        }

        $document->set($this->payload($table, $row), ['merge' => true]);
    }

    /**
     * Deletes mirrored (sql-*) documents whose MySQL row no longer exists.
     *
     * @return int number of documents deleted
     */
    public function prune(string $table): int
    {
        $database = app(Firestore::class)->database();
        $deleted = 0;

        if ($table === 'tasks') {
            $taskWorkgroups = DB::table('tasks')->pluck('workgroup_id', 'id');

            foreach ($database->collection('workgroups')->listDocuments() as $workgroup) {
                if (! str_starts_with($workgroup->id(), 'sql-')) {
                    continue;
                }

                $workgroupId = (int) substr($workgroup->id(), 4);

                foreach ($workgroup->collection('tasks')->listDocuments() as $task) {
                    $taskId = (int) substr($task->id(), 4);

                    if (str_starts_with($task->id(), 'sql-') && (int) ($taskWorkgroups[$taskId] ?? 0) !== $workgroupId) {
                        $task->delete();
                        $deleted++;
                    }
                }
            }

            return $deleted;
        }

        $existing = DB::table($table)->pluck('id')->map(fn ($id): string => 'sql-'.$id)->flip();

        foreach ($database->collection($table)->listDocuments() as $document) {
            if (! str_starts_with($document->id(), 'sql-') || isset($existing[$document->id()])) {
                continue;
            }

            // A deleted workgroup must not leave its nested tasks behind.
            if ($table === 'workgroups') {
                foreach ($document->collection('tasks')->listDocuments() as $task) {
                    $task->delete();
                }
            }

            $document->delete();
            $deleted++;
        }

        return $deleted;
    }

    public function payload(string $table, object $row): array
    {
        $data = [];

        foreach ((array) $row as $column => $value) {
            if (! in_array($column, self::NEVER_MIRRORED, true)) {
                $data[$column] = $this->cast($table, $column, $value);
            }
        }

        $data['sql_id'] = (string) $row->id;

        if ($table === 'workgroups') {
            $members = DB::table('workgroup_user')
                ->join('users', 'users.id', '=', 'workgroup_user.user_id')
                ->where('workgroup_user.workgroup_id', $row->id)
                ->orderBy('users.id')
                ->get(['users.id', 'users.name', 'users.email']);

            $data['workgroup_id'] = (string) $row->id;
            $data['student_ids'] = $members->map(fn ($m): string => (string) $m->id)->all();
            $data['students'] = $members->map(fn ($m): array => [
                'student_id' => (string) $m->id, 'name' => $m->name, 'email' => $m->email,
            ])->all();
        }

        if ($table === 'course_classes') {
            $data['student_ids'] = DB::table('course_class_user')->where('course_class_id', $row->id)
                ->orderBy('user_id')->pluck('user_id')->map(fn ($id): string => (string) $id)->all();
        }

        if ($table === 'tasks') {
            $data['task_id'] = (string) $row->id;
            $data['workgroup_document_id'] = 'sql-'.$row->workgroup_id;
        }

        return $data;
    }

    private function document(string $table, int $id, ?int $parentId)
    {
        $database = app(Firestore::class)->database();

        if ($table === 'tasks') {
            return $database->collection('workgroups')->document('sql-'.$parentId)
                ->collection('tasks')->document('sql-'.$id);
        }

        return $database->collection($table)->document('sql-'.$id);
    }

    private function cast(string $table, string $column, mixed $value): mixed
    {
        if ($value === null) {
            return null;
        }

        $meta = $this->columns[$table][$column] ?? null;

        if ($meta === null) {
            $this->columns[$table] = collect(Schema::getColumns($table))->keyBy('name')->all();
            $meta = $this->columns[$table][$column] ?? ['type_name' => '', 'type' => ''];
        }

        $type = strtolower($meta['type_name']);

        return match (true) {
            str_starts_with(strtolower($meta['type']), 'tinyint(1)'), $type === 'boolean' => (bool) $value,
            in_array($type, ['int', 'integer', 'bigint', 'smallint', 'tinyint', 'mediumint'], true) => (int) $value,
            in_array($type, ['decimal', 'float', 'double', 'numeric'], true) => (float) $value,
            $type === 'json' => json_decode((string) $value, true),
            in_array($type, ['timestamp', 'datetime', 'date'], true) => Carbon::parse($value)->toIso8601String(),
            default => $value,
        };
    }
}
