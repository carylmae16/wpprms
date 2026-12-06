<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AnnualProcurementPlan extends Model
{
    protected $table = 'apps';

    protected $fillable = [
        'app_no',
        'fiscal_year',
        'app_type',
        'status',
        'total_estimated_budget',
        'consolidated_by_user_id',
        'approved_by_user_id',
        'approved_at',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'total_estimated_budget' => 'decimal:2',
        ];
    }

    public function consolidatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'consolidated_by_user_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(AppItem::class, 'app_id');
    }

    public function links(): HasMany
    {
        return $this->hasMany(AppPpmpLink::class, 'app_id');
    }
}
