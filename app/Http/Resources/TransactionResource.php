<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class TransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'listing_id' => $this->listing_id,
            'offer_id' => $this->offer_id,

            'seller_id' => $this->seller_id,
            'buyer_id' => $this->buyer_id,

            'type' => $this->type?->value ?? $this->type,
            'cash_amount' => $this->cash_amount,
            'currency' => $this->currency,

            'status' => $this->status?->value ?? $this->status,

            'completed_at' => $this->completed_at,
            'cancelled_at' => $this->cancelled_at,

            'listing' => $this->whenLoaded('listing', fn() => [
                'id' => $this->listing->id,
                'title' => $this->listing->title,
                'slug' => $this->listing->slug,
                'images' => $this->listing->images->map(fn($image) => [
                    'id' => $image->id,
                    'url' => Storage::disk('public')->url($image->image_path),
                    'position' => $image->position,
                    'is_primary' => $image->is_primary,
                ]),
            ]),

            'offer' => $this->whenLoaded('offer', fn() => [
                'id' => $this->offer->id,
                'parent_offer_id' => $this->offer->parent_offer_id,
                'status' => $this->offer->status?->value
                    ?? $this->offer->status,
                'cash_amount' => $this->offer->cash_amount,
                'currency' => $this->offer->currency,
                'message' => $this->offer->message,
                'items' => OfferItemResource::collection(
                    $this->offer->items
                ),
            ]),

            'buyer' => $this->whenLoaded('buyer', fn() => [
                'id' => $this->buyer->id,
                'username' => $this->buyer->username,
                'profile' => $this->buyer->profile ? [
                    'avatar' => $this->buyer->profile->avatar 
                        ? Storage::disk('public')->url($this->buyer->profile->avatar) 
                        : null
                ] : null,
            ]),

            'seller' => $this->whenLoaded('seller', fn() => [
                'id' => $this->seller->id,
                'username' => $this->seller->username,
                'profile' => $this->seller->profile ? [
                    'avatar' => $this->seller->profile->avatar
                        ? Storage::disk('public')->url($this->seller->profile->avatar)
                        : null,
                ] : null,

            ]),

            'dispute' => $this->whenLoaded('dispute', function () {
                $dispute = $this->dispute;

                if (! $dispute) {
                    return null;
                }

                return [
                    'id' => $dispute->id,
                    'reason' => $dispute->reason,
                    'description' => $dispute->description,
                    'status' => $dispute->status,
                    'raised_by' => $dispute->raised_by,
                    'raised_by_user' => $dispute->relationLoaded('raisedBy')
                        && $dispute->raisedBy
                        ? [
                            'id' => $dispute->raisedBy->id,
                            'username' => $dispute->raisedBy->username,
                        ]
                        : null,
                    'resolved_by' => $dispute->resolved_by,
                    'resolved_by_user' => $dispute->relationLoaded('resolvedBy')
                        && $dispute->resolvedBy
                        ? [
                            'id' => $dispute->resolvedBy->id,
                            'username' => $dispute->resolvedBy->username,
                        ]
                        : null,
                    'resolution' => $dispute->resolution,
                    'resolved_at' => $dispute->resolved_at,
                    'created_at' => $dispute->created_at,
                ];
            }),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
