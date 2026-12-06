<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IssuanceRequestItem extends Model
{
    protected $fillable = [
        'issuance_request_id',
        'catalog_item_id',
        'quantity_requested',
        'quantity_approved',
        'quantity_issued',
        'remarks',
    ];

    public function issuanceRequest(): BelongsTo
    {
        return $this->belongsTo(IssuanceRequest::class);
    }

    public function catalogItem(): BelongsTo
    {
        return $this->belongsTo(CatalogItem::class);
    }
}
