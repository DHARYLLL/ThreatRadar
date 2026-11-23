<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;

class AssignUserRoleCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'rbac:assign-role {email : The user email address} {role : The role name to assign}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Assign an RBAC role to an existing user account';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = mb_strtolower((string) $this->argument('email'));
        $roleName = (string) $this->argument('role');

        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
        if (! $user) {
            $this->error("User with email [{$email}] not found.");

            return self::FAILURE;
        }

        $role = Role::where('name', $roleName)->first();
        if (! $role) {
            $this->error("Role [{$roleName}] not found.");

            return self::FAILURE;
        }

        $user->roles()->syncWithoutDetaching([
            $role->id => [
                'assigned_by' => null,
                'assigned_at' => now(),
            ],
        ]);
        $user->flushAuthorizationCache();

        $this->info("Assigned role [{$role->name}] to {$user->name} ({$user->email}).");

        return self::SUCCESS;
    }
}
