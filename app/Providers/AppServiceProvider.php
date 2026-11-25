<?php

namespace App\Providers;

use App\Listeners\LogAuthenticationEvents;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureTrustedProxies();
        $this->configureAuthorizationGates();
        $this->configureAuthAuditListeners();
    }

    /**
     * Trust reverse proxies when explicitly configured via TRUSTED_PROXIES.
     */
    protected function configureTrustedProxies(): void
    {
        $proxies = config('app.trusted_proxies');
        if (is_string($proxies) && trim($proxies) !== '') {
            TrustProxies::at(trim($proxies));
        }
    }

    /**
     * Record authentication lifecycle events into audit_logs.
     */
    protected function configureAuthAuditListeners(): void
    {
        Event::listen(Login::class, [LogAuthenticationEvents::class, 'handleLogin']);
        Event::listen(Logout::class, [LogAuthenticationEvents::class, 'handleLogout']);
        Event::listen(Failed::class, [LogAuthenticationEvents::class, 'handleFailed']);
        Event::listen(Registered::class, [LogAuthenticationEvents::class, 'handleRegistered']);
    }

    /**
     * Resolve Laravel Gate checks against ThreatRadar's RBAC permissions.
     */
    protected function configureAuthorizationGates(): void
    {
        Gate::after(function ($user, string $ability, ?bool $result): ?bool {
            if ($result !== null) {
                return $result;
            }

            if ($user instanceof User && $user->is_active && $user->hasPermission($ability)) {
                return true;
            }

            return null;
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
