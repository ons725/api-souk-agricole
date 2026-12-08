<?php

namespace Database\Factories;

use App\Models\Produit;
use App\Models\Region;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Produit>
 */
class ProduitFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'region_id' => Region::factory(),
            'nom' => fake()->unique()->words(2, true),
            'description' => fake()->sentence(),
            'prix' => fake()->randomFloat(2, 1, 500),
            'unite' => fake()->randomElement(['kg', 'L', 'pièce', 'sac', 'botte']),
        ];
    }
}
