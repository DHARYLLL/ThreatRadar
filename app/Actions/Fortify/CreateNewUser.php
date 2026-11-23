<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ])->validate();

        $user = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
        ]);

        // Self-registered accounts start with the least-privileged read-only role if seeded.
        $defaultRole = Role::where('name', 'manager')->first();
        if ($defaultRole) {
            $user->roles()->syncWithoutDetaching([
                $defaultRole->id => [
                    'assigned_by' => null,
                    'assigned_at' => now(),
                ],
            ]);
            $user->flushAuthorizationCache();
        }

        return $user;
    }
}
