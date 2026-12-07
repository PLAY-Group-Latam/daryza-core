<?php

namespace App\Http\Web\Requests\Content;

use Illuminate\Foundation\Http\FormRequest;
use App\Rules\Web\Content\ContentRule;
use App\Rules\Security\SafeUrlsInArray;

class ContentRequest extends FormRequest
{
    public function authorize(): bool 
    { 
        return true; 
    }

    public function rules(): array
    {
        return [
         
<<<<<<< Updated upstream
            'content' => ['required', 'array', new ContentRule($this->route('type'))],
=======
            'content' => ['required', 'array', new ContentRule, new SafeUrlsInArray],
>>>>>>> Stashed changes
        ];
    }

    public function attributes(): array
    {
        return [
            'content' => 'contenido de la sección',
        ];
    }
}