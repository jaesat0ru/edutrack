<?php

namespace Tests\Feature;

use App\Models\CourseClass;
use App\Models\User;
use App\Models\Workgroup;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_follows_the_class_and_roster_rules(): void
    {
        Storage::fake('local');
        $this->app->detectEnvironment(fn () => 'local');

        $this->seed(DemoSeeder::class);

        $class = CourseClass::with('subject')->where('name', 'DSWE 5')->firstOrFail();
        $this->assertSame('FYP02', $class->subject->code);
        $this->assertCount(12, $class->rosterIds());
        $this->assertSame(3, Workgroup::count());

        foreach (Workgroup::with('members')->get() as $workgroup) {
            $this->assertSame($class->id, $workgroup->course_class_id);
            $this->assertEmpty(array_diff($workgroup->members->pluck('id')->all(), $class->rosterIds()));
        }

        $this->assertSame(14, User::count());
        User::all()->each(fn (User $user) => $this->assertTrue(Hash::check('password', $user->password)));
    }
}
