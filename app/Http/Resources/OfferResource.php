<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OfferResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,

            'listing' => $this->whenLoaded('listing', function () {
                return [
                    'id' => $this->listing->id,
                    'title' => $this->listing->title,
                    'slug' => $this->listing->slug,
                    'price' => $this->listing->price,
                    'listing_type' => $this->listing->listing_type,
                ];
            }),

            'user' => $this->whenLoaded('user', function () {
                return [
                    'id' => $this->user->id,
                    'username' => $this->user->username,
                    'avatar' => $this->user->profile?->avatar
                    ? asset('storage/' . $this->user->profile->avatar)
                    : null,
                ];
            }),

            'cash_amount' => $this->cash_amount,

            'currency' => $this->currency,

            'message' => $this->message,

            'status' => $this->status,

            'items' => OfferItemResource::collection(
                $this->whenLoaded('items')
            ),

            'transaction' => TransactionResource::make(
                $this->whenLoaded('transaction')
            ),

            'responded_at' => $this->responded_at,

            'expires_at' => $this->expires_at,

            'created_at' => $this->created_at,

            'updated_at' => $this->updated_at,
        ];
    }
}
