<?php

namespace App\Domain\Orders\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'catalog_product_id', 'listing_id', 'product_name', 'package_label', 'unit_price_minor', 'quantity',
    ];

    protected function casts(): array
    {
        return ['unit_price_minor' => 'integer', 'quantity' => 'integer'];
    }
}
