<?php

namespace Database\Seeders;

use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class PharmacyStaffSeeder extends Seeder
{
    public function run(): void
    {
        $name = config('seeding.pharmacy_staff.name');
        $email = config('seeding.pharmacy_staff.email');
        $password = config('seeding.pharmacy_staff.password');

        if (! is_string($email) || $email === '' || ! is_string($password) || $password === '') {
            throw new RuntimeException('Set SEED_PHARMACY_STAFF_EMAIL and SEED_PHARMACY_STAFF_PASSWORD before seeding pharmacy staff.');
        }

        $pharmacy = Pharmacy::where(
            'email',
            'elEzaby@example.com'
        )->firstOrFail();

        User::updateOrCreate(['email' => $email], [
            'name' => $name,
            'password' => Hash::make($password),
            'role' => 'pharmacy_staff',
            'pharmacy_id' => $pharmacy->id,
        ]);
    }
}
