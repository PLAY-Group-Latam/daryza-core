<?php

namespace App\Http\Web\Requests\Products;

use App\Models\Products\Brand;
use App\Rules\Web\MediaUpload;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBrandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $brand = $this->route('brand');
        $brandId = $brand instanceof Brand ? $brand->id : $brand;

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('brands', 'name')->ignore($brandId)],
            'slug' => ['required', 'string', 'max:255', Rule::unique('brands', 'slug')->ignore($brandId)],
            'is_active' => ['sometimes', 'boolean'],
            'image' => [
                'nullable',
                'file',
                new MediaUpload(['jpg', 'jpeg', 'png', 'svg', 'webp']), // formato y peso: App\Support\UploadLimits
            ],
        ];
    }

    public function messages(): array
    {
        return [
        ];
    }
}