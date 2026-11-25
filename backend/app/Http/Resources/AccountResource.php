<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class AccountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return Arr::only($this->resource->toArray(), [
            'id',
            'name',
            'email',
            'email_verified_at',
            'role',
            'suspended_at',
            'created_at',
            'updated_at',
            'pivot',
        ]);
    }
}
