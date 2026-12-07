<?php

namespace App\Http\Web\Requests\Products;

use Illuminate\Foundation\Http\FormRequest;
use App\Rules\Web\MediaUpload;

class StoreBrandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'unique:brands,name'],
            'slug' => ['required', 'string', 'max:255', 'unique:brands,slug'],
            'is_active' => ['sometimes', 'boolean'],
            'image' => [
    'nullable',
    'file',
    new MediaUpload(['jpg', 'jpeg', 'png', 'svg', 'webp']),
],
        ];
    }

   public function messages(): array
{
    return [
    ];
}
}