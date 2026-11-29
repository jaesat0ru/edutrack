<?php

namespace App\Models;

use App\Repositories\AcademicRecordRepository;
use App\Repositories\CourseClassRepository;
use App\Repositories\HistoryEventRepository;
use App\Repositories\ReportRepository;
use App\Repositories\SubjectRepository;
use App\Repositories\UserRepository;
use App\Repositories\WorkgroupRepository;
use App\Support\DocumentQuery;
use Database\Factories\UserFactory;
use Illuminate\Auth\Authenticatable;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;
use Illuminate\Foundation\Auth\Access\Authorizable;
use Illuminate\Notifications\RoutesNotifications;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;

class User extends Document implements AuthenticatableContract, AuthorizableContract, CanResetPasswordContract
{
    use Authenticatable, Authorizable, CanResetPassword, RoutesNotifications;

    protected array $casts = [
        'created_at' => 'datetime',
        'email_verified_at' => 'datetime',
        'cgpa_goal' => 'float',
        'is_active' => 'boolean',
        'notify_deadlines' => 'bool',
        'notify_plagiarism' => 'bool',
        'notify_contribution' => 'bool',
        'notify_academic_risk' => 'bool',
        'notify_email' => 'bool',
        'email_alerts' => 'bool',
    ];

    protected array $relationMethods = ['ledWorkgroups', 'lecturedWorkgroups', 'workgroups', 'subjects', 'courseClasses', 'academicRecords', 'generatedReports', 'historyEvents', 'assignedTasks'];

    public static function factory(): UserFactory
    {
        return UserFactory::new();
    }

    /** The values the old SQL columns defaulted to. */
    protected static function defaults(): array
    {
        return [
            'is_active' => true,
            'notify_deadlines' => true,
            'notify_plagiarism' => true,
            'notify_contribution' => true,
            'notify_academic_risk' => true,
            'notify_email' => true,
            // Deadline alerts by email. Off until the user switches it on in Settings.
            // (A new field: the old notify_email was saved as true for everyone and never chosen.)
            'email_alerts' => false,
        ];
    }

    protected static function insertRecord(array $attributes): array
    {
        return app(UserRepository::class)->create(static::hashPassword($attributes));
    }

    protected static function findRecord(string $id): ?array
    {
        return app(UserRepository::class)->find($id);
    }

    protected static function updateRecord(string $id, array $attributes): ?array
    {
        return app(UserRepository::class)->update($id, static::hashPassword($attributes));
    }

    protected static function deleteRecord(string $id): void
    {
        app(UserRepository::class)->delete($id);
    }

    protected static function allRecords(): array
    {
        return app(UserRepository::class)->all();
    }

    public static function all(): Collection
    {
        return static::query()->get();
    }

    public static function findByEmail(string $email): ?static
    {
        $record = app(UserRepository::class)->findByEmail($email);

        return $record === null ? null : static::hydrate($record);
    }

    /** Plain passwords are hashed on the way in; hashes pass through. */
    private static function hashPassword(array $attributes): array
    {
        if (isset($attributes['password']) && ! Hash::isHashed($attributes['password'])) {
            $attributes['password'] = Hash::make($attributes['password']);
        }

        return $attributes;
    }

    public function toArray(): array
    {
        return array_diff_key($this->attributes, array_flip(['password', 'remember_token']));
    }

    public function ledWorkgroups(): DocumentQuery
    {
        return $this->relatedMany(Workgroup::class, fn (): array => app(WorkgroupRepository::class)->forTeamLeader($this->id));
    }

    public function lecturedWorkgroups(): DocumentQuery
    {
        return $this->relatedMany(Workgroup::class, fn (): array => app(WorkgroupRepository::class)->forLecturer($this->id));
    }

    public function workgroups(): DocumentQuery
    {
        return $this->relatedMany(Workgroup::class, fn (): array => app(WorkgroupRepository::class)->forMember($this->id));
    }

    public function subjects(): DocumentQuery
    {
        return $this->relatedMany(Subject::class, fn (): array => app(SubjectRepository::class)->forLecturer($this->id));
    }

    /** Classes this student is on the roster of. */
    public function courseClasses(): DocumentQuery
    {
        return $this->relatedMany(CourseClass::class, fn (): array => app(CourseClassRepository::class)->forStudent($this->id));
    }

    /** Leaves every workgroup the user is a member of. */
    public function leaveAllWorkgroups(): void
    {
        $this->workgroups()->get()->each(fn (Workgroup $group) => $group->members()->detach($this->id));
    }

    /** Tasks live in Firestore, so this is read as a property: $user->assignedTasks. */
    public function assignedTasks(): Collection
    {
        return Task::assignedTo($this->id);
    }

    public function academicRecords(): DocumentQuery
    {
        return $this->relatedMany(AcademicRecord::class, fn (): array => app(AcademicRecordRepository::class)->forUser($this->id), ['user_id' => $this->id]);
    }

    public function generatedReports(): DocumentQuery
    {
        return $this->relatedMany(Report::class, fn (): array => app(ReportRepository::class)->forGenerator($this->id), ['generated_by' => $this->id]);
    }

    public function historyEvents(): DocumentQuery
    {
        return $this->relatedMany(HistoryEvent::class, fn (): array => app(HistoryEventRepository::class)->forUser($this->id), ['user_id' => $this->id]);
    }
}
