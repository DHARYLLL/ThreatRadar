<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRoleRequest;
use App\Http\Requests\Admin\UpdateRoleRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class RolesController extends Controller
{
    private const PROTECTED_ADMIN_PERMISSIONS = ['users.manage', 'roles.manage'];

    public function __construct(
        public AuditLogger $auditLogger,
    ) {}

    public function index(): Response
    {
        $roles = Role::query()
            ->withCount(['users', 'permissions'])
            ->with(['permissions:id,name,module'])
            ->orderByDesc('is_system_role')
            ->orderBy('name')
            ->get()
            ->map(fn (Role $role): array => [
                'id' => $role->id,
                'name' => $role->name,
                'description' => $role->description,
                'is_system_role' => $role->is_system_role,
                'users_count' => (int) $role->users_count,
                'permissions_count' => (int) $role->permissions_count,
                'modules' => $role->permissions->pluck('module')->unique()->sort()->values()->all(),
                'created_at' => $role->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        $totalPermissions = Permission::count();

        return Inertia::render('admin/roles/Index', [
            'roles' => $roles,
            'totalPermissions' => $totalPermissions,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/roles/Create', [
            'permissionGroups' => $this->groupedPermissions(),
        ]);
    }

    public function store(StoreRoleRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $actorId = $request->user()->id;

        /** @var list<int> $permissionIds */
        $permissionIds = array_values(array_unique(array_map('intval', $validated['permission_ids'] ?? [])));

        $role = DB::transaction(function () use ($validated, $permissionIds, $actorId, $request): Role {
            $created = Role::create([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'is_system_role' => false,
            ]);

            $created->permissions()->sync($permissionIds);

            $this->auditLogger->record(
                action: 'role.created',
                entityType: 'roles',
                entityId: $created->id,
                oldValues: null,
                newValues: [
                    'name' => $created->name,
                    'description' => $created->description,
                    'permission_ids' => $permissionIds,
                ],
                request: $request,
                userId: $actorId,
            );

            return $created;
        });

        return redirect()
            ->route('admin.roles.show', $role)
            ->with('success', "Custom role '{$role->name}' created.");
    }

    public function show(Role $role): Response
    {
        $role->load([
            'permissions:id,name,module,description',
            'users:id,name,email,is_active',
        ]);

        return Inertia::render('admin/roles/Show', [
            'role' => [
                'id' => $role->id,
                'name' => $role->name,
                'description' => $role->description,
                'is_system_role' => $role->is_system_role,
                'created_at' => $role->created_at?->toIso8601String(),
                'updated_at' => $role->updated_at?->toIso8601String(),
            ],
            'permissions' => $role->permissions
                ->sortBy(['module', 'name'])
                ->values()
                ->map(fn (Permission $p): array => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'module' => $p->module,
                    'description' => $p->description,
                ])
                ->all(),
            'users' => $role->users
                ->sortBy('name')
                ->values()
                ->map(fn (User $u): array => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
                    'is_active' => (bool) $u->is_active,
                    'assigned_at' => $u->pivot?->getAttribute('assigned_at'),
                ])
                ->all(),
        ]);
    }

    public function edit(Role $role): Response
    {
        $role->load('permissions:id');

        return Inertia::render('admin/roles/Edit', [
            'role' => [
                'id' => $role->id,
                'name' => $role->name,
                'description' => $role->description,
                'is_system_role' => $role->is_system_role,
                'permission_ids' => $role->permissions->pluck('id')->values()->all(),
            ],
            'permissionGroups' => $this->groupedPermissions(),
            'lockedPermissionNames' => $role->name === 'administrator' ? self::PROTECTED_ADMIN_PERMISSIONS : [],
        ]);
    }

    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        $validated = $request->validated();

        if ($role->is_system_role && $validated['name'] !== $role->name) {
            return back()->withErrors([
                'name' => 'System role identifiers cannot be renamed.',
            ]);
        }

        /** @var list<int> $permissionIds */
        $permissionIds = array_values(array_unique(array_map('intval', $validated['permission_ids'] ?? [])));

        if ($role->name === 'administrator') {
            $requiredIds = Permission::whereIn('name', self::PROTECTED_ADMIN_PERMISSIONS)->pluck('id')->all();
            foreach ($requiredIds as $requiredId) {
                if (! in_array((int) $requiredId, $permissionIds, true)) {
                    return back()->withErrors([
                        'permission_ids' => 'The administrator role must retain users.manage and roles.manage permissions.',
                    ]);
                }
            }
        }

        $actorId = $request->user()->id;

        DB::transaction(function () use ($role, $validated, $permissionIds, $actorId, $request): void {
            $oldPermissionIds = $role->permissions()->pluck('permissions.id')->all();
            $oldValues = [
                'name' => $role->name,
                'description' => $role->description,
                'permission_ids' => $oldPermissionIds,
            ];

            $role->update([
                'name' => $role->is_system_role ? $role->name : $validated['name'],
                'description' => $validated['description'] ?? null,
            ]);

            $role->permissions()->sync($permissionIds);

            $this->auditLogger->record(
                action: 'role.updated',
                entityType: 'roles',
                entityId: $role->id,
                oldValues: $oldValues,
                newValues: [
                    'name' => $role->name,
                    'description' => $role->description,
                    'permission_ids' => $permissionIds,
                ],
                request: $request,
                userId: $actorId,
            );
        });

        return redirect()
            ->route('admin.roles.show', $role)
            ->with('success', "Role '{$role->name}' updated.");
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        if ($role->is_system_role) {
            return back()->with('error', 'Built-in system roles cannot be deleted.');
        }

        if ($role->users()->exists()) {
            return back()->with('error', 'Cannot delete a role while users are assigned to it. Unassign users first.');
        }

        $actorId = $request->user()->id;
        $roleName = $role->name;

        DB::transaction(function () use ($role, $actorId, $request): void {
            $snapshot = [
                'name' => $role->name,
                'description' => $role->description,
                'permission_ids' => $role->permissions()->pluck('permissions.id')->all(),
            ];

            $role->permissions()->detach();
            $roleId = $role->id;
            $role->delete();

            $this->auditLogger->record(
                action: 'role.deleted',
                entityType: 'roles',
                entityId: $roleId,
                oldValues: $snapshot,
                newValues: null,
                request: $request,
                userId: $actorId,
            );
        });

        return redirect()
            ->route('admin.roles.index')
            ->with('success', "Custom role '{$roleName}' deleted.");
    }

    /**
     * @return list<array{module: string, label: string, permissions: list<array{id: int, name: string, description: string|null}>}>
     */
    private function groupedPermissions(): array
    {
        return array_values(
            Permission::query()
                ->orderBy('module')
                ->orderBy('name')
                ->get(['id', 'name', 'module', 'description'])
                ->groupBy('module')
                ->map(function ($items, string $module): array {
                    return [
                        'module' => $module,
                        'label' => ucwords(str_replace('_', ' ', $module)),
                        'permissions' => array_values(
                            $items->map(fn (Permission $p): array => [
                                'id' => $p->id,
                                'name' => $p->name,
                                'description' => $p->description,
                            ])->all()
                        ),
                    ];
                })
                ->all()
        );
    }
}
