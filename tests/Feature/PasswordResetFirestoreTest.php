<?php

namespace Tests\Feature;

use App\Auth\ResetTokenStore;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetFirestoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_link_is_sent_and_token_is_stored_hashed(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHasNoErrors();

        $record = $this->app->make(ResetTokenStore::class)->find($user->email);
        $this->assertNotNull($record);
        Notification::assertSentTo($user, ResetPassword::class, function ($n) use ($record) {
            return Hash::check($n->token, $record['token']);
        });
    }

    public function test_password_can_be_reset_once_with_a_valid_token(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertSessionHasNoErrors()->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('new-password-123', User::find($user->id)->password));
        $this->assertNull($this->app->make(ResetTokenStore::class)->find($user->email));
        $this->assertFalse(Password::tokenExists($user, $token));
    }

    public function test_expired_token_is_rejected(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);
        $store = $this->app->make(ResetTokenStore::class);
        $record = $store->find($user->email);
        $record['created_at'] = now()->subHours(2)->utc()->toIso8601String();
        $store->put($user->email, $record);

        $this->assertFalse(Password::tokenExists($user, $token));
    }

    public function test_wrong_token_is_rejected(): void
    {
        $user = User::factory()->create();
        Password::createToken($user);

        $this->assertFalse(Password::tokenExists($user, 'not-the-token'));
    }

    public function test_second_request_inside_the_throttle_window_is_refused(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email]);
        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHasErrors('email');
    }
}
