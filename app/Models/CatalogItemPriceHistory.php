<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CatalogItemPriceHistory extends Model
{
    protected $fillable = [
        'catalog_item_id',
        'previous_unit_cost',
        'new_unit_cost',
        'pricing_reference_type',
        'pricing_reference_description',
        'pricing_source_name',
        'price_reference_date',
        'updated_by_user_id',
        'document_id',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'previous_unit_cost' => 'decimal:2',
            'new_unit_cost' => 'decimal:2',
            'price_reference_date' => 'date',
            'recorded_at' => 'datetime',
        ];
    }

    public function catalogItem(): BelongsTo
    {
        return $this->belongsTo(CatalogItem::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
