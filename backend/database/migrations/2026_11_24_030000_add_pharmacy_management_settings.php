<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pharmacies', function (Blueprint $table) {
            $table->string('city')->nullable();
            $table->string('governorate')->nullable();
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->timestamp('platform_verified_at')->nullable();
            $table->boolean('accepting_requests')->default(false);
            $table->boolean('delivery_enabled')->default(false);
            $table->json('operating_hours')->nullable();
        });

        Schema::create('pharmacy_decisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('event', ['verified', 'suspended', 'reopened', 'identity_changed']);
            $table->text('reason')->nullable();
            $table->timestamps();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE pharmacies ADD CONSTRAINT pharmacies_status_check CHECK (status IN ('pending', 'active', 'suspended'))");
            DB::statement('ALTER TABLE pharmacies ADD CONSTRAINT pharmacies_coordinate_pair_check CHECK (
                (latitude IS NULL AND longitude IS NULL)
                OR (latitude IS NOT NULL AND longitude IS NOT NULL AND latitude BETWEEN -90 AND 90 AND longitude BETWEEN -180 AND 180)
            )');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE pharmacies DROP CONSTRAINT pharmacies_status_check, DROP CONSTRAINT pharmacies_coordinate_pair_check');
        }

        Schema::dropIfExists('pharmacy_decisions');

        Schema::table('pharmacies', function (Blueprint $table) {
            $table->dropColumn(['city', 'governorate', 'latitude', 'longitude', 'platform_verified_at',
                'accepting_requests', 'delivery_enabled', 'operating_hours']);
        });
    }
};
