<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $productTypes = ['medicine', 'cosmetic', 'supplement'];

        Schema::create('categories', function (Blueprint $table) use ($productTypes) {
            $table->id();
            $table->string('name');
            $table->enum('product_type', $productTypes);
            $table->timestamps();
            $table->unique(['product_type', 'name']);
            $table->unique(['id', 'product_type']);
        });

        Schema::create('dosage_forms', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('catalog_products', function (Blueprint $table) use ($productTypes) {
            $table->id();
            $table->string('name');
            $table->enum('product_type', $productTypes);
            $table->foreignId('category_id');
            $table->foreignId('dosage_form_id')->nullable()->constrained('dosage_forms')->restrictOnDelete();
            $table->string('brand')->nullable();
            $table->string('manufacturer')->nullable();
            $table->json('strengths')->nullable();
            $table->string('administration_route')->nullable();
            $table->string('release_type')->nullable();
            $table->decimal('package_quantity', 14, 6)->nullable();
            $table->string('package_unit')->nullable();
            $table->string('shade')->nullable();
            $table->smallInteger('spf')->nullable();
            $table->text('description')->nullable();
            $table->enum('status', ['draft', 'published'])->default('draft');
            $table->timestamp('first_published_at')->nullable();
            $table->timestamps();

            // A product can only reference a category of the same type.
            $table->foreign(['category_id', 'product_type'])->references(['id', 'product_type'])
                ->on('categories')->restrictOnDelete();
            $table->index(['status', 'id']);
            $table->index(['status', 'category_id', 'id']);
            $table->index(['status', 'product_type', 'id']);
        });

        Schema::create('product_barcodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->index()->constrained('catalog_products')->restrictOnDelete();
            $table->string('barcode', 64)->unique();
            $table->string('verification_source');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_barcodes');
        Schema::dropIfExists('catalog_products');
        Schema::dropIfExists('dosage_forms');
        Schema::dropIfExists('categories');
    }
};
