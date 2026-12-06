<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class CatalogItem extends Model
{
    public const TYPE_CONSUMABLE = 'consumable';

    public const TYPE_SEMI_EXPENDABLE = 'semi_expendable';

    public const TYPE_PPE = 'ppe';

    /**
     * Documented basis types for estimated unit costs.
     *
     * @var array<string, string>
     */
    public const REFERENCE_TYPES = [
        'supplier_quotation' => 'Supplier Quotation',
        'market_research' => 'Market Research',
        'historical_procurement' => 'Historical Procurement Price',
        'ps_dbm' => 'PS-DBM Reference Price',
        'other_documented' => 'Other Documented Source',
    ];

    protected $fillable = [
        'category_id',
        'item_code',
        'name',
        'specifications',
        'unit_of_measure',
        'item_type',
        'default_unit_cost',
        'pricing_reference_type',
        'pricing_reference_description',
        'pricing_source_name',
        'price_reference_date',
        'price_reviewed_at',
        'price_updated_by_user_id',
        'reorder_level',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'default_unit_cost' => 'decimal:2',
            'price_reference_date' => 'date',
            'price_reviewed_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ItemCategory::class, 'category_id');
    }

    public function priceUpdatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'price_updated_by_user_id');
    }

    public function priceHistories(): HasMany
    {
        return $this->hasMany(CatalogItemPriceHistory::class)->latest('recorded_at')->latest('id');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable')->latest('id');
    }

    /**
     * Evaluate whether this item has a valid, missing, or outdated pricing reference
     * according to the configurable catalog_price_validity_days setting.
     */
    public function pricingVerificationStatus(): string
    {
        if (! $this->pricing_reference_type || ! $this->price_reference_date) {
            return 'missing_reference';
        }

        $validityDays = max(1, (int) SystemSetting::getValue('catalog_price_validity_days', 180));

        if ($this->price_reference_date->lt(now()->subDays($validityDays)->startOfDay())) {
            return 'outdated';
        }

        return 'verified';
    }

    public function pricingReferenceLabel(): string
    {
        return self::REFERENCE_TYPES[$this->pricing_reference_type] ?? 'Unverified / Missing Reference';
    }

    /**
     * Suggest the applicable Philippine government accountable form based on item type
     * and the configurable COA capitalization threshold (default ₱50,000 per COA Circular 2022-004).
     */
    public function recommendedDocumentType(?float $unitCost = null): string
    {
        if ($this->item_type === self::TYPE_CONSUMABLE) {
            return 'RIS';
        }

        $threshold = (float) SystemSetting::getValue('capitalization_threshold_php', 50000);
        $cost = $unitCost ?? (float) $this->default_unit_cost;

        if ($this->item_type === self::TYPE_PPE || $cost >= $threshold) {
            return 'PAR';
        }

        return 'ICS';
    }
}
