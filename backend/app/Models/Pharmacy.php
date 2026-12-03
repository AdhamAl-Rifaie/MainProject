<?php

namespace App\Models;

use App\Domain\Listings\Models\PharmacyProduct;
use App\Domain\Pharmacies\Models\PharmacyLicense;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pharmacy extends Model
{
    use HasFactory, SoftDeletes;

    public const PENDING = 'pending';

    public const ACTIVE = 'active';

    public const SUSPENDED = 'suspended';

    public const OPERATOR_ROLES = [User::ROLE_STAFF, User::ROLE_ADMIN];

    public const MEMBERSHIP_ROLES = [User::ROLE_OWNER, ...self::OPERATOR_ROLES];

    public const MANAGEMENT_ROLES = [User::ROLE_OWNER, User::ROLE_ADMIN];

    public const IDENTITY_FIELDS = ['name', 'address', 'city', 'governorate', 'latitude', 'longitude'];

    public const APPROVAL_RESET = ['confirmed_at' => null, 'confirmed_by' => null, 'platform_verified_at' => null];

    protected $attributes = ['status' => self::PENDING];

    protected $fillable = ['name', 'address', 'phone', 'email'];

    protected function casts(): array
    {
        return [
            'confirmed_at' => 'datetime',
            'platform_verified_at' => 'datetime',
            'latitude' => 'decimal:6',
            'longitude' => 'decimal:6',
            'accepting_requests' => 'boolean',
            'delivery_enabled' => 'boolean',
            'operating_hours' => 'array',
            'requires_license' => 'boolean',
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'pharmacy_memberships')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function scopePubliclyDiscoverable(Builder $query): void
    {
        $query->where('status', self::ACTIVE)->whereNotNull('platform_verified_at');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function decisions(): HasMany
    {
        return $this->hasMany(PharmacyDecision::class);
    }

    public function license(): HasOne
    {
        return $this->hasOne(PharmacyLicense::class);
    }

    public function pharmacyProducts(): HasMany
    {
        return $this->hasMany(PharmacyProduct::class);
    }
}
