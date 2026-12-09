<?php

use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::transaction(function (): void {
            $now = now();

            // 1. Rename built-in 'manager' role to 'auditor' while preserving user_roles
            $managerRole = DB::table('roles')->where('name', 'manager')->first();
            $auditorRole = DB::table('roles')->where('name', 'auditor')->first();

            if ($managerRole && ! $auditorRole) {
                DB::table('roles')
                    ->where('id', $managerRole->id)
                    ->update([
                        'name' => 'auditor',
                        'description' => 'Read-only operational visibility, executive reporting, and compliance audit inspection.',
                        'updated_at' => $now,
                    ]);
            } elseif ($managerRole && $auditorRole) {
                $managerUsers = DB::table('user_roles')->where('role_id', $managerRole->id)->get();
                foreach ($managerUsers as $row) {
                    $exists = DB::table('user_roles')
                        ->where('user_id', $row->user_id)
                        ->where('role_id', $auditorRole->id)
                        ->exists();
                    if (! $exists) {
                        DB::table('user_roles')->insert([
                            'user_id' => $row->user_id,
                            'role_id' => $auditorRole->id,
                            'assigned_by' => $row->assigned_by,
                            'assigned_at' => $row->assigned_at,
                        ]);
                    }
                }
                DB::table('user_roles')->where('role_id', $managerRole->id)->delete();
                DB::table('roles')->where('id', $managerRole->id)->delete();
            }

            // 2. Fold 'incident_responder' users into 'security_analyst' and retire 'incident_responder'
            $responderRole = DB::table('roles')->where('name', 'incident_responder')->first();
            if ($responderRole) {
                $analystId = DB::table('roles')->where('name', 'security_analyst')->value('id');
                if ($analystId) {
                    $responderUsers = DB::table('user_roles')->where('role_id', $responderRole->id)->get();
                    foreach ($responderUsers as $row) {
                        $exists = DB::table('user_roles')
                            ->where('user_id', $row->user_id)
                            ->where('role_id', $analystId)
                            ->exists();
                        if (! $exists) {
                            DB::table('user_roles')->insert([
                                'user_id' => $row->user_id,
                                'role_id' => $analystId,
                                'assigned_by' => $row->assigned_by,
                                'assigned_at' => $row->assigned_at,
                            ]);
                        }
                    }
                }

                DB::table('user_roles')->where('role_id', $responderRole->id)->delete();
                DB::table('roles')->where('id', $responderRole->id)->delete();
            }

            // 3. Seed streamlined roles & 11 permissions
            Artisan::call('db:seed', ['--class' => RoleSeeder::class, '--force' => true]);
            Artisan::call('db:seed', ['--class' => PermissionSeeder::class, '--force' => true]);

            // 4. Preserve custom role grants by mapping retired permissions before removing them
            $legacyMap = [
                'dashboard.view' => ['workspace.view'],
                'threats.view' => ['workspace.view'],
                'correlation.view' => ['workspace.view'],
                'risk.view' => ['workspace.view'],
                'incidents.view' => ['workspace.view'],
                'assets.view' => ['workspace.view'],
                'threats.manage' => ['scans.run', 'findings.manage'],
                'risk.assess' => ['findings.manage'],
                'incidents.respond' => ['incidents.manage'],
                'integrations.view' => ['integrations.manage'],
            ];

            $newPermIds = DB::table('permissions')->pluck('id', 'name');
            $customRoleIds = DB::table('roles')->where('is_system_role', false)->pluck('id');

            foreach ($legacyMap as $oldName => $newNames) {
                $oldPermId = DB::table('permissions')->where('name', $oldName)->value('id');
                if (! $oldPermId) {
                    continue;
                }

                foreach ($customRoleIds as $customRoleId) {
                    $hadOld = DB::table('role_permissions')
                        ->where('role_id', $customRoleId)
                        ->where('permission_id', $oldPermId)
                        ->exists();

                    if ($hadOld) {
                        foreach ($newNames as $newName) {
                            $newId = $newPermIds[$newName] ?? null;
                            if ($newId) {
                                DB::table('role_permissions')->updateOrInsert(
                                    ['role_id' => $customRoleId, 'permission_id' => $newId],
                                    ['created_at' => $now]
                                );
                            }
                        }
                    }
                }
            }

            // 5. Sync system role permissions and drop retired permissions
            Artisan::call('db:seed', ['--class' => RolePermissionSeeder::class, '--force' => true]);

            $retiredPermissions = [
                'dashboard.view',
                'threats.view',
                'threats.manage',
                'correlation.view',
                'correlation.manage',
                'risk.view',
                'risk.assess',
                'incidents.view',
                'incidents.respond',
                'assets.view',
                'integrations.view',
            ];

            DB::table('permissions')->whereIn('name', $retiredPermissions)->delete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::transaction(function (): void {
            $now = now();

            $auditorRole = DB::table('roles')->where('name', 'auditor')->first();
            if ($auditorRole) {
                DB::table('roles')
                    ->where('id', $auditorRole->id)
                    ->update([
                        'name' => 'manager',
                        'description' => 'Read-only operational visibility, dashboard oversight, and reporting.',
                        'updated_at' => $now,
                    ]);
            }

            if (! DB::table('roles')->where('name', 'incident_responder')->exists()) {
                DB::table('roles')->insert([
                    'name' => 'incident_responder',
                    'description' => 'Incident investigation, containment, remediation, and action tracking.',
                    'is_system_role' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        });
    }
};
