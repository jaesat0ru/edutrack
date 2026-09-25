<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class SeedFirestore extends Command
{
    protected $signature = 'firestore:seed';

    protected $description = 'Seed the development dataset into Cloud Firestore';

    public function handle(): int
    {
        $firestore = app('firebase.firestore')->database();

        $users = [
            'admin' => [
                'name' => 'EduTrack Admin',
                'email' => 'admin@edutrack.test',
                'role' => 'admin',
            ],
            'lecturer' => [
                'name' => 'Dr. Lecturer',
                'email' => 'lecturer@edutrack.test',
                'role' => 'lecturer',
            ],
            'team_leader' => [
                'name' => 'Team Leader',
                'email' => 'leader@edutrack.test',
                'role' => 'team_leader',
            ],
            'team_member' => [
                'name' => 'Team Member',
                'email' => 'member@edutrack.test',
                'role' => 'team_member',
            ],
        ];

        foreach ($users as $userId => $user) {
            $firestore->collection('users')->document($userId)->set($user + [
                'institution' => 'EduTrack University',
                'course' => 'Computer Science',
                'password' => Hash::make('password'),
            ]);
        }

        $firestore->collection('subjects')->document('CS101')->set([
            'code' => 'CS101',
            'name' => 'Computer Science',
            'description' => 'Introduction to computing.',
        ]);

        $firestore->collection('workgroups')->document('team-alpha')->set([
            'subject_id' => 'CS101',
            'name' => 'Team Alpha',
            'lecturer_id' => 'lecturer',
            'team_leader_id' => 'team_leader',
            'member_ids' => ['team_member'],
        ]);

        $firestore->collection('tasks')->document('design-database')->set([
            'workgroup_id' => 'team-alpha',
            'assigned_to' => 'team_member',
            'title' => 'Design database',
            'description' => 'Create the initial schema.',
            'status' => 'pending',
            'due_date' => now()->addDays(14)->toIso8601String(),
        ]);

        $this->info('Firestore development data seeded successfully.');

        return self::SUCCESS;
    }
}
