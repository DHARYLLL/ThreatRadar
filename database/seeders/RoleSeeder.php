<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            [
                'name' => 'administrator',
                'description' => 'Full system governance, user/role administration, integration setup, and audit oversight.',
                'is_system_role' => true,
            ],
            [
                'name' => 'security_analyst',
                'description' => 'Website scanning, threat finding triage, risk reassessment, website monitoring, and incident response.',
                'is_system_role' => true,
            ],
            [
                'name' => 'auditor',
                'description' => 'Read-only operational visibility, executive reporting, and compliance audit inspection.',
                'is_system_role' => true,
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                ['name' => $role['name']],
                $role
            );
        }
    }
}
