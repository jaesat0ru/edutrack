<?php

namespace Tests;

use App\Repositories\AcademicRecordRepository;
use App\Repositories\CourseClassRepository;
use App\Repositories\HistoryEventRepository;
use App\Repositories\PlagiarismCheckRepository;
use App\Repositories\ProgressTrendRepository;
use App\Repositories\ReportRepository;
use App\Repositories\SubjectRepository;
use App\Repositories\TaskChildRepository;
use App\Repositories\TaskRepository;
use App\Repositories\UserRepository;
use App\Repositories\WorkgroupRepository;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use App\Auth\ResetTokenStore;
use App\Session\SessionRepository;
use Tests\Support\InMemoryAcademicRecordRepository;
use Tests\Support\InMemoryResetTokenStore;
use Tests\Support\InMemorySessionRepository;
use Tests\Support\InMemoryCourseClassRepository;
use Tests\Support\InMemoryHistoryEventRepository;
use Tests\Support\InMemoryPlagiarismCheckRepository;
use Tests\Support\InMemoryProgressTrendRepository;
use Tests\Support\InMemoryReportRepository;
use Tests\Support\InMemorySubjectRepository;
use Tests\Support\InMemoryTaskChildRepository;
use Tests\Support\InMemoryTaskRepository;
use Tests\Support\InMemoryUserRepository;
use Tests\Support\InMemoryWorkgroupRepository;
use Tests\Support\MonotonicClock;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        MonotonicClock::reset();

        // Tests log in and out a lot. Keep those fake events out of the real security log.
        config(['logging.channels.security.path' => storage_path('framework/testing/logs/security.log')]);

        // Tasks live in Firestore; tests use in-memory repositories unless they opt in to the emulator.
        $this->app->instance(TaskRepository::class, new InMemoryTaskRepository);
        $this->app->instance(TaskChildRepository::class, new InMemoryTaskChildRepository);

        // Users, subjects, workgroups and classes live in Firestore too.
        $this->app->instance(UserRepository::class, new InMemoryUserRepository);
        $this->app->instance(SubjectRepository::class, new InMemorySubjectRepository);
        $this->app->instance(WorkgroupRepository::class, new InMemoryWorkgroupRepository);
        $this->app->instance(CourseClassRepository::class, new InMemoryCourseClassRepository);

        // Reports, plagiarism checks, trends, history events and academic records too.
        $this->app->instance(ReportRepository::class, new InMemoryReportRepository);
        $this->app->instance(PlagiarismCheckRepository::class, new InMemoryPlagiarismCheckRepository);
        $this->app->instance(ProgressTrendRepository::class, new InMemoryProgressTrendRepository);
        $this->app->instance(HistoryEventRepository::class, new InMemoryHistoryEventRepository);
        $this->app->instance(AcademicRecordRepository::class, new InMemoryAcademicRecordRepository);
        $this->app->instance(SessionRepository::class, new InMemorySessionRepository);
        $this->app->instance(ResetTokenStore::class, new InMemoryResetTokenStore);
    }

    /** @return array<int, array> Stored Firestore-backed records: 'tasks' or a TaskChildRepository collection. */
    protected function firestoreRecords(string $collection): array
    {
        return $collection === 'tasks'
            ? $this->app->make(TaskRepository::class)->records()
            : $this->app->make(TaskChildRepository::class)->records($collection);
    }

    private function firestoreMatches(string $collection, array $attributes): array
    {
        return array_values(array_filter(
            $this->firestoreRecords($collection),
            function (array $record) use ($attributes): bool {
                foreach ($attributes as $key => $value) {
                    if (! array_key_exists($key, $record) || (string) $record[$key] !== (string) $value) {
                        return false;
                    }
                }

                return true;
            },
        ));
    }

    protected function assertFirestoreHas(string $collection, array $attributes): void
    {
        $this->assertNotEmpty($this->firestoreMatches($collection, $attributes), "No [$collection] record matches ".json_encode($attributes));
    }

    protected function assertFirestoreMissing(string $collection, array $attributes): void
    {
        $this->assertEmpty($this->firestoreMatches($collection, $attributes), "A [$collection] record unexpectedly matches ".json_encode($attributes));
    }

    protected function assertFirestoreCount(string $collection, int $count): void
    {
        $this->assertCount($count, $this->firestoreRecords($collection));
    }

    /**
     * Rows of a table whose data now lives in Firestore (users, subjects, workgroups,
     * course_classes) or is derived from it (workgroup_user, course_class_user).
     *
     * @return array<int, array>|null Null for tables that are still SQL.
     */
    private function firestoreTableRows(string $table): ?array
    {
        $records = fn (string $repository): array => $this->app->make($repository)->records();

        return match ($table) {
            'users' => $records(UserRepository::class),
            'subjects' => $records(SubjectRepository::class),
            'workgroups' => $records(WorkgroupRepository::class),
            'course_classes' => $records(CourseClassRepository::class),
            'reports' => $records(ReportRepository::class),
            'plagiarism_checks' => $records(PlagiarismCheckRepository::class),
            'progress_trends' => $records(ProgressTrendRepository::class),
            'history_events' => $records(HistoryEventRepository::class),
            'academic_records' => $records(AcademicRecordRepository::class),
            'workgroup_user' => collect($records(WorkgroupRepository::class))->flatMap(
                fn (array $group): array => array_map(
                    fn ($userId): array => ['workgroup_id' => $group['id'], 'user_id' => $userId],
                    $group['member_ids'] ?? [],
                )
            )->all(),
            'course_class_user' => collect($records(CourseClassRepository::class))->flatMap(
                fn (array $class): array => array_map(
                    fn ($userId): array => ['course_class_id' => $class['id'], 'user_id' => $userId, 'subject_id' => $class['subject_id'] ?? null],
                    $class['student_ids'] ?? [],
                )
            )->all(),
            default => null,
        };
    }

    private function firestoreTableMatches(array $rows, array $data): array
    {
        return array_values(array_filter($rows, function (array $row) use ($data): bool {
            foreach ($data as $key => $value) {
                if (! array_key_exists($key, $row) || (string) $row[$key] !== (string) $value) {
                    return false;
                }
            }

            return true;
        }));
    }

    protected function assertDatabaseHas($table, array $data = [], $connection = null)
    {
        $rows = $this->firestoreTableRows((string) $table);
        if ($rows === null) {
            return parent::assertDatabaseHas($table, $data, $connection);
        }

        $this->assertNotEmpty($this->firestoreTableMatches($rows, $data), "No [$table] record matches ".json_encode($data));

        return $this;
    }

    protected function assertDatabaseMissing($table, array $data = [], $connection = null)
    {
        $rows = $this->firestoreTableRows((string) $table);
        if ($rows === null) {
            return parent::assertDatabaseMissing($table, $data, $connection);
        }

        $this->assertEmpty($this->firestoreTableMatches($rows, $data), "A [$table] record unexpectedly matches ".json_encode($data));

        return $this;
    }

    protected function assertDatabaseCount($table, int $count, $connection = null)
    {
        $rows = $this->firestoreTableRows((string) $table);
        if ($rows === null) {
            return parent::assertDatabaseCount($table, $count, $connection);
        }

        $this->assertCount($count, $rows);

        return $this;
    }}
