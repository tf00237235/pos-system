<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class PurchaseOrder extends Model
{
    protected $fillable = [
        'reference_no', 'supplier_id', 'user_id', 'status', 'order_date',
        'received_at', 'total', 'notes',
    ];

    protected $casts = [
        'order_date' => 'date',
        'received_at' => 'datetime',
        'total' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (PurchaseOrder $order) {
            if (empty($order->reference_no)) {
                $order->reference_no = 'PO-'.now()->format('Ymd').'-'.Str::upper(Str::random(5));
            }
        });
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function receive(): void
    {
        if ($this->status === 'received') {
            return;
        }

        foreach ($this->items as $item) {
            $item->product->adjustStock(
                $item->quantity,
                'purchase',
                "Received PO {$this->reference_no}",
                $this,
                $this->user_id
            );
        }

        $this->update(['status' => 'received', 'received_at' => now()]);
    }
}
