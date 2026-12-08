<?php

namespace App\Models;

use Database\Factories\AnnonceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Annonce extends Model
{
    /** @use HasFactory<AnnonceFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'produit_id',
        'region_id',
        'titre',
        'description',
        'prix',
        'quantite',
        'actif',
    ];

    protected function casts(): array
    {
        return [
            'prix' => 'decimal:2',
            'actif' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function produit(): BelongsTo
    {
        return $this->belongsTo(Produit::class);
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('actif', true);
    }
}
