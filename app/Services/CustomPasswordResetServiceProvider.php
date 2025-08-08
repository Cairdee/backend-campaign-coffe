<?php

namespace App\Services;

use App\Auth\Passwords\CustomTokenRepository;
use Illuminate\Auth\Passwords\PasswordBrokerManager;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class CustomPasswordResetServiceProvider extends ServiceProvider
{
    public function register()
    {
        // Mendaftarkan PasswordBrokerManager ke auth.password
        $this->app->singleton('auth.password', function ($app) {
            // Buat subclass dari PasswordBrokerManager untuk override metode createTokenRepository
            return new class($app) extends PasswordBrokerManager {
                /**
                 * Create a token repository instance based on the given configuration.
                 *
                 * @param  array  $config
                 * @return \Illuminate\Auth\Passwords\TokenRepositoryInterface
                 */
                protected function createTokenRepository(array $config)
                {
                    $key = $this->app['config']['app.key'];

                    if (Str::startsWith($key, 'base64:')) {
                        $key = base64_decode(substr($key, 7));
                    }

                    $connection = $config['connection'] ?? null;

                    // Gunakan CustomTokenRepository untuk menghasilkan token 6 digit
                    return new CustomTokenRepository(
                        $this->app['db']->connection($connection),
                        $this->app['hash'],
                        $config['table'],
                        $key,
                        $config['expire'],
                        $config['throttle'] ?? 0
                    );
                }
            };
        });
    }
}
