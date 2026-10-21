<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_home_address_opens_the_login_page_for_visitors(): void
    {
        // Not Laravel's welcome page any more: visitors land on EduTrack's login.
        $this->get('/')->assertRedirect(route('login'));
        $this->followingRedirects()->get('/')->assertOk()->assertSee('Welcome to EduTrack!');
    }

    public function test_the_home_address_opens_each_users_own_dashboard(): void
    {
        foreach ([
            'admin' => 'admin.dashboard',
            'lecturer' => 'lecturer.dashboard',
            'team_member' => 'student-dashboard',
            'team_leader' => 'student-dashboard',
        ] as $role => $dashboard) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->get('/')
                ->assertRedirect(route($dashboard));
        }
    }
}
