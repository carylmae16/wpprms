<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IssuanceRequest extends Model
{
    protected $fillable = [
        'request_no',
        'organizational_unit_id',
        'requested_by_user_id',
        'target_employee_id',
        'purpose',
        'status',
        'checked_by_user_id',
        'checked_at',
        'approved_by_user_id',
        'approved_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'checked_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function organizationalUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }

    public function targetEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'target_employee_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(IssuanceRequestItem::class);
    }
}
