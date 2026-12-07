<?php

namespace App\Http\Web\Requests\Content;

use App\Rules\Security\SafeUrlsInArray;
use App\Rules\Web\Content\ContentRule;
use Illuminate\Foundation\Http\FormRequest;

class ContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [

            'content' => ['required', 'array', new ContentRule($this->route('type')), new SafeUrlsInArray],
        ];
    }

    public function attributes(): array
    {
        return [
            'content' => 'contenido de la sección',
        ];
    }
}
