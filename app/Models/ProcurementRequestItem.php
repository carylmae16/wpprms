<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProcurementRequestItem extends Model
{
    protected $fillable = [
        'procurement_request_id',
        'ppmp_item_id',
        'app_item_id',
        'catalog_item_id',
        'item_description',
        'unit_of_measure',
        'quantity_requested',
        'estimated_unit_cost',
        'estimated_total_cost',
    ];

    protected function casts(): array
    {
        return [
            'estimated_unit_cost' => 'decimal:2',
            'estimated_total_cost' => 'decimal:2',
        ];
    }

    public function procurementRequest(): BelongsTo
    {
        return $this->belongsTo(ProcurementRequest::class);
    }

    public function ppmpItem(): BelongsTo
    {
        return $this->belongsTo(PpmpItem::class);
    }

    public function appItem(): BelongsTo
    {
        return $this->belongsTo(AppItem::class);
    }

    public function catalogItem(): BelongsTo
    {
        return $this->belongsTo(CatalogItem::class);
    }
}
