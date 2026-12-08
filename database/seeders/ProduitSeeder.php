<?php

namespace Database\Seeders;

use App\Models\Produit;
use App\Models\Region;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProduitSeeder extends Seeder
{
    public function run(): void
    {
        $vendeur = User::where('email', 'test@example.com')->first()
            ?? User::factory()->create(['email' => 'test@example.com']);

        $produits = [
            ['nom' => 'Huile d\'olive', 'description' => 'Huile d\'olive extra vierge, première pression à froid.', 'prix' => 25.00, 'unite' => 'L', 'region' => 'sfax'],
            ['nom' => 'Dattes Deglet Nour', 'description' => 'Dattes Deglet Nour de Gafsa, qualité export.', 'prix' => 8.50, 'unite' => 'kg', 'region' => 'gafsa'],
            ['nom' => 'Blé dur', 'description' => 'Blé dur pour semoule, récolte de la saison.', 'prix' => 45.00, 'unite' => 'sac', 'region' => 'sidi-bouzid'],
            ['nom' => 'Miel de montagne', 'description' => 'Miel pur de thym et de romarin.', 'prix' => 60.00, 'unite' => 'kg', 'region' => 'kairouan'],
            ['nom' => 'Oranges', 'description' => 'Oranges du Cap Bon, calibre moyen.', 'prix' => 3.20, 'unite' => 'kg', 'region' => 'nabeul'],
        ];

        foreach ($produits as $data) {
            $regionSlug = $data['region'];
            unset($data['region']);

            Produit::firstOrCreate(
                ['nom' => $data['nom']],
                array_merge($data, [
                    'user_id' => $vendeur->id,
                    'region_id' => Region::where('slug', $regionSlug)->value('id'),
                ])
            );
        }
    }
}
