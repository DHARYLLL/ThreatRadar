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
                'workspace.view',
                'scans.run',
                'findings.manage',
                'incidents.manage',
                'assets.manage',
                'reports.view',
                'reports.export',
                'audit.view',
                'users.manage',
                'roles.manage',
            ],
            'security_analyst' => [
                'workspace.view',
                'scans.run',
                'findings.manage',
                'incidents.manage',
                'assets.manage',
                'reports.view',
                'reports.export',
            ],
            'auditor' => [
                'workspace.view',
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
