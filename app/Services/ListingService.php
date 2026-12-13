<?php

namespace App\Services;

use App\Enums\ListingStatus;
use App\Models\City;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\User;
use App\Services\Concerns\HandlesFileUploads;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class ListingService
{
	use HandlesFileUploads;

	public function create(User $user, array $data): Listing
	{
		$uploadedPaths = [];

		try {
			return DB::transaction(function () use (
				$user,
				$data,
				&$uploadedPaths
			) {
				$images = $data['images'];
				$primaryImage = $data['primary_image'] ?? 0;
				$listing_city = $data['city'];

				unset($data['images'], $data['primary_image']);
				unset($data['city']);

				$city = City::firstOrCreate([
					'state_id' => $data['state_id'],
					'name' => $listing_city,
				]);

				$listing = Listing::create([
					...$data,
					'user_id' => $user->id,
					'city_id' => $city->id,
					'slug' => generateUniqueSlug('Listing', $data['title']),
					'status' => ListingStatus::ACTIVE,
					'published_at' => now(),
				]);



				foreach ($images as $index => $image) {
					/** @var UploadedFile $image */
					$path = $this->uploadFile(
						$image,
						'listings/' . $listing->id
					);

					$uploadedPaths[] = $path;

					ListingImage::create([
						'listing_id' => $listing->id,
						'image_path' => $path,
						'position' => $index,
						'is_primary' => $index === (int) $primaryImage,
					]);
				}

				return $listing->load([
					'images',
					'category',
					'state',
					'city',
				]);
			});
		} catch (Throwable $exception) {
			$this->deleteFiles($uploadedPaths);

			throw $exception;
		}
	}

	public function getListings(array $filters = [], int $perPage = 12): LengthAwarePaginator
	{

		$query = $this->publicListingsQuery();

		// Search
		if (!empty($filters['search'])) {
			$search = trim($filters['search']);

			$query->where(function (Builder $q) use ($search) {
				$q->where('title', 'LIKE', "%{$search}%")
					->orWhere('description', 'LIKE', "%{$search}%");
			});
		}

		// Category (parent and children)
		if (!empty($filters['category_id'])) {
			$categoryId = $filters['category_id'];

			$query->whereHas('category', function (Builder $q) use ($categoryId) {
				$q->where('id', $categoryId)
					->orWhere('parent_id', $categoryId);
			});
		}

		// State
		if (!empty($filters['state_id'])) {
			$query->where('state_id', $filters['state_id']);
		}

		// City
		if (!empty($filters['city_id'])) {
			$query->where('city_id', $filters['city_id']);
		}

		// Condition
		if (!empty($filters['condition'])) {
			$query->where('condition', $filters['condition']);
		}

		// Listing type
		if (!empty($filters['listing_type'])) {
			$listingType = $filters['listing_type'];

			$query->where(function (Builder $q) use ($listingType) {
				$q->where('listing_type', $listingType);

				if (in_array($listingType, ['sell', 'barter'])) {
					$q->orWhere('listing_type', 'both');
				}
			});
		}

		// Price filtering (incoming values are in Naira)
		if (isset($filters['min_price'])) {
			$minPrice = (int) round((float) $filters['min_price'] * 100);

			$query->where('price', '>=', $minPrice);
		}

		if (isset($filters['max_price'])) {
			$maxPrice = (int) round((float) $filters['max_price'] * 100);

			$query->where('price', '<=', $maxPrice);
		}

		// Sorting
		match ($filters['sort'] ?? 'latest') {
			'oldest' => $query->oldest(),

			'price_low' => $query
				->orderByRaw('CASE WHEN price IS NULL THEN 1 ELSE 0 END')
				->orderBy('price', 'asc'),

			'price_high' => $query
				->orderByRaw('CASE WHEN price IS NULL THEN 1 ELSE 0 END')
				->orderBy('price', 'desc'),

			default => $query->latest(),
		};

		return $query->paginate($perPage);
	}

	public function getListingBySlug(string $slug): Listing
	{
		return Listing::query()
			->where('slug', $slug)
			->whereNotNull('published_at')
			->with([
				'user',
				'category',
				'state',
				'city',
				'images',
			])
			->firstOrFail();
	}

	public function getMyListings(User $user, array $filters = [], int $perPage = 12): LengthAwarePaginator
	{

		$query = Listing::query()
			->where('user_id', $user->id)
			->with([
				'category',
				'state',
				'city',
				'images',
			]);

		if (!empty($filters['status'])) {
			$query->where('status', $filters['status']);
		}

		if (!empty($filters['search'])) {
			$search = trim($filters['search']);

			$query->where(function (Builder $q) use ($search) {
				$q->where('title', 'LIKE', "%{$search}%")
					->orWhere('description', 'LIKE', "%{$search}%");
			});
		}

		match ($filters['sort'] ?? 'latest') {
			'oldest' => $query->oldest(),
			default => $query->latest(),
		};

		return $query->paginate($perPage);
	}

	public function getMyListing(User $user, string $slug): Listing
	{

		return Listing::query()
			->where('user_id', $user->id)
			->where('slug', $slug)
			->with([
				'category',
				'state',
				'city',
				'images',
			])
			->firstOrFail();
	}

	public function update(User $user, string $slug, array $data): Listing
	{
		$listing = Listing::query()
			->where('user_id', $user->id)
			->where('slug', $slug)
			->firstOrFail();

		if (in_array($listing->status, [
			ListingStatus::SOLD,
			ListingStatus::ARCHIVED,
		])) {
			throw ValidationException::withMessages([
				'listing' => 'This listing can no longer be edited.',
			]);
		}

		$existingImageIds = $data['existing_images'] ?? null;
		$newImages = $data['images'] ?? null;
		$primaryImage = $data['primary_image'] ?? null;

		unset(
			$data['existing_images'],
			$data['images'],
			$data['primary_image']
		);

		$listingType = $data['listing_type'] ?? $listing->listing_type->value;

		$price = array_key_exists('price', $data) ? $data['price'] : $listing->price;

		if (in_array($listingType, ['sell', 'both']) && $price === null) {
			throw ValidationException::withMessages([
				'price' => 'A price is required for this listing type.',
			]);
		}

		if ($listingType === 'barter' && $price !== null) {
			throw ValidationException::withMessages([
				'price' => 'Price is not allowed for barter-only listings.',
			]);
		}

		$shouldSyncImages = $existingImageIds !== null || $newImages !== null;

		$uploadedPaths = [];
		$oldPaths = [];

		try {
			DB::transaction(function () use (
				$listing,
				$data,
				$existingImageIds,
				$newImages,
				$primaryImage,
				$shouldSyncImages,
				&$uploadedPaths,
				&$oldPaths
			) {

				$locationChanged =
					array_key_exists('state_id', $data) ||
					array_key_exists('city', $data);

				if ($locationChanged) {
					$stateId = $data['state_id'] ?? $listing->state_id;

					$cityName = trim(
						$data['city'] ?? $listing->city?->name ?? ''
					);

					if (!$stateId || $cityName === '') {
						throw ValidationException::withMessages([
							'city' => 'A state and city are required.',
						]);
					}

					$city = City::firstOrCreate([
						'state_id' => $stateId,
						'name' => $cityName,
					]);

					$data['state_id'] = $stateId;
					$data['city_id'] = $city->id;

					unset($data['city']);
				}

				$listing->update($data);

				if (!$shouldSyncImages) {
					return;
				}

				$existingImageIds ??= [];
				$newImages ??= [];

				if (count($existingImageIds) + count($newImages) < 1) {
					throw ValidationException::withMessages([
						'images' => 'A listing must have at least one image.',
					]);
				}

				if (count($existingImageIds) + count($newImages) > 8) {
					throw ValidationException::withMessages([
						'images' => 'A listing can have a maximum of 8 images.',
					]);
				}

				$currentImages = $listing->images()->get()->keyBy('id');

				// Verify that every retained image belongs to this listing.
				foreach ($existingImageIds as $imageId) {
					if (!$currentImages->has($imageId)) {
						throw ValidationException::withMessages([
							'existing_images' =>
							'One or more selected images do not belong to this listing.',
						]);
					}
				}

				// Preserve the current primary image when possible.
				if ($primaryImage === null) {
					$currentPrimary = $listing->images()->where('is_primary', true)->first();

					if ($currentPrimary && in_array($currentPrimary->id, $existingImageIds)) {
						$primaryImage = 'existing:' . $currentPrimary->id;
					} else {
						$primaryImage = count($existingImageIds) > 0 ? 'existing:' . $existingImageIds[0] : 'new:0';
					}
				}

				$primaryIsValid = false;

				if (str_starts_with($primaryImage, 'existing:')) {
					$primaryId = (int) substr($primaryImage, 9);

					$primaryIsValid = in_array(
						$primaryId,
						$existingImageIds
					);
				} elseif (str_starts_with($primaryImage, 'new:')) {
					$primaryIndex = (int) substr($primaryImage, 4);

					$primaryIsValid = array_key_exists(
						$primaryIndex,
						$newImages
					);
				}

				if (!$primaryIsValid) {
					throw ValidationException::withMessages([
						'primary_image' => 'The selected primary image is invalid.',
					]);
				}

				// Identify existing images that are being removed.
				$removedImages = $currentImages->except($existingImageIds);

				$oldPaths = $removedImages
					->pluck('image_path')
					->all();

				$listing->images()
					->whereIn('id', $removedImages->pluck('id'))
					->delete();

				// Update the retained images' positions and primary status.
				foreach ($existingImageIds as $position => $imageId) {
					$image = $currentImages->get($imageId);

					$image->update([
						'position' => $position,
						'is_primary' => $primaryImage === "existing:$imageId",
					]);
				}

				// Upload new images after the retained images.
				foreach ($newImages as $index => $image) {
					$path = $this->uploadFile(
						$image,
						'listings/' . $listing->id
					);

					$uploadedPaths[] = $path;

					ListingImage::create([
						'listing_id' => $listing->id,
						'image_path' => $path,
						'position' => count($existingImageIds) + $index,
						'is_primary' => $primaryImage === "new:$index",
					]);
				}
			});

			// Delete removed files only after the transaction succeeds.
			if ($shouldSyncImages) {
				$this->deleteFiles($oldPaths);
			}
		} catch (\Throwable $e) {
			$this->deleteFiles($uploadedPaths);

			throw $e;
		}

		return $listing->fresh()->load([
			'category',
			'state',
			'city',
			'images',
		]);
	}

	public function publish(User $user, string $slug): Listing
	{
		$listing = Listing::query()
			->where('user_id', $user->id)
			->where('slug', $slug)
			->firstOrFail();

		if ($listing->status !== ListingStatus::DRAFT) {
			throw ValidationException::withMessages([
				'status' => 'Only draft listings can be published.',
			]);
		}

		$listing->update([
			'status' => ListingStatus::ACTIVE,
			'published_at' => now(),
		]);

		return $listing->fresh()->load([
			'category',
			'state',
			'city',
			'images',
		]);
	}

	public function unpublish(User $user, string $slug): Listing
	{
		$listing = Listing::query()
			->where('user_id', $user->id)
			->where('slug', $slug)
			->firstOrFail();

		if ($listing->status !== ListingStatus::ACTIVE) {
			throw ValidationException::withMessages([
				'status' => 'Only active listings can be unpublished.',
			]);
		}

		$listing->update([
			'status' => ListingStatus::DRAFT,
			'published_at' => null,
		]);

		return $listing->fresh()->load([
			'category',
			'state',
			'city',
			'images',
		]);
	}

	public function updateStatus(User $user, string $slug, string $status): Listing
	{

		$listing = Listing::query()
			->where('user_id', $user->id)
			->where('slug', $slug)
			->firstOrFail();

		$currentStatus = $listing->status;

		$allowedTransitions = [
			ListingStatus::ACTIVE->value => [
				ListingStatus::RESERVED->value,
				ListingStatus::SOLD->value,
				ListingStatus::ARCHIVED->value,
			],

			ListingStatus::RESERVED->value => [
				ListingStatus::SOLD->value,
				ListingStatus::ARCHIVED->value,
			],

			ListingStatus::SOLD->value => [
				ListingStatus::ARCHIVED->value,
			],
		];

		$currentValue = $currentStatus->value;

		if (!in_array(
			$status,
			$allowedTransitions[$currentValue] ?? [],
			true
		)) {
			throw ValidationException::withMessages([
				'status' => "Cannot change listing status from {$currentValue} to {$status}.",
			]);
		}

		$listing->update([
			'status' => ListingStatus::from($status),
		]);

		return $listing->fresh()->load([
			'category',
			'state',
			'city',
			'images',
		]);
	}

	public function delete(User $user, string $slug): bool
	{
		$listing = Listing::query()
			->where('user_id', $user->id)
			->where('slug', $slug)
			->with('images')
			->firstOrFail();

		$imagePaths = $listing->images
			->pluck('image_path')
			->all();

		DB::transaction(function () use ($listing) {
			$listing->images()->delete();
			$listing->delete();
		});

		// Remove the image files after the listing is successfully deleted.
		$this->deleteFiles($imagePaths);

		return true;
	}

	public function publicListingsQuery(): Builder
	{
		return Listing::query()
			->whereNotNull('published_at')
			->where('status', ListingStatus::ACTIVE)
			->with([
				'category',
				'state',
				'city',
				'images',
			]);
	}
}
