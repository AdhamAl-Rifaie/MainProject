<?php

namespace App\Domain\Orders\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const PENDING = 'pending_confirmation';

    public const TRANSITIONS = [
        self::PENDING => ['accepted', 'rejected'],
        'accepted' => ['preparing'],
        'preparing' => ['ready_for_pickup'],
        'ready_for_pickup' => ['completed', 'out_for_delivery'],
        'out_for_delivery' => ['delivered'],
    ];

    protected $fillable = [
        'customer_id', 'pharmacy_id', 'pharmacy_name', 'checkout_key', 'checkout_fingerprint',
        'status', 'total_minor', 'expires_at', 'history',
    ];

    protected function casts(): array
    {
        return ['history' => 'array', 'expires_at' => 'datetime', 'total_minor' => 'integer'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function currentStatus(): string
    {
        return $this->status === self::PENDING && $this->expires_at->isPast() ? 'expired' : $this->status;
    }

    public function statusHistory(): array
    {
        return $this->currentStatus() === 'expired'
            ? [...$this->history, ['status' => 'expired', 'at' => $this->expires_at->toISOString()]]
            : $this->history;
    }
}
