<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Receivable extends Model
{
    protected $fillable = [
        'payment_id',
        'patient_id',
        'total_debt',
        'remaining_debt',
        'due_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'total_debt' => 'decimal:2',
            'remaining_debt' => 'decimal:2',
            'due_date' => 'date',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class)->latest('paid_at');
    }
}
