<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ListingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,

            'condition' => $this->condition->value,
            'listing_type' => $this->listing_type->value,

            'price' => @$this->price,
            'estimated_value' => @$this->estimated_value,
            'currency' => $this->currency,

            'status' => $this->status->value,

            'category' => [
                'id' => $this->category->id,
                'name' => $this->category->name,
            ],

            'seller' => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'username' => $this->user->username,
            ],

            'location' => [
                'state' => $this->state?->name,
                'city' => $this->city?->name,
            ],

            'images' => $this->whenLoaded('images', function () {
                return $this->images->map(fn ($image) => [
                    'id' => $image->id,
                    'url' => Storage::disk('public')->url($image->image_path),
                    'position' => $image->position,
                    'is_primary' => $image->is_primary,
                ]);
            }),

            'published_at' => $this->published_at,
            'created_at' => $this->created_at,
        ];
    }
}
