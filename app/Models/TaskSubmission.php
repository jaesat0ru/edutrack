<?php

namespace App\Models;

use App\Repositories\TaskChildRepository;

class TaskSubmission extends TaskChild
{
    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected array $casts = [
        'created_at' => 'datetime',
        'user_id' => 'int',
        'reviewed_by' => 'int',
        'reviewed_at' => 'datetime',
    ];

    protected array $relationMethods = ['task', 'user', 'reviewer'];

    protected static function collection(): string
    {
        return TaskChildRepository::SUBMISSIONS;
    }

    public function reviewer(): ?User
    {
        return $this->reviewed_by === null ? null : User::find($this->reviewed_by);
    }
}
