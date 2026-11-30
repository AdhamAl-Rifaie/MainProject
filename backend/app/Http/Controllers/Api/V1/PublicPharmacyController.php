<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Search\Queries\PublicPharmacies;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\ListCatalogRequest;
use App\Http\Requests\Search\NearbyPharmaciesRequest;
use App\Http\Resources\Search\PharmacyProductResource;
use App\Http\Resources\Search\PublicPharmacyResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PublicPharmacyController extends Controller
{
    public function nearby(NearbyPharmaciesRequest $request, PublicPharmacies $pharmacies): AnonymousResourceCollection
    {
        return PublicPharmacyResource::collection($pharmacies->nearby(
            (float) $request->validated('latitude'),
            (float) $request->validated('longitude'),
        ));
    }

    public function index(ListCatalogRequest $request, PublicPharmacies $pharmacies): AnonymousResourceCollection
    {
        return PublicPharmacyResource::collection(
            $pharmacies->search($request->validated('q'), $request->perPage()),
        )->preserveQuery();
    }

    public function photo(int $pharmacyId, PublicPharmacies $pharmacies): BinaryFileResponse
    {
        $path = $pharmacies->profile($pharmacyId)->photo_path;
        abort_unless(is_string($path) && preg_match('#\Aimages/pharmacies/[a-zA-Z0-9_-]+\.(?:jpg|jpeg|png|webp)\z#', $path), 404);
        $directory = realpath(public_path('images/pharmacies'));
        $file = realpath(public_path($path));
        abort_unless($directory && $file && dirname($file) === $directory && is_file($file), 404);

        return response()->file($file, ['Cache-Control' => 'public, max-age=300']);
    }

    public function products(ListCatalogRequest $request, int $pharmacyId, PublicPharmacies $pharmacies): AnonymousResourceCollection
    {
        return PharmacyProductResource::collection(
            $pharmacies->products($pharmacyId, $request->perPage()),
        )->preserveQuery();
    }
}
