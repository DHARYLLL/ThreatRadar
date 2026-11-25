<?php

namespace App\Listeners;

use App\Services\Audit\AuditLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Schema;

class LogAuthenticationEvents
{
    public function __construct(
        public AuditLogger $auditLogger,
    ) {}

    public function handleLogin(Login $event): void
    {
        if (! $this->auditTableExists()) {
            return;
        }

        $userId = (int) $event->user->getAuthIdentifier();
        $this->auditLogger->record(
            action: 'auth.login',
            entityType: 'users',
            entityId: $userId,
            oldValues: null,
            newValues: ['email' => $event->user->email ?? null],
            request: request(),
            userId: $userId,
        );
    }

    public function handleLogout(Logout $event): void
    {
        if (! $this->auditTableExists()) {
            return;
        }

        $userId = (int) $event->user->getAuthIdentifier();
        $this->auditLogger->record(
            action: 'auth.logout',
            entityType: 'users',
            entityId: $userId,
            oldValues: null,
            newValues: ['email' => $event->user->email ?? null],
            request: request(),
            userId: $userId,
        );
    }

    public function handleFailed(Failed $event): void
    {
        if (! $this->auditTableExists()) {
            return;
        }

        $userId = $event->user ? (int) $event->user->getAuthIdentifier() : null;
        $this->auditLogger->record(
            action: 'auth.login_failed',
            entityType: 'users',
            entityId: $userId,
            oldValues: null,
            newValues: [
                'email' => $event->credentials['email'] ?? null,
            ],
            request: request(),
            userId: $userId,
        );
    }

    public function handleRegistered(Registered $event): void
    {
        if (! $this->auditTableExists()) {
            return;
        }

        $userId = (int) $event->user->getAuthIdentifier();
        $this->auditLogger->record(
            action: 'auth.registered',
            entityType: 'users',
            entityId: $userId,
            oldValues: null,
            newValues: ['email' => $event->user->email ?? null],
            request: request(),
            userId: $userId,
        );
    }

    private function auditTableExists(): bool
    {
        return Schema::hasTable('audit_logs');
    }
}
