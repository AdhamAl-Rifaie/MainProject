<?php

namespace Tests\Feature;

use App\Models\Pharmacy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductMassAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_pharmacy_can_create_a_product(): void
    {
        $pharmacy = Pharmacy::forceCreate([
            'name' => 'Test Pharmacy',
            'address' => '123 Test Street',
        ]);

        $product = $pharmacy->products()->create([
            'name' => 'Test Medicine',
            'description' => 'Test description',
            'price' => 12.50,
            'quantity' => 10,
            'image' => null,
        ]);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'pharmacy_id' => $pharmacy->id,
            'name' => 'Test Medicine',
            'quantity' => 10,
        ]);
    }
}
