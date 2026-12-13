<?php

namespace App\Models;

use App\Enums\PriceEstimationStatus;
use App\Models\Concerns\HasMoney;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ListingPriceEstimation extends Model
{
    use HasMoney; 

    protected $fillable = [
        'listing_id',
        'provider',
        'model',
        'estimated_price',
        'min_price',
        'max_price',
        'confidence_score',
        'currency',
        'input_snapshot',
        'status',
        'error_message',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => PriceEstimationStatus::class,
            'confidence_score' => 'decimal:2',
            'input_snapshot' => 'array',
            'completed_at' => 'datetime',
        ];
    }

    protected function estimatedValue(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->moneyToNaira($value),
            set: fn ($value) => $this->moneyToKobo($value)
        );
    }

    protected function minPrice(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->moneyToNaira($value),
            set: fn ($value) => $this->moneyToKobo($value)
        );
    }

    protected function maxPrice(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->moneyToNaira($value),
            set: fn ($value) => $this->moneyToKobo($value)
        );
    }

    public function getEstimatedValueInKobo(): ?int
    {
        return $this->getRawOriginal('estimated_value');
    }

    public function getMaxPriceInKobo(): ?int
    {
        return $this->getRawOriginal('max_price');
    }

    public function getMinPriceInKobo(): ?int
    {
        return $this->getRawOriginal('min_price');
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }
}
