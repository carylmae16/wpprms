<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Issuance extends Model
{
    protected $fillable = [
        'issuance_no',
        'issuance_request_id',
        'document_type',
        'organizational_unit_id',
        'accountable_employee_id',
        'issued_by_user_id',
        'approved_by_user_id',
        'issued_at',
        'status',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
        ];
    }

    public function organizationalUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class);
    }

    public function accountableEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'accountable_employee_id');
    }

    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by_user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(IssuanceItem::class);
    }

    public function acknowledgment(): HasOne
    {
        return $this->hasOne(ReceiptAcknowledgment::class);
    }
}
