<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = ['name', 'phone', 'notes', 'credit_limit'];

    protected function casts(): array
    {
        return ['credit_limit' => 'decimal:2'];
    }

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

    // Days since the oldest utang that is not yet fully paid
    public function getUtangDaysAttribute(): ?int
    {
        $paid = (float) $this->payments()->sum('amount');

        $sales = $this->sales()
            ->where('payment_type', 'utang')
            ->whereNull('voided_at')
            ->oldest()
            ->get();

        foreach ($sales as $sale) {
            $paid = round($paid - $sale->total, 2);

            if ($paid < 0) {
                return (int) $sale->created_at->copy()->startOfDay()->diffInDays(today());
            }
        }

        return null;
    }
}
