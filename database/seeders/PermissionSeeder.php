<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissions = [
            // Dashboard
            [
                'name' => 'dashboard.view',
                'module' => 'dashboard',
                'description' => 'View the ThreatRadar operational dashboard.',
            ],

            // Threats & Events
            [
                'name' => 'threats.view',
                'module' => 'threats',
                'description' => 'View security events and threat findings.',
            ],
            [
                'name' => 'threats.manage',
                'module' => 'threats',
                'description' => 'Create, edit, and classify threat findings.',
            ],

            // Correlation
            [
                'name' => 'correlation.view',
                'module' => 'correlation',
                'description' => 'View event correlation groups and leads.',
            ],
            [
                'name' => 'correlation.manage',
                'module' => 'correlation',
                'description' => 'Create, edit, and review correlation groups.',
            ],

            // Risk Assessment
            [
                'name' => 'risk.view',
                'module' => 'risk',
                'description' => 'View risk scores, levels, and assessment history.',
            ],
            [
                'name' => 'risk.assess',
                'module' => 'risk',
                'description' => 'Perform and submit risk assessments for findings.',
            ],

            // Incident Management
            [
                'name' => 'incidents.view',
                'module' => 'incidents',
                'description' => 'View security incidents, timelines, and responder assignments.',
            ],
            [
                'name' => 'incidents.manage',
                'module' => 'incidents',
                'description' => 'Create and update incidents, manage lifecycle and assignments.',
            ],
            [
                'name' => 'incidents.respond',
                'module' => 'incidents',
                'description' => 'Log incident response actions and investigation notes.',
            ],

            // Asset Management
            [
                'name' => 'assets.view',
                'module' => 'assets',
                'description' => 'View organizational assets and asset types.',
            ],
            [
                'name' => 'assets.manage',
                'module' => 'assets',
                'description' => 'Register, edit, and categorize organizational assets.',
            ],

            // Integrations & Event Sources
            [
                'name' => 'integrations.view',
                'module' => 'integrations',
                'description' => 'View configured threat intelligence integrations and event sources.',
            ],
            [
                'name' => 'integrations.manage',
                'module' => 'integrations',
                'description' => 'Configure integrations, credentials, and event sources.',
            ],

            // Administration
            [
                'name' => 'users.manage',
                'module' => 'administration',
                'description' => 'Manage user accounts, activation status, and role assignments.',
            ],
            [
                'name' => 'roles.manage',
                'module' => 'administration',
                'description' => 'Manage roles and configure module permission assignments.',
            ],

            // Reports & Analytics
            [
                'name' => 'reports.view',
                'module' => 'reports',
                'description' => 'View aggregated reports for threats, incidents, and assets.',
            ],
            [
                'name' => 'reports.export',
                'module' => 'reports',
                'description' => 'Export system reports and analytics data.',
            ],

            // Audit Logs
            [
                'name' => 'audit.view',
                'module' => 'audit',
                'description' => 'View append-only system and user activity audit logs.',
            ],
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(
                ['name' => $permission['name']],
                $permission
            );
        }
    }
}
