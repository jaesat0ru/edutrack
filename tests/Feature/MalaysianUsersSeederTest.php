<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\MalaysianUsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class MalaysianUsersSeederTest extends TestCase
{
    use RefreshDatabase;

    private function seedLocally(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        $this->seed(MalaysianUsersSeeder::class);
    }

    public function test_it_adds_five_lecturers_and_forty_students(): void
    {
        $this->seedLocally();

        $this->assertSame(5, User::query()->where('role', 'lecturer')->count());
        $this->assertSame(40, User::query()->where('role', 'team_member')->count());
        $this->assertSame(45, User::count());
    }

    public function test_every_account_has_a_unique_gmail_address_and_the_demo_password(): void
    {
        $this->seedLocally();

        $emails = User::query()->get()->pluck('email');
        $this->assertCount(45, $emails->unique());

        User::all()->each(function (User $user): void {
            $this->assertStringEndsWith('@gmail.com', $user->email);
            $this->assertTrue(Hash::check('password', $user->password), $user->email);
            $this->assertSame('German-Malaysian Institute', $user->institution);
            $this->assertFalse((bool) $user->email_alerts, 'No deadline emails until the user turns them on.');
        });
    }

    public function test_malay_indian_and_iban_names_use_bin_binti_al_ap_and_anak(): void
    {
        $names = collect(MalaysianUsersSeeder::STUDENTS)->pluck(0);

        foreach ([' bin ', ' binti ', ' a/l ', ' a/p ', ' anak '] as $patronymic) {
            $this->assertTrue($names->contains(fn (string $name) => str_contains($name, $patronymic)), $patronymic);
        }
    }

    public function test_a_seeded_student_can_log_in(): void
    {
        $this->seedLocally();
        // Back to the testing environment, where Laravel skips the CSRF check for test requests.
        $this->app->detectEnvironment(fn () => 'testing');

        $this->post('/login', [
            'email' => 'aiman.rosli03@gmail.com',
            'password' => 'password',
            'account_type' => 'student',
        ])->assertRedirect(route('student-dashboard'));

        $this->assertAuthenticated();
        $this->assertSame('Muhammad Aiman bin Rosli', auth()->user()->name);
    }

    public function test_running_it_again_keeps_existing_accounts_unchanged(): void
    {
        $this->seedLocally();

        $student = User::query()->where('email', 'aiman.rosli03@gmail.com')->firstOrFail();
        $student->update(['name' => 'Aiman Rosli', 'password' => 'a-new-password']);

        $this->seed(MalaysianUsersSeeder::class);

        $this->assertSame(45, User::count());
        $student = $student->fresh();
        $this->assertSame('Aiman Rosli', $student->name);
        $this->assertTrue(Hash::check('a-new-password', $student->password));
    }

    public function test_it_refuses_to_run_outside_the_local_environment(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        // Call the seeder directly: `db:seed` in production stops first to ask "Are you sure?".
        $this->expectException(RuntimeException::class);
        $this->app->make(MalaysianUsersSeeder::class)->run();
    }
}
