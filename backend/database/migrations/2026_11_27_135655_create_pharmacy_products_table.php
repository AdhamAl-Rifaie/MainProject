<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pharmacy_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_id')->constrained()->restrictOnDelete();
            $table->foreignId('catalog_product_id')->constrained('catalog_products')->restrictOnDelete();
            $table->decimal('price', 10, 2);
            $table->string('local_name')->nullable();
            $table->string('local_sku')->nullable();
            $table->enum('listing_status', ['active', 'inactive'])->default('active');
            $table->timestamps();

            $table->unique(['pharmacy_id', 'catalog_product_id']);
            $table->index(['pharmacy_id', 'listing_status', 'id']);
            $table->index(['catalog_product_id', 'listing_status', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pharmacy_products');
    }
};
