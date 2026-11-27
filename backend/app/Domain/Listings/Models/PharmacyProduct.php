<?php

namespace App\Domain\Listings\Models;

use App\Domain\Catalog\Models\CatalogProduct;
use App\Models\Pharmacy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PharmacyProduct extends Model
{
    public const ACTIVE = 'active';

    public const INACTIVE = 'inactive';

    public const STATUSES = [self::ACTIVE, self::INACTIVE];

    protected $fillable = [
        'catalog_product_id',
        'price',
        'local_name',
        'local_sku',
        'listing_status',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'catalog_product_id' => 'integer',
            'pharmacy_id' => 'integer',
        ];
    }

    public function pharmacy(): BelongsTo
    {
        return $this->belongsTo(Pharmacy::class);
    }

    public function catalogProduct(): BelongsTo
    {
        return $this->belongsTo(CatalogProduct::class);
    }
}
