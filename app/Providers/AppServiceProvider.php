<?php

namespace App\Providers;

use App\Database\Connectors\PostgresConnector;
use Laravel\Passkeys\Passkeys;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton('db.connector.pgsql', fn () => new PostgresConnector);
    }

    public function boot(): void
    {
        // A standalone passkey login would bypass Keycloak's required OTP MFA.
        Passkeys::authorizeLoginUsing(static fn (...$arguments): bool => false);
    }
}
