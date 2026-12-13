<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfferItemImage extends Model
{
    protected $fillable = [
        'offer_item_id',
        'image_path',
        'position',
    ];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
        ];
    }

    public function offerItem(): BelongsTo
    {
        return $this->belongsTo(OfferItem::class);
    }
}
