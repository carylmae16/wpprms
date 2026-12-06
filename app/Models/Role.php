<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    public const SYSTEM_ADMIN = 'system_admin';

    public const REQUESTING_OFFICE = 'requesting_office';

    public const PROCUREMENT_BAC = 'procurement_bac';

    public const SUPPLY_CUSTODIAN = 'supply_custodian';

    public const APPROVING_AUTHORITY = 'approving_authority';

    protected $fillable = [
        'slug',
        'name',
        'description',
        'is_system_role',
    ];

    protected function casts(): array
    {
        return [
            'is_system_role' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permissions');
    }
}
