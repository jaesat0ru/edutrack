<?php

namespace Database\Seeders;

use App\Models\Subject;
use App\Models\Task;
use App\Models\User;
use App\Models\Workgroup;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $users = collect([
            ['name' => 'EduTrack Admin', 'email' => 'admin@edutrack.test', 'role' => 'admin'],
            ['name' => 'Dr. Lecturer', 'email' => 'lecturer@edutrack.test', 'role' => 'lecturer'],
            ['name' => 'Team Leader', 'email' => 'leader@edutrack.test', 'role' => 'team_leader'],
            ['name' => 'Team Member', 'email' => 'member@edutrack.test', 'role' => 'team_member'],
        ])->mapWithKeys(function (array $attributes): array {
            return [
                $attributes['role'] => User::updateOrCreate(
                    ['email' => $attributes['email']],
                    $attributes + [
                        'institution' => 'EduTrack University',
                        'course' => 'Computer Science',
                        'password' => Hash::make('password'),
                    ]
                ),
            ];
        });

        $subject = Subject::updateOrCreate(
            ['code' => 'CS101'],
            ['name' => 'Computer Science', 'description' => 'Introduction to computing.']
        );

        $workgroup = Workgroup::updateOrCreate(
            ['subject_id' => $subject->id, 'name' => 'Team Alpha'],
            [
                'lecturer_id' => $users['lecturer']->id,
                'team_leader_id' => $users['team_leader']->id,
            ]
        );

        $workgroup->members()->syncWithoutDetaching([$users['team_member']->id]);

        Task::updateOrCreate(
            ['workgroup_id' => $workgroup->id, 'title' => 'Design database'],
            [
                'assigned_to' => $users['team_member']->id,
                'description' => 'Create the initial schema.',
                'status' => 'pending',
                'due_date' => now()->addDays(14),
            ]
        );
    }
}
