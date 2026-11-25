<?php

namespace Database\Factories;

use App\Models\Pharmacy;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Pharmacy> */
class PharmacyFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->company(), 'address' => fake()->streetAddress()];
    }
}
