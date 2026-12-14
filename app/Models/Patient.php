<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Patient extends Model
{
    protected $fillable = [
        'medical_record_number',
        'name',
        'nik',
        'gender',
        'birth_date',
        'phone',
        'address',
        'allergies',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
        ];
    }

    public function member(): HasOne
    {
        return $this->hasOne(Member::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class)->latest('visited_at');
    }

    public function receivables(): HasMany
    {
        return $this->hasMany(Receivable::class);
    }

    public function isActiveMember(): bool
    {
        return (bool) ($this->member && $this->member->is_active && (! $this->member->expired_at || $this->member->expired_at->isFuture()));
    }
}
