<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class UsersController extends Controller
{
    public function __construct(
        public AuditLogger $auditLogger,
    ) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $roleFilter = trim((string) $request->input('role', ''));
        $statusFilter = trim((string) $request->input('status', ''));

        $users = User::query()
            ->with(['roles:id,name,is_system_role'])
            ->when($search !== '', function ($query) use ($search): void {
                $needle = '%'.mb_strtolower($search).'%';
                $query->where(function ($sub) use ($needle): void {
                    $sub->whereRaw('LOWER(name) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(email) LIKE ?', [$needle]);
                });
            })
            ->when($roleFilter !== '', function ($query) use ($roleFilter): void {
                $query->whereHas('roles', fn ($q) => $q->where('roles.id', (int) $roleFilter));
            })
            ->when($statusFilter === 'active', fn ($query) => $query->where('is_active', true))
            ->when($statusFilter === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $users->getCollection()->transform(fn (User $user): array => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'is_active' => $user->is_active,
            'email_verified_at' => $user->email_verified_at?->toIso8601String(),
            'two_factor_enabled' => $user->two_factor_confirmed_at !== null,
            'created_at' => $user->created_at?->toIso8601String(),
            'roles' => $user->roles->map(fn (Role $r): array => [
                'id' => $r->id,
                'name' => $r->name,
                'is_system_role' => $r->is_system_role,
            ])->values()->all(),
        ]);

        $totalUsers = User::count();
        $activeUsers = User::where('is_active', true)->count();
        $inactiveUsers = $totalUsers - $activeUsers;
        $adminCount = User::whereHas('roles', fn ($q) => $q->where('name', 'administrator'))
            ->where('is_active', true)
            ->count();

        $roles = Role::query()
            ->orderByDesc('is_system_role')
            ->orderBy('name')
            ->get(['id', 'name', 'description', 'is_system_role']);

        return Inertia::render('admin/users/Index', [
            'users' => $users,
            'roles' => $roles,
            'summary' => [
                'total' => $totalUsers,
                'active' => $activeUsers,
                'inactive' => $inactiveUsers,
                'administrators' => $adminCount,
            ],
            'filters' => [
                'search' => $search !== '' ? $search : null,
                'role' => $roleFilter !== '' ? $roleFilter : null,
                'status' => $statusFilter !== '' ? $statusFilter : null,
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/users/Create', [
            'roles' => $this->roleOptions(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $actorId = $request->user()->id;

        /** @var list<int> $roleIds */
        $roleIds = array_values(array_unique(array_map('intval', $validated['role_ids'] ?? [])));
        $isActive = (bool) ($validated['is_active'] ?? true);
        $markVerified = (bool) ($validated['mark_verified'] ?? true);

        $user = DB::transaction(function () use ($validated, $roleIds, $isActive, $markVerified, $actorId, $request): User {
            $created = new User([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);
            $created->is_active = $isActive;
            $created->email_verified_at = $markVerified ? now() : null;
            $created->save();

            $this->syncUserRoles($created, $roleIds, $actorId);

            $this->auditLogger->record(
                action: 'user.created',
                entityType: 'users',
                entityId: $created->id,
                oldValues: null,
                newValues: [
                    'name' => $created->name,
                    'email' => $created->email,
                    'is_active' => $created->is_active,
                    'role_ids' => $roleIds,
                ],
                request: $request,
                userId: $actorId,
            );

            return $created;
        });

        return redirect()
            ->route('admin.users.show', $user)
            ->with('success', "User '{$user->name}' provisioned successfully.");
    }

    public function show(User $user): Response
    {
        $user->load(['roles.permissions:id,name,module,description']);

        $effectivePermissions = $user->roles
            ->flatMap(fn (Role $role) => $role->permissions)
            ->unique('id')
            ->sortBy(['module', 'name'])
            ->values()
            ->map(fn (Permission $p): array => [
                'id' => $p->id,
                'name' => $p->name,
                'module' => $p->module,
                'description' => $p->description,
            ])
            ->all();

        return Inertia::render('admin/users/Show', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => $user->is_active,
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                'two_factor_enabled' => $user->two_factor_confirmed_at !== null,
                'created_at' => $user->created_at?->toIso8601String(),
                'updated_at' => $user->updated_at?->toIso8601String(),
                'roles' => $user->roles->map(fn (Role $role): array => [
                    'id' => $role->id,
                    'name' => $role->name,
                    'description' => $role->description,
                    'is_system_role' => $role->is_system_role,
                    'assigned_at' => $role->pivot?->getAttribute('assigned_at'),
                ])->values()->all(),
            ],
            'effectivePermissions' => $effectivePermissions,
        ]);
    }

    public function edit(User $user): Response
    {
        $user->load('roles:id,name');

        return Inertia::render('admin/users/Edit', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => $user->is_active,
                'email_verified' => $user->email_verified_at !== null,
                'role_ids' => $user->roles->pluck('id')->values()->all(),
            ],
            'roles' => $this->roleOptions(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();
        $actor = $request->user();
        $isActive = (bool) $validated['is_active'];

        /** @var list<int> $roleIds */
        $roleIds = array_values(array_unique(array_map('intval', $validated['role_ids'] ?? [])));

        if ($user->id === $actor->id && ! $isActive) {
            return back()->withErrors([
                'is_active' => 'You cannot deactivate your own currently signed-in account.',
            ]);
        }

        if ($this->wouldEliminateLastActiveAdministrator($user, $isActive, $roleIds)) {
            return back()->withErrors([
                'role_ids' => 'ThreatRadar requires at least one active Administrator account.',
            ]);
        }

        DB::transaction(function () use ($user, $validated, $isActive, $roleIds, $actor, $request): void {
            $oldRoleIds = $user->roles()->pluck('roles.id')->all();
            $oldValues = [
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => $user->is_active,
                'role_ids' => $oldRoleIds,
            ];

            $user->name = $validated['name'];
            if ($user->email !== $validated['email']) {
                $user->email = $validated['email'];
            }
            if (! empty($validated['password'])) {
                $user->password = $validated['password'];
            }
            $user->is_active = $isActive;

            if (array_key_exists('mark_verified', $validated)) {
                if ($validated['mark_verified'] && $user->email_verified_at === null) {
                    $user->email_verified_at = now();
                } elseif (! $validated['mark_verified']) {
                    $user->email_verified_at = null;
                }
            }

            $user->save();

            $this->syncUserRoles($user, $roleIds, $actor->id);

            $this->auditLogger->record(
                action: 'user.updated',
                entityType: 'users',
                entityId: $user->id,
                oldValues: $oldValues,
                newValues: [
                    'name' => $user->name,
                    'email' => $user->email,
                    'is_active' => $user->is_active,
                    'role_ids' => $roleIds,
                ],
                request: $request,
                userId: $actor->id,
            );
        });

        return redirect()
            ->route('admin.users.show', $user)
            ->with('success', "User '{$user->name}' updated.");
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        $nextActive = ! $user->is_active;

        if ($user->id === $actor->id && ! $nextActive) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        $currentRoleIds = array_values(
            $user->roles()
                ->pluck('roles.id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all()
        );
        if (! $nextActive && $this->wouldEliminateLastActiveAdministrator($user, false, $currentRoleIds)) {
            return back()->with('error', 'Cannot deactivate the last active Administrator account.');
        }

        DB::transaction(function () use ($user, $nextActive, $actor, $request): void {
            $previous = $user->is_active;
            $user->is_active = $nextActive;
            $user->save();

            $this->auditLogger->record(
                action: $nextActive ? 'user.activated' : 'user.deactivated',
                entityType: 'users',
                entityId: $user->id,
                oldValues: ['is_active' => $previous],
                newValues: ['is_active' => $nextActive],
                request: $request,
                userId: $actor->id,
            );
        });

        $label = $nextActive ? 'activated' : 'deactivated';

        return back()->with('success', "User '{$user->name}' has been {$label}.");
    }

    /**
     * @return list<array{id: int, name: string, description: string|null, is_system_role: bool, permissions_count: int}>
     */
    private function roleOptions(): array
    {
        return array_values(
            Role::query()
                ->withCount('permissions')
                ->orderByDesc('is_system_role')
                ->orderBy('name')
                ->get()
                ->map(fn (Role $r): array => [
                    'id' => $r->id,
                    'name' => $r->name,
                    'description' => $r->description,
                    'is_system_role' => $r->is_system_role,
                    'permissions_count' => (int) $r->permissions_count,
                ])
                ->all()
        );
    }

    /**
     * @param  list<int>  $roleIds
     */
    private function syncUserRoles(User $user, array $roleIds, int $actorId): void
    {
        $now = now();
        $syncPayload = [];
        foreach ($roleIds as $roleId) {
            $syncPayload[$roleId] = [
                'assigned_by' => $actorId,
                'assigned_at' => $now,
            ];
        }

        $user->roles()->sync($syncPayload);
        $user->flushAuthorizationCache();
    }

    /**
     * Prevent removing or deactivating the last active administrator.
     *
     * @param  list<int>  $nextRoleIds
     */
    private function wouldEliminateLastActiveAdministrator(User $target, bool $nextActive, array $nextRoleIds): bool
    {
        $adminRoleId = Role::where('name', 'administrator')->value('id');
        if (! $adminRoleId) {
            return false;
        }

        $wasActiveAdmin = $target->is_active && $target->hasRole('administrator');
        if (! $wasActiveAdmin) {
            return false;
        }

        $staysActiveAdmin = $nextActive && in_array((int) $adminRoleId, $nextRoleIds, true);
        if ($staysActiveAdmin) {
            return false;
        }

        $otherActiveAdminsCount = User::query()
            ->where('id', '!=', $target->id)
            ->where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->where('roles.id', $adminRoleId))
            ->count();

        return $otherActiveAdminsCount === 0;
    }
}
