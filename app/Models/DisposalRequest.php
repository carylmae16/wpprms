<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DisposalRequest extends Model
{
    protected $fillable = [
        'disposal_no',
        'form_type',
        'organizational_unit_id',
        'reported_by_user_id',
        'status',
        'inspected_by_user_id',
        'inspected_at',
        'inspection_findings',
        'recommended_method',
        'authorized_by_user_id',
        'authorized_at',
        'authorization_remarks',
        'disposal_method',
        'disposal_date',
        'disposal_details',
        'proceeds_amount',
        'executed_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'inspected_at' => 'datetime',
            'authorized_at' => 'datetime',
            'disposal_date' => 'date',
            'proceeds_amount' => 'decimal:2',
        ];
    }

    public function organizationalUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class);
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by_user_id');
    }

    public function inspectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspected_by_user_id');
    }

    public function authorizedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'authorized_by_user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(DisposalItem::class);
    }
}
