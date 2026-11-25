<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property CarbonImmutable|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property CarbonImmutable|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property bool $is_active
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Pivot|null $pivot
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * Cached role names for the current request lifecycle.
     *
     * @var list<string>|null
     */
    protected ?array $cachedRoleNames = null;

    /**
     * Cached permission names for the current request lifecycle.
     *
     * @var list<string>|null
     */
    protected ?array $cachedPermissionNames = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /**
     * The roles that belong to the user.
     *
     * @return BelongsToMany<Role, $this, Pivot>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles')
            ->withPivot(['assigned_by', 'assigned_at']);
    }

    /**
     * Get the distinct role names assigned to the user.
     *
     * @return list<string>
     */
    public function roleNames(): array
    {
        if ($this->cachedRoleNames === null) {
            $this->cachedRoleNames = array_values(
                $this->roles()
                    ->orderBy('roles.name')
                    ->pluck('roles.name')
                    ->map(static fn (mixed $name): string => (string) $name)
                    ->all()
            );
        }

        return $this->cachedRoleNames;
    }

    /**
     * Get the distinct permission names granted through assigned roles.
     *
     * @return list<string>
     */
    public function permissionNames(): array
    {
        if ($this->cachedPermissionNames === null) {
            $this->cachedPermissionNames = array_values(
                Permission::query()
                    ->whereHas('roles.users', function ($query): void {
                        $query->where('users.id', $this->id);
                    })
                    ->orderBy('name')
                    ->pluck('name')
                    ->map(static fn (mixed $name): string => (string) $name)
                    ->unique()
                    ->all()
            );
        }

        return $this->cachedPermissionNames;
    }

    /**
     * Determine whether the user holds a specific role.
     */
    public function hasRole(string $role): bool
    {
        return in_array($role, $this->roleNames(), true);
    }

    /**
     * Determine whether the user holds a specific permission.
     */
    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->permissionNames(), true);
    }

    /**
     * Determine whether the user holds any of the given permissions.
     *
     * @param  list<string>  $permissions
     */
    public function hasAnyPermission(array $permissions): bool
    {
        return array_intersect($permissions, $this->permissionNames()) !== [];
    }

    /**
     * Clear memoized role and permission caches on the model instance.
     */
    public function flushAuthorizationCache(): void
    {
        $this->cachedRoleNames = null;
        $this->cachedPermissionNames = null;
    }
}
