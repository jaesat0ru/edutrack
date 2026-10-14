<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class FirestoreSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Firestore demo data may only be seeded in the local environment.');
        }

        $password = config('services.firestore.seed_password');

        if (! is_string($password) || strlen($password) < 16) {
            throw new RuntimeException('Set FIRESTORE_SEED_PASSWORD to a local-only password of at least 16 characters.');
        }

        $firestore = app('firebase.firestore')->database();

        $users = [
            'admin' => [
                'name' => 'Admin',
                'email' => 'admin@edutrack.test',
                'role' => 'admin',
            ],
            'lecturer' => [
                'name' => 'Lecturer',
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
                'password' => Hash::make($password),
            ]);
        }

        $firestore->collection('subjects')->document('CS101')->set([
            'code' => 'CS101',
            'name' => 'Computer Science',
            'description' => 'Introduction to computing.',
        ]);

        $firestore->collection('workgroups')->document('team-alpha')->set([
            'subject_id' => 'CS101',
            'name' => 'Workgroup 1',
            'lecturer_id' => 'lecturer',
            'team_leader_id' => 'team_leader',
            'member_ids' => ['team_member'],
        ]);

        $firestore->collection('tasks')->document('design-database')->set([
            'workgroup_id' => 'Workgroup 1',
            'assigned_to' => 'team_member',
            'title' => 'Workgroup task seeder',
            'description' => 'seeder for workgroup task',
            'status' => 'pending',
            'due_date' => now()->addDays(14)->toIso8601String(),
        ]);
    }
}
