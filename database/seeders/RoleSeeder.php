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
                'description' => 'Full system access, user management, and security configuration.',
                'is_system_role' => true,
            ],
            [
                'name' => 'security_analyst',
                'description' => 'Threat finding triage, event correlation, and risk assessment.',
                'is_system_role' => true,
            ],
            [
                'name' => 'incident_responder',
                'description' => 'Incident investigation, containment, remediation, and action tracking.',
                'is_system_role' => true,
            ],
            [
                'name' => 'manager',
                'description' => 'Read-only operational visibility, dashboard oversight, and reporting.',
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
