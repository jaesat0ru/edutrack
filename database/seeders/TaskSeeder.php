<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Task;

class TaskSeeder extends Seeder
{
    public function run(): void
    {
        Task::updateOrCreate(
            ['title' => 'Create Login Page'],
            ['status' => 'Pending']
        );

        Task::updateOrCreate(
            ['title' => 'Design Database'],
            ['status' => 'In Progress']
        );

        Task::updateOrCreate(
            ['title' => 'Prepare Presentation'],
            ['status' => 'Completed']
        );
    }
}