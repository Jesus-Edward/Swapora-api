<?php

namespace App\Services;

use App\Models\Listing;
use Illuminate\Support\Facades\DB;

class ListingViewService
{
  public function track(Listing $listing, int $userId): void
  {
    DB::transaction(function () use ($listing, $userId) {
      $now = now();

      DB::table('listing_views')->upsert(
        [
          [
            'user_id' => $userId,
            'listing_id' => $listing->id,
            'view_count' => 1,
            'last_viewed_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
          ],
        ],
        ['user_id', 'listing_id'],
        [
          'view_count' => DB::raw('view_count + 1'),
          'last_viewed_at',
          'updated_at',
        ]
      );

      $listing->increment('views_count');
    });
  }
}