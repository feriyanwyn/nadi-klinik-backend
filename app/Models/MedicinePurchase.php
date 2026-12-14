<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MedicinePurchase extends Model
{
    protected $fillable = [
        'purchase_code',
        'buyer_name',
        'buyer_phone',
        'buyer_address',
        'buyer_id_number',
        'served_by',
        'total_amount',
        'purchased_at',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'purchased_at' => 'datetime',
        ];
    }

    public function servedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'served_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(MedicinePurchaseItem::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }
}
