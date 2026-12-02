<?php

namespace App\Domain\Pharmacies\Models;

use Illuminate\Database\Eloquent\Model;

class StaffInvitation extends Model
{
    protected $table = 'pharmacy_staff_invitations';

    protected $fillable = ['pharmacy_id', 'invited_by', 'email', 'role', 'expires_at', 'accepted_at', 'revoked_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'accepted_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    public function isPending(): bool
    {
        return $this->accepted_at === null && $this->revoked_at === null && $this->expires_at->isFuture();
    }
}
