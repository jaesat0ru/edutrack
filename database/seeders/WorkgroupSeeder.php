<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Workgroup;

class WorkgroupSeeder extends Seeder
{
    public function run(): void
    {
        Workgroup::updateOrCreate(
            ['name' => 'Alpha Team']
        );

        Workgroup::updateOrCreate(
            ['name' => 'Beta Team']
        );

        Workgroup::updateOrCreate(
            ['name' => 'Gamma Team']
        );
    }
}