<?php

namespace App\Models;

use App\Enums\ListingCondition;
use App\Enums\ListingStatus;
use App\Enums\ListingType;
use App\Models\Concerns\HasMoney;
use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Listing extends Model
{
    use SoftDeletes, HasMoney;

    protected $fillable = [
        'user_id',
        'category_id',
        'state_id',
        'city_id',
        'title',
        'slug',
        'description',
        'condition',
        'listing_type',
        'price',
        'estimated_value',
        'currency',
        'status',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'condition' => ListingCondition::class,
            'listing_type' => ListingType::class,
            'status' => ListingStatus::class,
            // 'price' => 'decimal:2',
            // 'estimated_value' => 'decimal:2',
            'views_count' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function price(): Attribute
    {
        return Attribute::make(
            get: fn($value) => $this->moneyToNaira($value),
            set: fn($value) => $this->moneyToKobo($value)
        );
    }

    protected function estimatedValue(): Attribute
    {
        return Attribute::make(
            get: fn($value) => $this->moneyToNaira($value),
            set: fn($value) => $this->moneyToKobo($value)
        );
    }

    public function getPriceInKobo(): ?int
    {
        return $this->getRawOriginal('price');
    }

    public function getEstimatedValueInKobo(): ?int
    {
        return $this->getRawOriginal('estimated_value');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ListingImage::class)
            ->orderBy('position');
    }

    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class);
    }

    public function priceEstimations(): HasMany
    {
        return $this->hasMany(ListingPriceEstimation::class);
    }

    public function latestPriceEstimation(): HasOne
    {
        return $this->hasOne(ListingPriceEstimation::class)
            ->latestOfMany();
    }

    public function transaction(): HasOne
    {
        return $this->hasOne(Transaction::class);
    }

    public function listingViews(): HasMany
    {
        return $this->hasMany(ListingView::class);
    }
}
