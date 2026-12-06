<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApprovalRule extends Model
{
    protected $fillable = [
        'module_type',
        'step_order',
        'approver_permission',
        'min_amount',
        'max_amount',
        'organizational_unit_scope',
        'is_required',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'min_amount' => 'decimal:2',
            'max_amount' => 'decimal:2',
            'is_required' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
