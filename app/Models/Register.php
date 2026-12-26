<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Register extends Model
{
    protected $fillable = [
        'user_id', 'opening_balance', 'closing_balance', 'expected_balance', 'variance',
        'status', 'opened_at', 'closed_at', 'notes',
    ];

    protected $casts = [
        'opening_balance' => 'decimal:2',
        'closing_balance' => 'decimal:2',
        'expected_balance' => 'decimal:2',
        'variance' => 'decimal:2',
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function cashSalesTotal(): float
    {
        return (float) $this->sales()
            ->where('status', 'completed')
            ->whereHas('payments', fn ($q) => $q->where('method', 'cash'))
            ->with('payments')
            ->get()
            ->flatMap->payments
            ->where('method', 'cash')
            ->sum('amount');
    }

    public function close(float $countedCash, ?string $notes = null): void
    {
        $expected = $this->opening_balance + $this->cashSalesTotal();

        $this->update([
            'status' => 'closed',
            'closing_balance' => $countedCash,
            'expected_balance' => $expected,
            'variance' => $countedCash - $expected,
            'closed_at' => now(),
            'notes' => $notes,
        ]);
    }
}
