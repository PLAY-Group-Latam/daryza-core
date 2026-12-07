<?php

namespace App\Http\Web\Requests\Distributors;

use Illuminate\Foundation\Http\FormRequest;
use App\Rules\Web\MediaUpload;
use App\Support\UploadLimits;

class DistributorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

   public function rules(): array
    {
        $rules = [
            'name'      => 'required|string|max:255',
            'region'    => 'required|string|max:100',
            'lat'       => 'required|numeric|between:-90,90',
            'lng'       => 'required|numeric|between:-180,180',
            'ruc'       => 'nullable|string|size:11',
            'address'   => 'nullable|string|max:500',
            'email'     => 'nullable|email|max:255',
            'phone'     => 'nullable|string|max:20',
            'note'      => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ];

        if ($this->isMethod('POST')) {
            $rules['logo_pin'] = ['nullable', 'file', new MediaUpload(['jpg', 'jpeg', 'png', 'svg', 'webp'], UploadLimits::PIN_MAX_KB)];
        } else {
            $rules['logo_pin'] = 'nullable';
        }

        // Espejo de image-specs 'distributor.photo'. En edición puede llegar la URL actual (string).
        $rules['establishment_img'] = $this->hasFile('establishment_img')
            ? ['file', new MediaUpload(['jpg', 'jpeg', 'png', 'webp'])]
            : 'nullable';

        return $rules;
    }

    public function messages(): array
    {
        return [
            'name.required'             => 'El nombre del distribuidor es obligatorio.',
            'region.required'           => 'Debes especificar una región.',
            'lat.required'              => 'La ubicación en el mapa es obligatoria.',
            'ruc.size'                  => 'El RUC debe tener exactamente 11 dígitos.',
            'logo_pin.image'            => 'El logo para el mapa debe ser una imagen.',
            'logo_pin.max'              => 'El logo no debe pesar más de 512 KB.',
            'establishment_img.image'   => 'La foto del establecimiento debe ser una imagen.',
            'establishment_img.max'     => 'La foto del establecimiento no debe pesar más de 2 MB.',
        ];
    }
}