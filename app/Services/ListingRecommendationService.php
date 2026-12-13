<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\ListingView;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ListingRecommendationService
{
    public function __construct(
        protected ListingService $listingService
    ) {}

    /**
     * Recommend listings related to the current listing.
     */
    public function getRelatedListings(
        Listing $listing,
        int $limit = 8
    ): Collection {
        $compatibleTypes = match ($listing->listing_type) {
            'sell' => ['sell', 'both'],
            'barter' => ['barter', 'both'],
            default => ['sell', 'barter', 'both'],
        };

        return $this->listingService
            ->publicListingsQuery()
            ->where('category_id', $listing->category_id)
            ->where('id', '!=', $listing->id)
            ->whereIn('listing_type', $compatibleTypes)
            ->latest()
            ->limit($limit)
            ->get();
    }

    /**
     * Recommend listings based on the user's browsing history.
     */
    public function getBrowsingRecommendations(int $userId, int $limit = 8)
{
        return $this->listingService->publicListingsQuery()
            ->join('listing_views', 'listings.id', '=', 'listing_views.listing_id')
            ->where('listing_views.user_id', $userId)
            ->where('listing_views.view_count', '>', 2)
            ->orderByDesc('listing_views.view_count')
            ->orderByDesc('listing_views.last_viewed_at')
            ->select('listings.*')
            ->limit($limit)
            ->get();
}
}
