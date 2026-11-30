<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Search\Queries\ProductOffers;
use App\Http\Controllers\Controller;
use App\Http\Requests\Search\ListProductOffersRequest;
use App\Http\Resources\Search\ProductOfferResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductOffersController extends Controller
{
    public function __invoke(
        ListProductOffersRequest $request,
        int $catalogProductId,
        ProductOffers $offers,
    ): AnonymousResourceCollection {
        return ProductOfferResource::collection(
            $offers->forProduct($catalogProductId, $request->validated()),
        )->preserveQuery();
    }
}
