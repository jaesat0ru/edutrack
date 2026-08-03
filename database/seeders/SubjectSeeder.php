<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Subject;

class SubjectSeeder extends Seeder
{
    public function run(): void
    {
        Subject::updateOrCreate(
            ['code' => 'CSC101'],
            ['name' => 'Programming Fundamentals']
        );

        Subject::updateOrCreate(
            ['code' => 'CSC202'],
            ['name' => 'Database Systems']
        );

        Subject::updateOrCreate(
            ['code' => 'CSC305'],
            ['name' => 'Web Development']
        );
    }
}