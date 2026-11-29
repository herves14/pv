<?php

namespace Database\Factories;

use App\Models\Filiere;
use App\Models\Specialite;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Specialite> */
class SpecialiteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'filiere_id' => Filiere::factory(),
            'code' => strtoupper(fake()->unique()->lexify('???')),
            'libelle' => fake()->words(3, true),
            'niveau' => 3,
        ];
    }
}
