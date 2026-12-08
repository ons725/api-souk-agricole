<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRegionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $region = $this->route('region');

        return [
            'nom' => ['required', 'string', 'max:100', Rule::unique('regions', 'nom')->ignore($region?->id)],
            'slug' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('regions', 'slug')->ignore($region?->id)],
            'description' => ['nullable', 'string'],
        ];
    }
}
