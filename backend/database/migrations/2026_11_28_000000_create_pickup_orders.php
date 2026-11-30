<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('pharmacy_id')->constrained()->restrictOnDelete();
            $table->string('pharmacy_name');
            $table->string('checkout_key', 64);
            $table->string('checkout_fingerprint', 64);
            $table->string('status', 24);
            $table->unsignedBigInteger('total_minor');
            $table->timestamp('expires_at');
            $table->json('history');
            $table->timestamps();
            $table->unique(['customer_id', 'checkout_key']);
            $table->index(['customer_id', 'id']);
            $table->index(['pharmacy_id', 'id']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignId('catalog_product_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('listing_id');
            $table->string('product_name');
            $table->string('package_label')->nullable();
            $table->unsignedBigInteger('unit_price_minor');
            $table->unsignedSmallInteger('quantity');
            $table->unique(['order_id', 'catalog_product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
