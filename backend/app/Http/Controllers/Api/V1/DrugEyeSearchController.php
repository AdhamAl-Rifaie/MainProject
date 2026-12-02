<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Search\Services\DrugEyeSearch;
use App\Http\Requests\Search\DrugEyeSearchRequest;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use UnexpectedValueException;

class DrugEyeSearchController
{
    public function __invoke(DrugEyeSearchRequest $request, DrugEyeSearch $search): JsonResponse
    {
        try {
            $results = $search->search($request->validated('q'));
        } catch (ConnectionException|RequestException|UnexpectedValueException) {
            return response()->json(['message' => 'Drug Eye search is temporarily unavailable.'], 502);
        }

        return response()->json(['data' => $results]);
    }
}
