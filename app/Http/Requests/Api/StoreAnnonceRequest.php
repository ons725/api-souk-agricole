<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class StoreAnnonceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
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
