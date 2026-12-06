<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AppItem extends Model
{
    protected $fillable = [
        'app_id',
        'catalog_item_id',
        'item_description',
        'unit_of_measure',
        'total_quantity',
        'estimated_unit_cost',
        'total_estimated_budget',
        'procurement_mode',
        'schedule_notes',
    ];

    protected function casts(): array
    {
        return [
            'estimated_unit_cost' => 'decimal:2',
            'total_estimated_budget' => 'decimal:2',
        ];
    }

    public function app(): BelongsTo
    {
        return $this->belongsTo(AnnualProcurementPlan::class, 'app_id');
    }

    public function catalogItem(): BelongsTo
    {
        return $this->belongsTo(CatalogItem::class);
    }

    public function ppmpLinks(): HasMany
    {
        return $this->hasMany(AppPpmpLink::class);
    }

    /**
     * Aggregate consolidated quarterly quantities directly from linked PPMP items
     * (guaranteed duplicate-free via unique app_ppmp_links constraint).
     *
     * @return array{q1: int, q2: int, q3: int, q4: int}
     */
    public function quarterlyTotals(): array
    {
        $links = $this->relationLoaded('ppmpLinks')
            ? $this->ppmpLinks
            : $this->ppmpLinks()->with('ppmpItem')->get();

        $q1 = 0;
        $q2 = 0;
        $q3 = 0;
        $q4 = 0;

        foreach ($links as $link) {
            if ($link->ppmpItem) {
                $q1 += (int) $link->ppmpItem->q1_qty;
                $q2 += (int) $link->ppmpItem->q2_qty;
                $q3 += (int) $link->ppmpItem->q3_qty;
                $q4 += (int) $link->ppmpItem->q4_qty;
            }
        }

        return [
            'q1' => $q1,
            'q2' => $q2,
            'q3' => $q3,
            'q4' => $q4,
        ];
    }
}
