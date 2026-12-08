<?php

namespace Database\Seeders;

use App\Models\Annonce;
use App\Models\Produit;
use App\Models\Region;
use App\Models\User;
use Illuminate\Database\Seeder;

class AnnonceSeeder extends Seeder
{
    public function run(): void
    {
        $vendeur = User::where('email', 'test@example.com')->first()
            ?? User::factory()->create(['email' => 'test@example.com']);

        $huile = Produit::where('nom', 'Huile d\'olive')->first();
        $dattes = Produit::where('nom', 'Dattes Deglet Nour')->first();
        $ble = Produit::where('nom', 'Blé dur')->first();

        $annonces = [
            [
                'titre' => 'Huile d\'olive extra vierge — vente en gros',
                'description' => 'Huile d\'olive extra vierge de Sfax, acidité inférieure à 0,5 %. Vente en bidons de 5 L et en gros pour les revendeurs.',
                'prix' => 24.00,
                'quantite' => 200,
                'produit_id' => $huile?->id,
                'region_id' => Region::where('slug', 'sfax')->value('id'),
            ],
            [
                'titre' => 'Dattes Deglet Nour, récolte fraîche',
                'description' => 'Dattes Deglet Nour fraîchement récoltées à Gafsa, triées et emballées en cartons de 5 kg. Prix dégressif dès 50 kg.',
                'prix' => 8.00,
                'quantite' => 500,
                'produit_id' => $dattes?->id,
                'region_id' => Region::where('slug', 'gafsa')->value('id'),
            ],
            [
                'titre' => 'Blé dur en sacs de 50 kg',
                'description' => 'Blé dur de Sidi Bouzid, propre et sec, en sacs de 50 kg. Livraison possible dans les gouvernorats voisins.',
                'prix' => 42.00,
                'quantite' => 80,
                'produit_id' => $ble?->id,
                'region_id' => Region::where('slug', 'sidi-bouzid')->value('id'),
            ],
        ];

        foreach ($annonces as $annonce) {
            Annonce::firstOrCreate(
                ['titre' => $annonce['titre']],
                array_merge($annonce, ['user_id' => $vendeur->id, 'actif' => true])
            );
        }

        // Quelques annonces générées pour les listes et les filtres.
        Annonce::factory(6)->create([
            'user_id' => $vendeur->id,
            'produit_id' => Produit::query()->inRandomOrder()->value('id'),
            'region_id' => Region::query()->inRandomOrder()->value('id'),
        ]);
    }
}
