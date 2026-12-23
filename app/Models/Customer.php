<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = ['name', 'phone', 'notes'];

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(UtangPayment::class);
    }

    public function getBalanceAttribute(): float
    {
        $utang = $this->sales()
            ->where('payment_type', 'utang')
            ->whereNull('voided_at')
            ->sum('total');

        return round($utang - $this->payments()->sum('amount'), 2);
    }
}
