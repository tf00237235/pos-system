<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Sale extends Model
{
    protected $fillable = [
        'invoice_number', 'register_id', 'customer_id', 'user_id', 'subtotal',
        'discount_type', 'discount_value', 'discount_amount', 'tax_amount', 'total',
        'paid_amount', 'change_amount', 'status', 'notes',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'discount_value' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'change_amount' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (Sale $sale) {
            if (empty($sale->invoice_number)) {
                $sale->invoice_number = 'INV-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
            }
        });
    }

    public function register(): BelongsTo
    {
        return $this->belongsTo(Register::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function profit(): float
    {
        return (float) $this->items->sum(fn (SaleItem $item) => ($item->unit_price - $item->unit_cost) * $item->quantity);
    }
}
