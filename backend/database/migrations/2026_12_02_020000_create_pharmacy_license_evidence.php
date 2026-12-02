<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pharmacies', function (Blueprint $table) {
            $table->boolean('requires_license')->default(false);
        });

        Schema::create('pharmacy_licenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reference')->nullable();
            $table->longText('document');
            $table->string('mime', 40);
            $table->string('checksum', 64);
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->text('review_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pharmacy_licenses');
        Schema::table('pharmacies', fn (Blueprint $table) => $table->dropColumn('requires_license'));
    }
};
