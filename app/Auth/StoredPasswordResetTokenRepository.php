<?php

namespace App\Auth;

use Illuminate\Auth\Passwords\TokenRepositoryInterface;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** Same behaviour as Laravel's DatabaseTokenRepository, but on a ResetTokenStore. */
class StoredPasswordResetTokenRepository implements TokenRepositoryInterface
{
    public function __construct(
        private readonly ResetTokenStore $store,
        private readonly Hasher $hasher,
        #[\SensitiveParameter]
        private readonly string $hashKey,
        private readonly int $expires = 3600,
        private readonly int $throttle = 60,
    ) {}

    public function create(CanResetPassword $user)
    {
        $email = $user->getEmailForPasswordReset();
        $token = $this->createNewToken();

        $this->store->put($email, [
            'email' => $email,
            'token' => $this->hasher->make($token),
            'created_at' => Carbon::now()->utc()->toIso8601String(),
        ]);

        return $token;
    }

    public function exists(CanResetPassword $user, #[\SensitiveParameter] $token)
    {
        $record = $this->store->find($user->getEmailForPasswordReset());

        return $record !== null
            && ! Carbon::parse($record['created_at'])->addSeconds($this->expires)->isPast()
            && $this->hasher->check($token, $record['token']);
    }

    public function recentlyCreatedToken(CanResetPassword $user)
    {
        $record = $this->store->find($user->getEmailForPasswordReset());

        return $record !== null
            && $this->throttle > 0
            && Carbon::parse($record['created_at'])->addSeconds($this->throttle)->isFuture();
    }

    public function delete(CanResetPassword $user)
    {
        $this->store->delete($user->getEmailForPasswordReset());
    }

    public function deleteExpired()
    {
        $this->store->deleteBefore(Carbon::now()->subSeconds($this->expires)->utc()->toIso8601String());
    }

    public function createNewToken()
    {
        return hash_hmac('sha256', Str::random(40), $this->hashKey);
    }
}
