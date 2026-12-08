<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class IndexAnnonceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'region' => ['nullable', 'string', 'exists:regions,slug'],
            'produit' => ['nullable', 'integer', 'exists:produits,id'],
            'search' => ['nullable', 'string', 'max:100'],
        ];
    }
}
