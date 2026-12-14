<?php

namespace App\Support;

use InvalidArgumentException;

class BilingualText
{
    public static function get(mixed $value, ?string $locale = null): string
    {
        if (is_string($value)) {
            return $value;
        }

        if (! is_array($value)) {
            throw new InvalidArgumentException('A translatable value must be a string or an es/en array.');
        }

        $locale ??= app()->getLocale();
        $fallback = config('app.fallback_locale', 'en');

        foreach ([$locale, $fallback, 'es', 'en'] as $candidate) {
            if (isset($value[$candidate]) && is_string($value[$candidate])) {
                return $value[$candidate];
            }
        }

        throw new InvalidArgumentException('A translatable value must contain an es or en string.');
    }

    public static function isBilingual(mixed $value): bool
    {
        return is_array($value)
            && isset($value['es'], $value['en'])
            && is_string($value['es'])
            && is_string($value['en']);
    }
}
