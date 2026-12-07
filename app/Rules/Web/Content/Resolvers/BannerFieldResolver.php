<?php

namespace App\Rules\Web\Content\Resolvers;
use Illuminate\Support\Facades\Log;

use Illuminate\Http\UploadedFile;

class BannerFieldResolver
{
    public function matches(string $key): bool
    {

        Log::info("BannerFieldResolver::matches", ['key' => $key, 'result' => $key === 'banner']);
        return $key === 'banner';
    }

    public function resolve(string $key, mixed $value): array

    {
        Log::info("BannerFieldResolver::resolve called", ['key' => $key, 'value_keys' => is_array($value) ? array_keys($value) : $value]);
        $rules = [];

        if (!is_array($value)) return $rules;

        $rules["{$key}.type"] = ['required', 'in:image,url'];

        // Si es archivo, formato y peso los valida ContentImageProfiles; aquí solo el caso URL/string.
        foreach (['src_desktop', 'src_mobile'] as $field) {
            if (! ($value[$field] ?? null) instanceof UploadedFile) {
                $rules["{$key}.{$field}"] = ['nullable', 'string'];
            }
        }

        $rules["{$key}.link_url"] = ['nullable', 'string', 'url:http,https'];

        return $rules;
    }
}