<?php

namespace App\Models;

use App\Models\Concerns\HasMoney;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OfferItem extends Model
{
    use HasMoney;

    protected $fillable = [
        'offer_id',
        'source_listing_id',
        'title',
        'description',
        'condition',
        'estimated_value',
        'currency',
    ];

    protected function estimatedValue(): Attribute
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

    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }

    public function sourceListing(): BelongsTo
    {
        return $this->belongsTo(Listing::class, 'source_listing_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(OfferItemImage::class)
            ->orderBy('position');
    }
}
