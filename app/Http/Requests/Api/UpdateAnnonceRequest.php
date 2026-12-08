<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAnnonceRequest extends FormRequest
{
    public function authorize(): bool
    {
        // 403 avant la validation (422) : seul le vendeur peut modifier son annonce.
        $annonce = $this->route('annonce');

        return $annonce !== null && $this->user()?->can('update', $annonce);
    }

    public function rules(): array
    {
        return [
            'titre' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'min:20'],
            'prix' => ['required', 'numeric', 'min:0'],
            'quantite' => ['required', 'integer', 'min:0'],
            'actif' => ['sometimes', 'boolean'],
            'produit_id' => ['nullable', 'integer', 'exists:produits,id'],
            'region_id' => ['required', 'integer', 'exists:regions,id'],
        ];
    }
}
