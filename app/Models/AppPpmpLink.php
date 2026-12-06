<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppPpmpLink extends Model
{
    protected $fillable = [
        'app_id',
        'app_item_id',
        'ppmp_item_id',
        'consolidated_quantity',
    ];

    public function app(): BelongsTo
    {
        return $this->belongsTo(AnnualProcurementPlan::class, 'app_id');
    }

    public function appItem(): BelongsTo
    {
        return $this->belongsTo(AppItem::class);
    }

    public function ppmpItem(): BelongsTo
    {
        return $this->belongsTo(PpmpItem::class);
    }
}
