<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'employee_id',
        'role_id',
        'name',
        'email',
        'password',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Cached effective permission slugs for the current request lifecycle.
     *
     * @var array<string, bool>|null
     */
    protected ?array $resolvedPermissionMap = null;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function customPermissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'user_permissions')
            ->withPivot(['is_granted', 'granted_by_user_id'])
            ->withTimestamps();
    }

    public function hasRole(string $roleSlug): bool
    {
        return $this->role?->slug === $roleSlug;
    }

    /**
     * Resolve effective permissions from the user's primary role plus any user-specific overrides.
     * Note: System Administrators do NOT automatically receive transaction approval permissions.
     *
     * @return array<string, bool>
     */
    public function getEffectivePermissionMap(): array
    {
        if ($this->resolvedPermissionMap !== null) {
            return $this->resolvedPermissionMap;
        }

        $map = [];

        if ($this->role) {
            $this->role->loadMissing('permissions');
            foreach ($this->role->permissions as $permission) {
                $map[$permission->slug] = true;
            }
        }

        $this->loadMissing('customPermissions');
        foreach ($this->customPermissions as $permission) {
            if ($permission->pivot->is_granted) {
                $map[$permission->slug] = true;
            } else {
                unset($map[$permission->slug]);
            }
        }

        return $this->resolvedPermissionMap = $map;
    }

    public function clearPermissionCache(): void
    {
        $this->resolvedPermissionMap = null;
    }

    public function hasPermission(string $permissionSlug): bool
    {
        if (! $this->is_active) {
            return false;
        }

        return isset($this->getEffectivePermissionMap()[$permissionSlug]);
    }

    /**
     * Check whether the user holds an approval permission AND satisfies maker-checker separation
     * (the creator/preparer of a transaction cannot approve their own transaction).
     */
    public function canApproveRecord(string $permissionSlug, ?int $creatorUserId = null): bool
    {
        if (! $this->hasPermission($permissionSlug)) {
            return false;
        }

        if ($creatorUserId !== null && $creatorUserId === $this->id) {
            return false;
        }

        return true;
    }

    public function organizationalUnit(): ?OrganizationalUnit
    {
        return $this->employee?->organizationalUnit;
    }
}
