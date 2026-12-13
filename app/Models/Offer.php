<?php

namespace App\Models;

use App\Enums\OfferStatus;
use App\Models\Concerns\HasMoney;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Offer extends Model
{
    use HasMoney;

    protected $fillable = [
        'listing_id',
        'user_id',
        'parent_offer_id',
        'cash_amount',
        'currency',
        'message',
        'status',
        'responded_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => OfferStatus::class,
            // 'cash_amount' => 'decimal:2',
            'responded_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function cashAmount(): Attribute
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

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OfferItem::class);
    }

    public function transaction(): HasOne
    {
        return $this->hasOne(Transaction::class);
    }

    public function parentOffer(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_offer_id');
    }

    public function counterOffers(): HasMany
    {
        return $this->hasMany(self::class, 'parent_offer_id');
    }
}
