<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CounterOfferRequest;
use App\Http\Requests\StoreOfferRequest;
use App\Http\Resources\OfferItemResource;
use App\Http\Resources\OfferResource;
use App\Models\Offer;
use App\Services\OfferService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OfferController extends Controller
{
    public function __construct(
        protected OfferService $offerService
    ) {}

    /**
     * Store a newly created offer.
     */
    public function store(StoreOfferRequest $request, int $listingId): JsonResponse
    {
        $offer = $this->offerService->create(
            $request->user(),
            $listingId,
            $request->validated()
        );

        return response()->json([
            'message' => 'Offer submitted successfully.',
            'data' => new OfferItemResource($offer),
        ], 201);
    }


    /**
     * Get offers sent by the authenticated user.
     */
    public function sent(Request $request)
    {
        $offers = $this->offerService->getSentOffers(
            $request->user()
        );

        return OfferResource::collection($offers)
            ->additional([
                'message' => 'Sent offers retrieved successfully.',
            ]);
    }

    /**
     * Get offers received on the authenticated user's listings.
     */
    public function received(Request $request)
    {
        $offers = $this->offerService->getReceivedOffers(
            $request->user()
        );

        return OfferResource::collection($offers)
            ->additional([
                'message' => 'Received offers retrieved successfully.',
            ]);
    }

    /**
     * Get the details of a single offer.
     */
    public function show(Request $request, int $offer): OfferResource
    {
        $offer = $this->offerService->getOfferDetails(
            $request->user(),
            $offer
        );

        return (new OfferResource($offer))
            ->additional([
                'message' => 'Offer retrieved successfully.',
            ]);
    }

    /**
     * Accept an offer.
     */
    public function accept(Request $request, int $offer): OfferResource
    {
        $offer = $this->offerService->accept(
            $request->user(),
            $offer
        );

        return (new OfferResource($offer))
            ->additional([
                'message' => 'Offer accepted successfully.',
            ]);
    }

    /**
     * Reject an offer.
     */
    public function reject(Request $request, int $offer): OfferResource
    {
        $offer = $this->offerService->reject(
            $request->user(),
            $offer
        );

        return (new OfferResource($offer))
            ->additional([
                'message' => 'Offer rejected successfully.',
            ]);
    }

    public function counter(
        CounterOfferRequest $request,
        Offer $offer,
        OfferService $offerService
    ): OfferResource {
        $counterOffer = $offerService->counter(
            $request->user(),
            $offer->id,
            $request->validated()
        );

        return new OfferResource($counterOffer);
    }

    public function withdraw(
        Request $request,
        Offer $offer,
        OfferService $offerService
    ): OfferResource {
        $withdrawnOffer = $offerService->withdraw(
            $request->user(),
            $offer->id
        );

        return new OfferResource($withdrawnOffer);
    }
}
