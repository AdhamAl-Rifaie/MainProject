<?php

namespace App\Domain\Pharmacies\Models;

use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeamActivity extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'pharmacy_team_activity';

    protected $fillable = ['pharmacy_id', 'actor_id', 'member_id', 'action', 'role'];

    public static function record(?Pharmacy $pharmacy, ?User $actor, ?User $member, string $action, ?string $role = null): void
    {
        self::create([
            'pharmacy_id' => $pharmacy?->id,
            'actor_id' => $actor?->id,
            'member_id' => $member?->id,
            'action' => $action,
            'role' => $role,
        ]);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(User::class, 'member_id');
    }
}
