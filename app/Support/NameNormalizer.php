<?php

namespace App\Support;

use Illuminate\Support\Str;

class NameNormalizer
{
    public static function normalize(?string $value): string
    {
        $value = Str::of((string) $value)
            ->ascii()
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', ' ')
            ->trim()
            ->replaceMatches('/\s+/', ' ')
            ->toString();

        return $value;
    }
}
