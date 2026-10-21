<?php

namespace App\Models;

use App\Repositories\TaskChildRepository;

class TaskComment extends TaskChild
{
    protected static function collection(): string
    {
        return TaskChildRepository::COMMENTS;
    }
}
