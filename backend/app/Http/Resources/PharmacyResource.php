<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class PharmacyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return Arr::only($this->resource->toArray(), [
            'id',
            'name',
            'address',
            'phone',
            'email',
            'status',
            'confirmed_at',
            'confirmed_by',
            'deleted_at',
            'created_at',
            'updated_at',
            'pivot',
            ...($request->user()?->isDeveloper() ? ['platform_verified_at'] : []),
        ]);
    }
}
