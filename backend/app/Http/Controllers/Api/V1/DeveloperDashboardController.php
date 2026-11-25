<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Identity\Queries\IdentityMetrics;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeveloperDashboardController extends Controller
{
    public function __invoke(Request $request, IdentityMetrics $metrics): JsonResponse
    {
        return response()->json($metrics->totals($request->user()));
    }
}
