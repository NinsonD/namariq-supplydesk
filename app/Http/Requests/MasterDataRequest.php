<?php

namespace App\Http\Requests;

use App\Models\Material;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MasterDataRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => strtoupper($this->input('code'))]);
        }
    }

    public function rules(): array
    {
        $table = $this->route('kind');
        $id = (int) $this->route('id');
        $common = [
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
        ];
        $code = ['required', 'string', 'max:24', 'regex:/^[A-Z0-9_-]+$/D', Rule::unique($table, 'code')->ignore($id ?: null)];
        $catalogue = [
            'description' => ['nullable', 'string', 'max:3000'],
            'display_order' => ['required', 'integer', 'between:0,1000000'],
        ];

        return match ($table) {
            'branches' => [
                'code' => $code,
                'legal_entity' => ['nullable', 'string', 'max:255'],
                'email' => ['nullable', 'email', 'max:255'],
                'contact_person' => ['nullable', 'string', 'max:255'],
                'contact_number' => ['nullable', 'string', 'max:40'],
                'delivery_address' => ['nullable', 'string', 'max:3000'],
            ],
            'materials' => $catalogue + [
                'code' => $code,
                'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
                'unit' => ['required', Rule::in(Material::UNITS)],
                'max_quantity' => ['nullable', 'integer', 'between:1,1000000'],
                'image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048', 'dimensions:max_width=3000,max_height=3000'],
            ],
            'categories' => ['name' => [...$common['name'], Rule::unique('categories')->ignore($id ?: null)]] + $catalogue,
        } + $common;
    }
}
