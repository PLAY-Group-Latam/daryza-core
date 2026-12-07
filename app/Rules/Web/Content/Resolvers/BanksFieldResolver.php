<?php

namespace App\Rules\Web\Content\Resolvers;
use Illuminate\Support\Facades\Log;

class BanksFieldResolver
{
    public function matches(string $key): bool

    {
        Log::info("BankFieldResolver::matches", ['key' => $key]);
        return $key === 'banks';
    }

   public function resolve(string $key, mixed $value): array
{
    $rules = [];

    if (!is_array($value)) return $rules;

    foreach ($value as $index => $item) {
        $rules["{$key}.{$index}.id"] = ['required'];

  
        // Archivo: lo valida ContentImageProfiles. Aquí solo el caso URL/string.
        if (! (($item['image'] ?? null) instanceof \Illuminate\Http\UploadedFile)) {
            $rules["{$key}.{$index}.image"] = ['nullable', 'string'];
        }
    }

    return $rules;
}
}