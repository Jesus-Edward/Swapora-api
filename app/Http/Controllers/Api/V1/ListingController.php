<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListingIndexRequest;
use App\Http\Requests\MyListingIndexRequest;
use App\Http\Requests\StoreListingRequest;
use App\Http\Requests\UpdateListingRequest;
use App\Http\Requests\UpdateListingStatusRequest;
use App\Http\Resources\ListingResource;
use App\Services\ListingRecommendationService;
use App\Services\ListingService;
use App\Services\ListingViewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ListingController extends Controller
{
    public function __construct(protected ListingService $listingService)
    {
        //
    }

    public function store(StoreListingRequest $request): JsonResponse
    {
        // logger("Listing data: ", $request->all());
        $listing = $this->listingService->create(
            $request->user(),
            $request->validated()
        );

        return response()->json([
            'message' => 'Listing created successfully.',
            'data' => new ListingResource($listing),
        ], 201);
    }

    public function index(ListingIndexRequest $request)
    {
        $filters = $request->validated();

        $perPage = $filters['per_page'] ?? 12;

        $listings = $this->listingService->getListings(
            $filters,
            $perPage
        );

        return ListingResource::collection($listings)
            ->additional([
                'message' => 'Listings retrieved successfully.',
            ]);
    }

    public function show(string $slug, ListingViewService $listingViewService)
    {
        $userId = Auth::id();
        $listing = $this->listingService->getListingBySlug($slug);
        $listingViewService->track($listing, $userId);

        return (new ListingResource($listing))
            ->additional([
                'message' => 'Listing retrieved successfully.',
            ]);
    }

    public function myListings(MyListingIndexRequest $request)
    {
        $filters = $request->validated();

        $listings = $this->listingService->getMyListings(
            $request->user(),
            $filters,
            $filters['per_page'] ?? 12
        );

        return ListingResource::collection($listings)
            ->additional([
                'message' => 'Your listings retrieved successfully.',
            ]);
    }

    public function myListing(Request $request, string $slug)
    {
        $listing = $this->listingService->getMyListing(
            $request->user(),
            $slug
        );

        return (new ListingResource($listing))
            ->additional([
                'message' => 'Listing retrieved successfully.',
            ]);
    }

    public function update(UpdateListingRequest $request, string $slug)
    {
        $listing = $this->listingService->update(
            $request->user(),
            $slug,
            $request->validated()
        );

        return (new ListingResource($listing))
            ->additional([
                'message' => 'Listing updated successfully.',
            ]);
    }

    public function destroy(Request $request, string $slug)
    {
        $this->listingService->delete(
            $request->user(),
            $slug
        );

        return response()->json([
            'message' => 'Listing deleted successfully.',
        ], 204);
    }

    public function publish(Request $request, string $slug)
    {
        $listing = $this->listingService->publish(
            $request->user(),
            $slug
        );

        return (new ListingResource($listing))
            ->additional([
                'message' => 'Listing published successfully.',
            ]);
    }

    public function unpublish(Request $request, string $slug)
    {
        $listing = $this->listingService->unpublish(
            $request->user(),
            $slug
        );

        return (new ListingResource($listing))
            ->additional([
                'message' => 'Listing unpublished successfully.',
            ]);
    }

    public function updateStatus(UpdateListingStatusRequest $request, string $slug)
    {
        $listing = $this->listingService->updateStatus(
            $request->user(),
            $slug,
            $request->validated('status')
        );

        return (new ListingResource($listing))
            ->additional([
                'message' => 'Listing status updated successfully.',
            ]);
    }


    /**
     * Get listings related to a particular listing.
     */
    public function related(
        string $slug,
        ListingRecommendationService $recommendationService
    ) {
        $listing = $this->listingService->getListingBySlug($slug);

        $relatedListings = $recommendationService
            ->getRelatedListings($listing);

        return ListingResource::collection($relatedListings)
            ->additional([
                'message' => 'Related listings retrieved successfully.',
            ]);
    }

    /**
     * Get recommendations based on the authenticated user's browsing activity.
     */
    public function browsingRecommendations(
        Request $request,
        ListingRecommendationService $recommendationService
    ) {
        $recommendations = $recommendationService
            ->getBrowsingRecommendations($request->user()->id);

        return ListingResource::collection($recommendations)
            ->additional([
                'message' => 'Browsing recommendations retrieved successfully.',
            ]);
    }
}
