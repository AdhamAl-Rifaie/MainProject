<?php

namespace Database\Seeders;

use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class LocalPharmacyAccountsSeeder extends Seeder
{
    private const MEMBERSHIP_ROLES = [
        'owner' => User::ROLE_OWNER,
        'admin' => User::ROLE_ADMIN,
        'staff' => User::ROLE_STAFF,
    ];

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Demo pharmacy accounts are only available in local and test environments.');
        }

        DB::transaction(function (): void {
            foreach (LocalMarketplaceDemoSeeder::BRANCH_NAMES as $branch => $name) {
                $pharmacy = Pharmacy::where('name', $name)->sole();

                foreach (self::MEMBERSHIP_ROLES as $label => $membershipRole) {
                    $this->createAccount($pharmacy, $branch, $label, $membershipRole);
                }
            }
        });
    }

    private function createAccount(Pharmacy $pharmacy, string $branch, string $label, string $membershipRole): void
    {
        $email = "$branch.$label@example.test";
        $name = sprintf('Demo %s %s', ucfirst($branch), ucfirst($label));
        $password = sprintf('Demo-%s-%s-26!', ucfirst($branch), ucfirst($label));
        $accountRole = $membershipRole === User::ROLE_OWNER ? User::ROLE_OWNER : User::ROLE_STAFF;
        $user = User::firstOrNew(['email' => $email]);

        if ($user->exists) {
            $memberships = $user->pharmacies()->withTrashed()->limit(2)->get();
            $assigned = $memberships->first();
            if ($user->name !== $name || $user->role !== $accountRole || $user->suspended_at !== null
                || ! Hash::check($password, $user->password) || $memberships->count() !== 1
                || ! $assigned->is($pharmacy) || $assigned->pivot->role !== $membershipRole) {
                throw new RuntimeException("Demo address $email belongs to a different or changed account.");
            }

            return;
        }

        $user->forceFill([
            'name' => $name,
            'password' => $password,
            'role' => $accountRole,
            'email_verified_at' => now(),
        ])->save();
        $user->pharmacies()->attach($pharmacy, ['role' => $membershipRole]);
    }
}
