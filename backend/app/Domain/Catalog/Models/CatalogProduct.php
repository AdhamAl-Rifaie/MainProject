<?php

namespace App\Domain\Catalog\Models;

use App\Domain\Listings\Models\PharmacyProduct;
use Database\Factories\CatalogProductFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(CatalogProductFactory::class)]
class CatalogProduct extends Model
{
    use HasFactory;

    public const MEDICINE = 'medicine';

    public const COSMETIC = 'cosmetic';

    public const SUPPLEMENT = 'supplement';

    public const TYPES = [self::MEDICINE, self::COSMETIC, self::SUPPLEMENT];

    public const DRAFT = 'draft';

    public const PUBLISHED = 'published';

    public const IDENTITY_FIELDS = [
        'name', 'product_type', 'dosage_form_id', 'brand', 'manufacturer', 'strengths',
        'administration_route', 'release_type', 'package_quantity', 'package_unit', 'shade', 'spf',
    ];

    protected $attributes = ['status' => self::DRAFT];

    protected $fillable = [
        ...self::IDENTITY_FIELDS, 'category_id', 'description', 'status',
    ];

    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'dosage_form_id' => 'integer',
            'spf' => 'integer',
            'strengths' => 'array',
            'package_quantity' => 'decimal:6',
            'first_published_at' => 'datetime',
        ];
    }

    public function barcodes(): HasMany
    {
        return $this->hasMany(ProductBarcode::class, 'product_id');
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('status', self::PUBLISHED)->whereNotNull('first_published_at');
    }

    public function scopeMatchesSearch(Builder $query, string $search): void
    {
        $pattern = '%'.$search.'%';
        $query->where(fn (Builder $variants) => $variants->whereLike('name', $pattern)
            ->orWhereLike('manufacturer', $pattern));
    }

    public function pharmacyProducts(): HasMany
    {
        return $this->hasMany(PharmacyProduct::class, 'catalog_product_id');
    }
}
