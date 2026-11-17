<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $rolePermissions = [
            'administrator' => [
                'dashboard.view',
                'threats.view',
                'threats.manage',
                'correlation.view',
                'correlation.manage',
                'risk.view',
                'risk.assess',
                'incidents.view',
                'incidents.manage',
                'incidents.respond',
                'assets.view',
                'assets.manage',
                'integrations.view',
                'integrations.manage',
                'users.manage',
                'roles.manage',
                'reports.view',
                'reports.export',
                'audit.view',
            ],
            'security_analyst' => [
                'dashboard.view',
                'threats.view',
                'threats.manage',
                'correlation.view',
                'correlation.manage',
                'risk.view',
                'risk.assess',
                'incidents.view',
                'assets.view',
                'assets.manage',
                'integrations.view',
                'reports.view',
                'reports.export',
                'audit.view',
            ],
            'incident_responder' => [
                'dashboard.view',
                'threats.view',
                'correlation.view',
                'risk.view',
                'incidents.view',
                'incidents.manage',
                'incidents.respond',
                'assets.view',
                'reports.view',
                'reports.export',
            ],
            'manager' => [
                'dashboard.view',
                'threats.view',
                'correlation.view',
                'risk.view',
                'incidents.view',
                'assets.view',
                'reports.view',
                'reports.export',
                'audit.view',
            ],
        ];

        foreach ($rolePermissions as $roleName => $permissionNames) {
            $role = Role::where('name', $roleName)->first();

            if ($role) {
                $permissionIds = Permission::whereIn('name', $permissionNames)->pluck('id');
                $role->permissions()->sync($permissionIds);
            }
        }
    }
}
