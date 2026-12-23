<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Sale extends Model
{
    protected $fillable = ['customer_id', 'payment_type', 'total', 'cash_received', 'change', 'voided_at'];

    protected function casts(): array
    {
        return [
            'total' => 'decimal:2',
            'cash_received' => 'decimal:2',
            'change' => 'decimal:2',
            'voided_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function void(): void
    {
        DB::transaction(function () {
            if ($this->fresh()->voided_at) {
                return;
            }

            foreach ($this->items as $item) {
                Product::whereKey($item->product_id)
                    ->whereNotNull('stock')
                    ->increment('stock', $item->quantity);
            }

            $this->update(['voided_at' => now()]);
        });
    }
}
