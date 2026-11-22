<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Pharmacy;

class PharmacySeeder extends Seeder
{
    public function run(): void
    {
        Pharmacy::create([
            'name' => 'El Ezaby Pharmacy',
            'address' => 'Cairo, Egypt',
            'phone' => '01012345678',
            'email' => 'elEzaby@example.com',
        ]);
    }
}
