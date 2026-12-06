<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InspectionAcceptanceReport extends Model
{
    protected $fillable = [
        'iar_no',
        'delivery_id',
        'purchase_order_id',
        'inspection_date',
        'inspected_by_user_id',
        'inspection_result',
        'inspection_remarks',
        'acceptance_date',
        'accepted_by_user_id',
        'reviewed_by_user_id',
        'reviewed_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'inspection_date' => 'date',
            'acceptance_date' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function inspectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspected_by_user_id');
    }

    public function acceptedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'accepted_by_user_id');
    }
}
