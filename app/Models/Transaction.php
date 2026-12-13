<?php

namespace App\Models;

use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Concerns\HasMoney;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Transaction extends Model
{
    use HasMoney;

    protected $fillable = [
        'listing_id',
        'offer_id',
        'seller_id',
        'buyer_id',
        'type',
        'cash_amount',
        'currency',
        'status',
        'buyer_confirmed_at',
        'completed_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
            'status' => TransactionStatus::class,
            // 'cash_amount' => 'decimal:2',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'buyer_confirmed_at' => 'datetime',
        ];
    }

    protected function cashAmount(): Attribute
    {
        return Attribute::make(
            get: fn($value) => $this->moneyToNaira($value),
            set: fn($value) => $this->moneyToKobo($value)
        );
    }

    public function getCashAmountInKobo(): ?int
    {
        return $this->getRawOriginal('cash_amount');
    }

    // When sending value to paystack, you'll the database value so the getter can't be used. Thus you'll use $transaction->getRawOriginal('cash_amount')

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function dispute(): HasOne
    {
        return $this->hasOne(TransactionDispute::class);
    }
}
