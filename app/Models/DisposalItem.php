<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DisposalItem extends Model
{
    protected $fillable = [
        'disposal_request_id',
        'property_id',
        'catalog_item_id',
        'quantity',
        'acquisition_cost',
        'appraised_value',
        'condition_summary',
        'inspection_notes',
        'item_status',
    ];

    protected function casts(): array
    {
        return [
            'acquisition_cost' => 'decimal:2',
            'appraised_value' => 'decimal:2',
        ];
    }

    public function disposalRequest(): BelongsTo
    {
        return $this->belongsTo(DisposalRequest::class);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function catalogItem(): BelongsTo
    {
        return $this->belongsTo(CatalogItem::class);
    }
}
