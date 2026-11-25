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
            $table->string('status')->default('pending')->index();
            $table->timestamp('confirmed_at')->nullable();
            $table->unsignedBigInteger('confirmed_by')->nullable();
            $table->softDeletes();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('suspended_at')->nullable();
            $table->unsignedInteger('session_version')->default(0);
            $table->timestamp('last_active_at')->nullable();
            $table->index(['role', 'last_active_at']);
        });

        Schema::create('pharmacy_memberships', function (Blueprint $table) {
            $table->foreignId('pharmacy_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('role', ['owner', 'pharmacy_staff', 'admin']);
            $table->timestamps();
            $table->primary(['pharmacy_id', 'user_id']);
            $table->index(['user_id', 'pharmacy_id']);
        });

        // Retain the legacy column for rollback. Authorization uses only memberships.
        DB::table('users')
            ->whereNotNull('pharmacy_id')
            ->whereIn('role', ['owner', 'pharmacy_staff', 'admin'])
            ->chunkById(500, function ($users) {
                $timestamp = now();
                DB::table('pharmacy_memberships')->insert($users->map(fn ($user) => [
                    'pharmacy_id' => $user->pharmacy_id,
                    'user_id' => $user->id,
                    'role' => $user->role,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ])->all());
            });
    }

    public function down(): void
    {
        if (DB::table('pharmacy_memberships')->select('user_id')->groupBy('user_id')->havingRaw('COUNT(*) > 1')->exists()
            || DB::table('pharmacy_memberships')->join('users', 'users.id', '=', 'pharmacy_memberships.user_id')
                ->whereColumn('users.role', '!=', 'pharmacy_memberships.role')->exists()
            || DB::table('pharmacies')->where('status', '!=', 'pending')->orWhereNotNull('deleted_at')->exists()
            || DB::table('users')->whereNotNull('suspended_at')->exists()) {
            throw new RuntimeException('The previous schema cannot preserve the current membership, pharmacy or account state.');
        }

        DB::table('users')->whereNotNull('pharmacy_id')->update(['pharmacy_id' => null]);
        DB::table('pharmacy_memberships')->orderBy('user_id')->each(function ($membership) {
            DB::table('users')->where('id', $membership->user_id)->update(['pharmacy_id' => $membership->pharmacy_id]);
        });

        Schema::dropIfExists('pharmacy_memberships');
        Schema::table('pharmacies', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropColumn(['status', 'confirmed_at', 'confirmed_by', 'deleted_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role', 'last_active_at']);
            $table->dropColumn(['suspended_at', 'session_version', 'last_active_at']);
        });
    }
};
