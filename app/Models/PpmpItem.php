<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PpmpItem extends Model
{
    protected $fillable = [
        'ppmp_id',
        'catalog_item_id',
        'item_description',
        'unit_of_measure',
        'quantity',
        'estimated_unit_cost',
        'estimated_total_cost',
        'procurement_mode',
        'q1_qty',
        'q2_qty',
        'q3_qty',
        'q4_qty',
        'is_included_in_app',
    ];

    protected function casts(): array
    {
        return [
            'estimated_unit_cost' => 'decimal:2',
            'estimated_total_cost' => 'decimal:2',
            'is_included_in_app' => 'boolean',
        ];
    }

    public function ppmp(): BelongsTo
    {
        return $this->belongsTo(Ppmp::class);
    }

    public function catalogItem(): BelongsTo
    {
        return $this->belongsTo(CatalogItem::class);
    }

    public function appLinks(): HasMany
    {
        return $this->hasMany(AppPpmpLink::class);
    }
}
