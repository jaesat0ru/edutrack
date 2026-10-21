<?php

namespace App\Auth;

use Illuminate\Auth\Passwords\PasswordBrokerManager;

/** Adds a 'firestore' token driver to the password broker; every other driver is unchanged. */
class FirestorePasswordBrokerManager extends PasswordBrokerManager
{
    protected function createTokenRepository(array $config)
    {
        if (($config['driver'] ?? null) !== 'firestore') {
            return parent::createTokenRepository($config);
        }

        $key = $this->app['config']['app.key'];
        if (str_starts_with($key, 'base64:')) {
            $key = base64_decode(substr($key, 7));
        }

        return new StoredPasswordResetTokenRepository(
            $this->app->make(ResetTokenStore::class),
            $this->app['hash'],
            $key,
            ($config['expire'] ?? 60) * 60,
            $config['throttle'] ?? 0,
        );
    }
}
