<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TeamActivityResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'action' => $this->action,
            'role' => $this->role,
            'actor_name' => $this->actor?->name,
            'member_name' => $this->member?->name,
            'created_at' => $this->created_at,
        ];
    }
}
