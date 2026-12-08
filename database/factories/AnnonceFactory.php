<?php

namespace Database\Factories;

use App\Models\Annonce;
use App\Models\Produit;
use App\Models\Region;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Annonce>
 */
class AnnonceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'produit_id' => Produit::factory(),
            'region_id' => Region::factory(),
            'titre' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'prix' => fake()->randomFloat(2, 1, 1000),
            'quantite' => fake()->numberBetween(1, 100),
            'actif' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'actif' => false,
        ]);
    }
}
