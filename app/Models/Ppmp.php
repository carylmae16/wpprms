<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ppmp extends Model
{
    protected $fillable = [
        'ppmp_no',
        'fiscal_year',
        'organizational_unit_id',
        'prepared_by_user_id',
        'revision_no',
        'status',
        'total_estimated_budget',
        'submitted_at',
        'approved_by_user_id',
        'approved_at',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'total_estimated_budget' => 'decimal:2',
        ];
    }

    public function organizationalUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class);
    }

    public function preparedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by_user_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PpmpItem::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(PpmpReview::class)->latest('reviewed_at');
    }

    public function recalculateTotal(): void
    {
        $this->update([
            'total_estimated_budget' => $this->items()->sum('estimated_total_cost'),
        ]);
    }

    /**
     * Human-readable Validation Status metadata aligned with the strict PPMP workflow.
     *
     * @return array{label: string, badge: string, step: int}
     */
    public function validationStatusMeta(): array
    {
        return match ($this->status) {
            'draft' => [
                'label' => 'Draft (Not Submitted)',
                'badge' => 'bg-secondary-subtle text-secondary border',
                'step' => 1,
            ],
            'submitted' => [
                'label' => 'Pending Checking & Validation',
                'badge' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
                'step' => 2,
            ],
            'returned' => [
                'label' => 'Returned for Correction',
                'badge' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                'step' => 1,
            ],
            'validated', 'reviewed' => [
                'label' => 'Validated — Ready for Approval',
                'badge' => 'bg-primary-subtle text-primary border border-primary-subtle',
                'step' => 3,
            ],
            'approved' => [
                'label' => 'Approved — Eligible for APP',
                'badge' => 'bg-success-subtle text-success border border-success-subtle',
                'step' => 4,
            ],
            'consolidated' => [
                'label' => 'Consolidated into APP',
                'badge' => 'bg-success text-white',
                'step' => 5,
            ],
            default => [
                'label' => ucfirst((string) $this->status),
                'badge' => 'bg-light text-dark border',
                'step' => 0,
            ],
        };
    }
}
