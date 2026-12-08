<?php

namespace Database\Seeders;

use App\Models\Region;
use Illuminate\Database\Seeder;

class RegionSeeder extends Seeder
{
    public function run(): void
    {
        $regions = [
            ['nom' => 'Tunis', 'slug' => 'tunis', 'description' => 'Capitale et grand marché de consommation.'],
            ['nom' => 'Sfax', 'slug' => 'sfax', 'description' => 'Huile d\'olive et produits de la mer.'],
            ['nom' => 'Sidi Bouzid', 'slug' => 'sidi-bouzid', 'description' => 'Céréales, légumes et élevage.'],
            ['nom' => 'Kairouan', 'slug' => 'kairouan', 'description' => 'Miel, dattes et produits artisanaux.'],
            ['nom' => 'Gafsa', 'slug' => 'gafsa', 'description' => 'Dattes Deglet Nour du Sud-Ouest.'],
            ['nom' => 'Nabeul', 'slug' => 'nabeul', 'description' => 'Agrumes et primeurs du Cap Bon.'],
            ['nom' => 'Bizerte', 'slug' => 'bizerte', 'description' => 'Produits de la mer et céréales.'],
            ['nom' => 'Médenine', 'slug' => 'medenine', 'description' => 'Huile d\'olive et dattes du Sud.'],
        ];

        foreach ($regions as $region) {
            Region::firstOrCreate(['slug' => $region['slug']], $region);
        }
    }
}
