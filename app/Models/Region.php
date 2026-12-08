<?php

namespace App\Models;

use Database\Factories\RegionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Region extends Model
{
    /** @use HasFactory<RegionFactory> */
    use HasFactory;

    protected $fillable = [
        'nom',
        'slug',
        'description',
    ];

    public function produits(): HasMany
    {
        return $this->hasMany(Produit::class);
    }

    public function annonces(): HasMany
    {
        return $this->hasMany(Annonce::class);
    }

    // Les régions sont adressées par leur slug dans l'API (ex. /api/regions/sidi-bouzid).
    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
