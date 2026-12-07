<?php

namespace App\Http\Web\Requests\Seo;

use Illuminate\Foundation\Http\FormRequest;
use App\Rules\Web\MediaUpload;

class UpdateSeoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Cambiar si tienes lógica de roles
    }

    public function rules(): array
    {
        return [
            'meta_title'       => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:160'],
            'meta_keywords'    => ['nullable', 'string', 'max:255'],
            
            // Open Graph (Facebook/LinkedIn)
            'og_title'         => ['nullable', 'string', 'max:70'],
            'og_description'   => ['nullable', 'string', 'max:160'],
            'og_type'          => ['nullable', 'string', 'in:website,article,product'],
            
            // Imagen para SEO (GCS)
            'og_image'         => [
                'nullable',
                new MediaUpload(['jpg', 'jpeg', 'png', 'webp']), // solo valida archivos nuevos
            ],

            // Robots / Indexación
            'noindex'          => ['nullable', 'boolean'],
            'nofollow'         => ['nullable', 'boolean'],
            'canonical_url'    => ['nullable', 'url'],
        ];
    }

    public function messages(): array
    {
        return [
            'meta_title.max' => 'El título meta no debe pasar de 70 caracteres.',
            'meta_description.max' => 'La descripción meta no debe pasar de 160 caracteres.',
        ];
    }
}