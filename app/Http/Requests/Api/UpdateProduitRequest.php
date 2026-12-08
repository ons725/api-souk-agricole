<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProduitRequest extends FormRequest
{
    public function authorize(): bool
    {
        // 403 avant la validation (422) : seul le propriétaire peut modifier.
        $produit = $this->route('produit');

        return $produit !== null && $this->user()?->can('update', $produit);
    }

    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'prix' => ['required', 'numeric', 'min:0'],
            'unite' => ['required', 'string', 'max:20'],
            'region_id' => ['nullable', 'integer', 'exists:regions,id'],
        ];
    }
}
