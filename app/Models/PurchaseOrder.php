<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrder extends Model
{
    protected $fillable = [
        'po_no',
        'procurement_request_id',
        'supplier_name',
        'supplier_address',
        'supplier_tin',
        'award_reference_no',
        'award_date',
        'po_date',
        'delivery_terms',
        'estimated_total_amount',
        'total_amount',
        'price_variance',
        'exceeds_estimate_justification',
        'status',
        'created_by_user_id',
        'approved_by_user_id',
        'approved_at',
        'exception_approved_by_user_id',
        'exception_approved_at',
    ];

    protected function casts(): array
    {
        return [
            'award_date' => 'date',
            'po_date' => 'date',
            'approved_at' => 'datetime',
            'exception_approved_at' => 'datetime',
            'estimated_total_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'price_variance' => 'decimal:2',
        ];
    }

    public function procurementRequest(): BelongsTo
    {
        return $this->belongsTo(ProcurementRequest::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_user_id');
    }

    public function exceptionApprovedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'exception_approved_by_user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class);
    }

    /**
     * Positive variance means actual awarded cost is lower than estimated cost (favorable savings).
     */
    public function varianceType(): string
    {
        $variance = (float) $this->price_variance;

        if ($variance > 0.004) {
            return 'favorable';
        }

        if ($variance < -0.004) {
            return 'unfavorable';
        }

        return 'exact';
    }
}
