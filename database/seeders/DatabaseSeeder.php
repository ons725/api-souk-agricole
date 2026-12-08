<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Compte fixe pour les essais et la connexion à l'API (mot de passe : password).
        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        User::factory(2)->create();

        $this->call([
            RegionSeeder::class,
            ProduitSeeder::class,
            AnnonceSeeder::class,
        ]);
    }
}
