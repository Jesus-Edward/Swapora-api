<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OfferItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'source_listing_id' => $this->source_listing_id,

            'title' => $this->title,

            'description' => $this->description,

            'condition' => $this->condition,

            'estimated_value' => $this->estimated_value,

            'currency' => $this->currency,

            'images' => $this->whenLoaded('images', function () {
                return $this->images->map(fn ($image) => [
                    'id' => $image->id,
                    'url' => $image->image_path
                    ? asset('storage/' . $image->image_path)
                    : null,
                    'position' => $image->position,
                ]);
            }),

            'source_listing' => $this->whenLoaded(
                'sourceListing',
                function () {
                    return $this->sourceListing
                        ? [
                            'id' => $this->sourceListing->id,
                            'title' => $this->sourceListing->title,
                            'slug' => $this->sourceListing->slug,
                        ]
                        : null;
                }
            ),

            'created_at' => $this->created_at,
        ];
    }
}
