<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class SeedFirestore extends Command
{
    protected $signature = 'firestore:seed';

    protected $description = 'Seed the development dataset into Cloud Firestore';

    public function handle(): int
    {
        app(\Database\Seeders\FirestoreSeeder::class)->run();

        $this->info('Firestore development data seeded successfully.');

        return self::SUCCESS;
    }
}
