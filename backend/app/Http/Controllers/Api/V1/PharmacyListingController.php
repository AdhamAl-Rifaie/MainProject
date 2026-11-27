<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Listings\Actions\ChangePharmacyListingStatus;
use App\Domain\Listings\Actions\CreatePharmacyListing;
use App\Domain\Listings\Actions\ListPharmacyListings;
use App\Domain\Listings\Actions\RemovePharmacyListing;
use App\Domain\Listings\Actions\ShowPharmacyListing;
use App\Domain\Listings\Actions\UpdatePharmacyListing;
use App\Http\Controllers\Controller;
use App\Http\Requests\Listings\ChangePharmacyListingStatusRequest;
use App\Http\Requests\Listings\ListPharmacyListingsRequest;
use App\Http\Requests\Listings\StorePharmacyListingRequest;
use App\Http\Requests\Listings\UpdatePharmacyListingRequest;
use App\Http\Resources\Listings\PharmacyListingResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PharmacyListingController extends Controller
{
    public function index(
        ListPharmacyListingsRequest $request,
        ListPharmacyListings $listListings,
    ): AnonymousResourceCollection {
        $listings = $listListings->list(
            $request->user(),
            $request->header('X-Pharmacy-ID'),
            $request->perPage(),
        );

        return PharmacyListingResource::collection($listings)->preserveQuery();
    }

    public function store(
        StorePharmacyListingRequest $request,
        CreatePharmacyListing $createListing,
    ): JsonResponse {
        $listing = $createListing->create(
            $request->user(),
            $request->header('X-Pharmacy-ID'),
            $request->validated(),
        );

        return response()->json([
            'message' => 'Listing created successfully',
            'listing' => PharmacyListingResource::make($listing),
        ], 201);
    }

    public function show(
        Request $request,
        ShowPharmacyListing $showListing,
        string $listing,
    ): PharmacyListingResource {
        return PharmacyListingResource::make($showListing->show(
            $request->user(),
            $request->header('X-Pharmacy-ID'),
            $listing,
        ));
    }

    public function update(
        UpdatePharmacyListingRequest $request,
        UpdatePharmacyListing $updateListing,
        string $listing,
    ): JsonResponse {
        $updated = $updateListing->update(
            $request->user(),
            $request->header('X-Pharmacy-ID'),
            $listing,
            $request->validated(),
        );

        return response()->json([
            'message' => 'Listing updated successfully',
            'listing' => PharmacyListingResource::make($updated),
        ]);
    }

    public function changeStatus(
        ChangePharmacyListingStatusRequest $request,
        ChangePharmacyListingStatus $changeStatus,
        string $listing,
    ): JsonResponse {
        $updated = $changeStatus->change(
            $request->user(),
            $request->header('X-Pharmacy-ID'),
            $listing,
            $request->validated('listing_status'),
        );

        return response()->json([
            'message' => 'Listing status updated successfully',
            'listing' => PharmacyListingResource::make($updated),
        ]);
    }

    public function destroy(
        Request $request,
        RemovePharmacyListing $removeListing,
        string $listing,
    ): JsonResponse {
        $removeListing->remove(
            $request->user(),
            $request->header('X-Pharmacy-ID'),
            $listing,
        );

        return response()->json([
            'message' => 'Listing deleted successfully',
        ]);
    }
}
