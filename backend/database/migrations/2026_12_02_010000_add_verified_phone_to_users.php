<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('verified_phone', 16)->nullable()->unique();
            $table->string('pending_phone', 16)->nullable();
            $table->string('phone_verification_sid', 34)->nullable();
            $table->timestamp('phone_verification_expires_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['verified_phone']);
            $table->dropColumn(['verified_phone', 'pending_phone', 'phone_verification_sid', 'phone_verification_expires_at']);
        });
    }
};
