<?php

namespace App\Auth;

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Contracts\Hashing\Hasher;

/** Logs users in from Firestore while Laravel keeps handling the session. */
class FirestoreUserProvider implements UserProvider
{
    public function __construct(private readonly Hasher $hasher) {}

    public function retrieveById($identifier): ?Authenticatable
    {
        return User::find($identifier);
    }

    public function retrieveByToken($identifier, #[\SensitiveParameter] $token): ?Authenticatable
    {
        $user = User::find($identifier);

        return $user !== null && $user->getRememberToken() !== null && hash_equals($user->getRememberToken(), (string) $token)
            ? $user
            : null;
    }

    public function updateRememberToken(Authenticatable $user, #[\SensitiveParameter] $token): void
    {
        $user->setRememberToken($token);
        $user->save();
    }

    public function retrieveByCredentials(#[\SensitiveParameter] array $credentials): ?Authenticatable
    {
        $email = $credentials['email'] ?? null;

        return is_string($email) && $email !== '' ? User::findByEmail($email) : null;
    }

    public function validateCredentials(Authenticatable $user, #[\SensitiveParameter] array $credentials): bool
    {
        $password = $credentials['password'] ?? null;

        return is_string($password) && $password !== '' && $this->hasher->check($password, $user->getAuthPassword());
    }

    public function rehashPasswordIfRequired(Authenticatable $user, #[\SensitiveParameter] array $credentials, bool $force = false): void
    {
        if (! $force && ! $this->hasher->needsRehash($user->getAuthPassword())) {
            return;
        }

        $user->update(['password' => $this->hasher->make($credentials['password'])]);
    }
}
