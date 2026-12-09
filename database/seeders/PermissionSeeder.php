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
            // Workspace Visibility
            [
                'name' => 'workspace.view',
                'module' => 'workspace',
                'description' => 'View Dashboard, Link Scanner, Threat Findings, Incidents, and Monitored Websites.',
            ],

            // Link Scanner
            [
                'name' => 'scans.run',
                'module' => 'scans',
                'description' => 'Submit authenticated website URL scans.',
            ],

            // Threat Findings & Risk Reassessment
            [
                'name' => 'findings.manage',
                'module' => 'findings',
                'description' => 'Triage or delete threat findings and submit historical risk reassessments.',
            ],

            // Incidents
            [
                'name' => 'incidents.manage',
                'module' => 'incidents',
                'description' => 'Escalate scans, declare/update incidents, assign responders, log actions, and close incidents.',
            ],

            // Monitored Websites
            [
                'name' => 'assets.manage',
                'module' => 'websites',
                'description' => 'Register and edit monitored websites, business criticality, ownership, and status.',
            ],

            // Reports & Analytics
            [
                'name' => 'reports.view',
                'module' => 'reports',
                'description' => 'View live filtered security analytics and operational report datasets.',
            ],
            [
                'name' => 'reports.export',
                'module' => 'reports',
                'description' => 'Export sanitized CSV and landscape PDF security reports.',
            ],

            // Governance & Audit
            [
                'name' => 'audit.view',
                'module' => 'audit',
                'description' => 'View append-only system and user activity audit logs.',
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
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(
                ['name' => $permission['name']],
                $permission
            );
        }
    }
}
