<?php

namespace Database\Factories;

use App\Models\Classe;
use App\Models\Filiere;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Classe> */
class ClasseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'filiere_id' => Filiere::factory(),
            'niveau' => 1,
            'specialite_id' => null,
            'groupe' => strtoupper(fake()->unique()->lexify('??')),
        ];
    }
}
