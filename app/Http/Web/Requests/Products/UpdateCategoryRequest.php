<?php

namespace App\Http\Web\Requests\Products;

use App\Models\Products\ProductCategory;
use App\Rules\Web\MediaUpload;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $category = $this->route('category');
        // Extraemos el ID ya sea que venga el objeto o el ULID
        $categoryId = $category instanceof ProductCategory ? $category->id : $category;

        return [
            'name'      => ['required', 'string', 'max:255'],
            'slug'      => [
                'required',
                'string',
                'max:255',
                Rule::unique('product_categories', 'slug')->ignore($categoryId)
            ],
            'parent_id' => [
                'nullable',
                'string',
                'exists:product_categories,id',
                Rule::notIn([$categoryId])
            ],
            'order'     => ['nullable', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
            'image'     => [
                'nullable',
                // Si es un archivo, aplicamos reglas de imagen. Si es string (URL), solo validamos que sea string.
                $this->hasFile('image') ? 'file' : 'string',
                new MediaUpload(['jpg', 'jpeg', 'png', 'webp']),
            ],
        ];
    }



    public function messages(): array
    {
        return [
            'name.required'    => 'El nombre es obligatorio.',
            'slug.unique'      => 'Este slug ya está en uso.',
            'parent_id.not_in' => 'La categoría no puede ser su propio padre.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $category = $this->route('category');
            $categoryModel = $category instanceof ProductCategory
                ? $category
                : ProductCategory::query()->find($category);

            if (!$categoryModel) {
                return;
            }

            $newParentId = $this->input('parent_id');
            $isMovingUnderParent = !empty($newParentId)
                && (string) $newParentId !== (string) $categoryModel->parent_id;

            // Regla de negocio: solo se permiten 2 niveles.
            // Si esta categoría tiene hijas, no se puede mover como subcategoría.
            if ($isMovingUnderParent && $categoryModel->children()->exists()) {
                $validator->errors()->add(
                    'parent_id',
                    'No puedes mover una categoría padre con subcategorías. Reubica o elimina sus subcategorías primero.'
                );
            }
        });
    }
}
