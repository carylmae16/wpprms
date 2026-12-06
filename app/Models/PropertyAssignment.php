<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyAssignment extends Model
{
    protected $fillable = [
        'property_id',
        'organizational_unit_id',
        'accountable_employee_id',
        'issuance_item_id',
        'document_type',
        'document_no',
        'assigned_at',
        'acknowledged_at',
        'acknowledged_by_user_id',
        'ended_at',
        'end_reason',
        'assigned_by_user_id',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'acknowledged_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function organizationalUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class);
    }

    public function accountableEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'accountable_employee_id');
    }
}
