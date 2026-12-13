<?php

namespace App\Services;

use App\Enums\ListingStatus;
use App\Enums\ListingType;
use App\Enums\OfferStatus;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Listing;
use App\Models\Offer;
use App\Models\OfferItem;
use App\Models\OfferItemImage;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Concerns\HandlesFileUploads;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class OfferService
{
    use HandlesFileUploads;

    /**
     * Create an offer against a listing.
     */
    public function create(User $user, int $listingId, array $data): Offer
    {
        $uploadedPaths = [];

        try {
            return DB::transaction(function () use ($user, $listingId, $data, &$uploadedPaths) {
                $listing = Listing::query()
                    ->whereKey($listingId)
                    ->lockForUpdate()
                    ->firstOrFail();

                // A user cannot make an offer on their own listing.
                if ($listing->user_id === $user->id) {
                    throw ValidationException::withMessages([
                        'listing_id' => 'You cannot make an offer on your own listing.',
                    ]);
                }

                // Only active listings can receive offers.
                if ($listing->status !== ListingStatus::ACTIVE) {
                    throw ValidationException::withMessages([
                        'listing_id' => 'This listing is not currently accepting offers.',
                    ]);
                }

                $cashAmount = $data['cash_amount'] ?? 0;

                $items = $data['items'] ?? [];

                if ($cashAmount <= 0 && empty($items)) {
                    throw ValidationException::withMessages([
                        'offer' => 'An offer must contain a positive cash amount or at least one item.',
                    ]);
                }

                $listingType = $listing->listing_type instanceof \BackedEnum
                    ? $listing->listing_type->value
                    : $listing->listing_type;

                // A sell-only listing cannot receive barter items.
                if ($listingType === 'sell' && !empty($items)) {
                    throw ValidationException::withMessages([
                        'items' => 'This listing only accepts cash offers.',
                    ]);
                }

                // Barter-only listings must receive at least one item.
                if ($listingType === 'barter' && empty($items)) {
                    throw ValidationException::withMessages([
                        'items' => 'This listing requires at least one offered item.',
                    ]);
                }

                // Create the offer.
                $offer = Offer::create([
                    'listing_id' => $listing->id,
                    'user_id' => $user->id,
                    'cash_amount' => $cashAmount,
                    'currency' => 'NGN',
                    'message' => $data['message'] ?? null,
                    'status' => OfferStatus::PENDING,
                ]);

                foreach ($items as $index => $itemData) {
                    $sourceListingId = $itemData['source_listing_id'] ?? null;

                    if ($sourceListingId) {
                        $this->createItemFromListing(
                            $offer,
                            $user,
                            (int) $sourceListingId
                        );

                        continue;
                    }

                    $this->createUnlistedItem(
                        $offer,
                        $itemData,
                        $index,
                        $uploadedPaths
                    );
                }

                return $offer->load([
                    'listing',
                    'user.profile',
                    'items.images',
                    'items.sourceListing',
                ]);
            });
        } catch (Throwable $exception) {
            // Remove any files uploaded before the transaction failed.
            $this->deleteFiles($uploadedPaths);

            throw $exception;
        }
    }


    /**
     * Retrieve offers sent by the authenticated user.
     */
    public function getSentOffers(User $user, int $perPage = 10)
    {
        return Offer::query()
            ->with([
                'listing',
                'user.profile',
                'items.images',
                'items.sourceListing',
            ])
            ->where('user_id', $user->id)
            ->latest()
            ->paginate($perPage);
    }

    /**
     * Retrieve offers received on the authenticated user's listings.
     */
    public function getReceivedOffers(User $user, int $perPage = 10)
    {
        return Offer::query()
            ->with([
                'listing',
                'user.profile',
                'items.images',
                'items.sourceListing',
                'parentOffer',
            ])
            ->where(function ($query) use ($user) {
                // Original offers received by the listing owner.
                $query->where(function ($query) use ($user) {
                    $query->whereNull('parent_offer_id')
                        ->whereHas('listing', function ($query) use ($user) {
                            $query->where('user_id', $user->id);
                        });
                })

                    // Counteroffers received by the original offer sender.
                    ->orWhereHas('parentOffer', function ($query) use ($user) {
                        $query->where('user_id', $user->id);
                    });
            })
            ->latest()
            ->paginate($perPage);
    }

    /**
     * Retrieve a single offer accessible to the authenticated user.
     */
    public function getOfferDetails(User $user, int $offerId): Offer
    {
        return Offer::query()
            ->with([
                'listing',
                'user.profile',
                'items.images',
                'items.sourceListing',
                'parentOffer',
            ])
            ->whereKey($offerId)
            ->where(function ($query) use ($user) {
                $query->where('user_id', $user->id)

                    // Listing owner
                    ->orWhereHas('listing', function ($listingQuery) use ($user) {
                        $listingQuery->where('user_id', $user->id);
                    })

                    // Original sender viewing a counteroffer
                    ->orWhereHas('parentOffer', function ($parentQuery) use ($user) {
                        $parentQuery->where('user_id', $user->id);
                    });
            })
            ->firstOrFail();
    }

    /**
     * Accept an offer and create its transaction.
     */
    public function accept(User $user, int $offerId): Offer
    {
        return DB::transaction(function () use ($user, $offerId) {
            $offer = Offer::query()
                ->with('items')
                ->lockForUpdate()
                ->findOrFail($offerId);

            // Determine whether this is an original offer or a counteroffer.
            $parentOffer = null;

            if ($offer->parent_offer_id !== null) {
                $parentOffer = Offer::query()
                    ->lockForUpdate()
                    ->findOrFail($offer->parent_offer_id);
            }

            $listing = Listing::query()
                ->lockForUpdate()
                ->findOrFail($offer->listing_id);

            // Only pending offers can be accepted.
            if ($offer->status !== OfferStatus::PENDING) {
                throw ValidationException::withMessages([
                    'offer' => 'This offer can no longer be accepted.',
                ]);
            }

            // The listing must still be available.
            if ($listing->status !== ListingStatus::ACTIVE) {
                throw ValidationException::withMessages([
                    'listing_id' => 'This listing is no longer available.',
                ]);
            }

            if ($parentOffer !== null) {
                /*
                    * COUNTEROFFER ACCEPTANCE
                    *
                    * The original offer sender accepts the counteroffer.
                    * The listing owner remains the seller.
                */

                if ($parentOffer->status !== OfferStatus::COUNTERED) {
                    throw ValidationException::withMessages([
                        'offer' => 'The original offer is no longer available for this counteroffer.',
                    ]);
                }

                // Only the original offer sender can accept the counteroffer.
                if ($parentOffer->user_id !== $user->id) {
                    abort(404);
                }

                // Ensure the counteroffer was created by the listing owner.
                if ($offer->user_id !== $listing->user_id) {
                    abort(404);
                }

                $sellerId = $listing->user_id;
                $buyerId = $parentOffer->user_id;
            } else {
                /*
             * ORIGINAL OFFER ACCEPTANCE
             *
             * Only the listing owner can accept an original offer.
             */

                if ($listing->user_id !== $user->id) {
                    abort(404);
                }

                $sellerId = $listing->user_id;
                $buyerId = $offer->user_id;
            }

            // Determine the transaction type from the accepted offer.
            $hasItems = $offer->items->isNotEmpty();
            $hasCash = $offer->cash_amount > 0;

            $transactionType = match (true) {
                $hasItems && $hasCash => TransactionType::HYBRID,
                $hasItems => TransactionType::BARTER,
                default => TransactionType::CASH,
            };

            // Cash and hybrid transactions require payment.
            // Barter transactions proceed to physical exchange arrangements.
            $transactionStatus = match ($transactionType) {
                TransactionType::CASH,
                TransactionType::HYBRID => TransactionStatus::AWAITING_PAYMENT,

                TransactionType::BARTER => TransactionStatus::PENDING,
            };

            // Create the transaction against the actual accepted offer.
            Transaction::create([
                'listing_id' => $listing->id,
                'offer_id' => $offer->id,
                'seller_id' => $sellerId,
                'buyer_id' => $buyerId,
                'type' => $transactionType->value,
                'cash_amount' => $offer->cash_amount,
                'currency' => $offer->currency,
                'status' => $transactionStatus->value,
            ]);

            // Mark the accepted offer as accepted.
            $offer->update([
                'status' => OfferStatus::ACCEPTED,
                'responded_at' => now(),
            ]);

            // Reserve the listing so no other offer can be accepted.
            $listing->update([
                'status' => ListingStatus::RESERVED,
            ]);

            return $offer->fresh([
                'listing',
                'user.profile',
                'items.images',
                'items.sourceListing',
                'parentOffer',
            ]);
        });
    }

    /**
     * Reject an offer.
     */
    public function reject(User $user, int $offerId): Offer
    {
        return DB::transaction(function () use ($user, $offerId) {
            $offer = Offer::query()
                ->lockForUpdate()
                ->findOrFail($offerId);

            $listing = Listing::query()
                ->findOrFail($offer->listing_id);

            // Only the listing owner can reject an offer.
            if ($listing->user_id !== $user->id) {
                abort(404);
            }

            if ($offer->status !== OfferStatus::PENDING) {
                throw ValidationException::withMessages([
                    'offer' => 'This offer can no longer be rejected.',
                ]);
            }

            $offer->update([
                'status' => OfferStatus::REJECTED->value,
                'responded_at' => now(),
            ]);

            return $offer->fresh([
                'listing',
                'user.profile',
                'items.images',
                'items.sourceListing',
            ]);
        });
    }


    public function counter(User $user, int $offerId, array $data): Offer
    {
        return DB::transaction(function () use ($user, $offerId, $data) {
            $parentOffer = Offer::query()
                ->with(['listing', 'items.images'])
                ->lockForUpdate()
                ->findOrFail($offerId);

            $listing = Listing::query()
                ->lockForUpdate()
                ->findOrFail($parentOffer->listing_id);

            // Only the listing owner can counter an offer.
            if ($listing->user_id !== $user->id) {
                throw ValidationException::withMessages([
                    'offer' => 'You are not authorized to counter this offer.',
                ]);
            }

            if ($parentOffer->status !== OfferStatus::PENDING) {
                throw ValidationException::withMessages([
                    'offer' => 'Only pending offers can be countered.',
                ]);
            }

            if ($parentOffer->user_id === $user->id) {
                throw ValidationException::withMessages([
                    'offer' => 'You cannot counter your own offer.',
                ]);
            }

            if ($listing->listing_type === ListingType::BARTER) {
                throw ValidationException::withMessages([
                    'offer' => 'Barter-only listings cannot receive cash counteroffers.',
                ]);
            }

            if ($listing->status !== ListingStatus::ACTIVE) {
                throw ValidationException::withMessages([
                    'listing' => 'This listing is no longer available.',
                ]);
            }

            $cashAmount = (int) ($data['cash_amount'] ?? 0);
            $message = ($data['message'] ?? "");

            if ($cashAmount < 0) {
                throw ValidationException::withMessages([
                    'cash_amount' => 'The cash amount cannot be negative.',
                ]);
            }

            // Validate the new cash amount against the listing type.
            if (
                $listing->listing_type === ListingType::SELL &&
                $cashAmount <= 0
            ) {
                throw ValidationException::withMessages([
                    'cash_amount' => 'A cash amount greater than zero is required.',
                ]);
            }

            if (
                $listing->listing_type === ListingType::BOTH &&
                $cashAmount <= 0 &&
                $parentOffer->items->isEmpty()
            ) {
                throw ValidationException::withMessages([
                    'cash_amount' => 'A counteroffer must include cash or at least one item.',
                ]);
            }

            // Mark the original offer as countered.
            $parentOffer->update([
                'status' => OfferStatus::COUNTERED,
                'responded_at' => now(),
            ]);

            // Create the counteroffer with only the cash amount and message changed.
            $counterOffer = Offer::create([
                'listing_id' => $parentOffer->listing_id,
                'user_id' => $user->id,
                'parent_offer_id' => $parentOffer->id,
                'cash_amount' => $cashAmount,
                'currency' => $parentOffer->currency,
                'message' => $message,
                'status' => OfferStatus::PENDING,
                'expires_at' => $parentOffer->expires_at,
            ]);

            // Copy the original offer items and their image records.
            // The actual image files are not uploaded or duplicated.
            foreach ($parentOffer->items as $parentItem) {
                $counterItem = $parentItem->replicate();
                $counterItem->offer_id = $counterOffer->id;
                $counterItem->save();

                foreach ($parentItem->images as $parentImage) {
                    $counterImage = $parentImage->replicate();
                    $counterImage->offer_item_id = $counterItem->id;
                    $counterImage->save();
                }
            }

            return $counterOffer->load([
                'listing',
                'user.profile',
                'items.images',
                'items.sourceListing',
                'parentOffer',
            ]);
        });
    }

    public function withdraw(User $user, int $offerId): Offer
    {
        return DB::transaction(function () use ($user, $offerId) {
            $offer = Offer::query()
                ->lockForUpdate()
                ->findOrFail($offerId);

            if ($offer->user_id !== $user->id) {
                throw ValidationException::withMessages([
                    'offer' => 'You are not authorized to withdraw this offer.',
                ]);
            }

            if ($offer->status !== OfferStatus::PENDING) {
                throw ValidationException::withMessages([
                    'offer' => 'Only pending offers can be withdrawn.',
                ]);
            }

            $offer->update([
                'status' => OfferStatus::WITHDRAWN,
                'responded_at' => now(),
            ]);

            return $offer->load([
                'listing',
                'user.profile',
                'items.images',
                'items.sourceListing',
                'parentOffer',
            ]);
        });
    }

    /**
     * Create an offer item from one of the proposer's existing listings.
     */
    private function createItemFromListing(Offer $offer, User $user, int $sourceListingId): OfferItem
    {
        $sourceListing = Listing::query()
            ->with([
                'images' => fn($query) => $query->orderBy('position'),
            ])
            ->whereKey($sourceListingId)
            ->where('user_id', $user->id)
            ->lockForUpdate()
            ->first();

        if (!$sourceListing) {
            throw ValidationException::withMessages([
                'items' => 'One or more selected listings do not belong to you.',
            ]);
        }

        if ($sourceListing->status !== ListingStatus::ACTIVE) {
            throw ValidationException::withMessages([
                'items' => 'Only active listings can be offered.',
            ]);
        }

        $sourceListingType = $sourceListing->listing_type instanceof \BackedEnum
            ? $sourceListing->listing_type->value
            : $sourceListing->listing_type;

        if (!in_array($sourceListingType, ['barter', 'both'], true)) {
            throw ValidationException::withMessages([
                'items' => 'One or more selected listings are not available for barter.',
            ]);
        }

        $offerItem = OfferItem::create([
            'offer_id' => $offer->id,
            'source_listing_id' => $sourceListing->id,
            'title' => $sourceListing->title,
            'description' => $sourceListing->description,
            'condition' => $sourceListing->condition,
            'estimated_value' => $sourceListing->estimated_value,
            'currency' => $sourceListing->currency ?? 'NGN',
        ]);

        // Preserve the images associated with the listing at offer creation.
        foreach ($sourceListing->images as $image) {
            OfferItemImage::create([
                'offer_item_id' => $offerItem->id,
                'image_path' => $image->image_path,
                'position' => $image->position,
            ]);
        }

        return $offerItem;
    }

    /**
     * Create an offer item from an unlisted personal item.
     */
    private function createUnlistedItem(Offer $offer, array $itemData, int $index, array &$uploadedPaths): OfferItem
    {
        $this->validateUnlistedItem($itemData, $index);

        $offerItem = OfferItem::create([
            'offer_id' => $offer->id,
            'source_listing_id' => null,
            'title' => $itemData['title'],
            'description' => $itemData['description'],
            'condition' => $itemData['condition'],
            'estimated_value' => $itemData['estimated_value'],
            'currency' => 'NGN',
        ]);

        foreach ($itemData['images'] as $position => $image) {
            if (!$image instanceof UploadedFile) {
                continue;
            }

            $path = $this->uploadFile(
                $image,
                'offers/' . $offerItem->id
            );

            $uploadedPaths[] = $path;

            OfferItemImage::create([
                'offer_item_id' => $offerItem->id,
                'image_path' => $path,
                'position' => $position,
            ]);
        }

        return $offerItem;
    }

    /**
     * Enforce the required details for an unlisted item.
     */
    /**
     * Enforce the required details for an unlisted item.
     */
    private function validateUnlistedItem(array $itemData, int $index): void
    {
        $errors = [];

        foreach (['title', 'description', 'condition'] as $field) {
            if (empty($itemData[$field])) {
                $errors["items.$index.$field"] =
                    "The $field field is required for an unlisted item.";
            }
        }

        if (
            !isset($itemData['estimated_value']) ||
            !is_numeric($itemData['estimated_value']) ||
            (float) $itemData['estimated_value'] <= 0
        ) {
            $errors["items.$index.estimated_value"] =
                'An unlisted item must have an estimated value greater than zero.';
        }

        $images = $itemData['images'] ?? [];

        if (!is_array($images) || empty($images)) {
            $errors["items.$index.images"] =
                'At least one image is required for an unlisted item.';
        } else {
            foreach ($images as $image) {
                if (!$image instanceof UploadedFile || !$image->isValid()) {
                    $errors["items.$index.images"] =
                        'All personal item images must be valid uploaded files.';

                    break;
                }
            }
        }

        if (!empty($errors)) {
            throw ValidationException::withMessages($errors);
        }
    }
}
