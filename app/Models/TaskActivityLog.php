<?php

namespace App\Models;

use App\Repositories\TaskChildRepository;

class TaskActivityLog extends TaskChild
{
    protected static function collection(): string
    {
        return TaskChildRepository::ACTIVITY_LOGS;
    }
}
