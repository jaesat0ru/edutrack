<?php

namespace Tests\Feature;

use Database\Seeders\FirestoreSeeder;
use RuntimeException;
use Tests\TestCase;

class FirestoreSeederTest extends TestCase
{
    public function test_firestore_demo_seeder_refuses_non_local_environments(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Firestore demo data may only be seeded in the local environment.');

        app(FirestoreSeeder::class)->run();
    }

    public function test_firestore_demo_seeder_requires_a_local_seed_password(): void
    {
        $this->app->detectEnvironment(fn (): string => 'local');
        config(['services.firestore.seed_password' => null]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Set FIRESTORE_SEED_PASSWORD to a local-only password of at least 16 characters.');

        app(FirestoreSeeder::class)->run();
    }
}
