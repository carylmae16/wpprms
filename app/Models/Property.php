<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Property extends Model
{
    protected $fillable = [
        'property_no',
        'serial_no',
        'catalog_item_id',
        'delivery_item_id',
        'iar_id',
        'purchase_order_item_id',
        'item_classification',
        'description',
        'brand_model',
        'acquisition_cost',
        'acquisition_date',
        'estimated_useful_life_months',
        'condition',
        'status',
        'current_unit_id',
        'current_employee_id',
    ];

    protected function casts(): array
    {
        return [
            'acquisition_cost' => 'decimal:2',
            'acquisition_date' => 'date',
        ];
    }

    public function catalogItem(): BelongsTo
    {
        return $this->belongsTo(CatalogItem::class);
    }

    public function iar(): BelongsTo
    {
        return $this->belongsTo(InspectionAcceptanceReport::class, 'iar_id');
    }

    public function currentUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class, 'current_unit_id');
    }

    public function currentEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'current_employee_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(PropertyAssignment::class)->latest('assigned_at');
    }
}
