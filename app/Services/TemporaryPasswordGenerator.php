<?php

namespace App\Services;

use Illuminate\Support\Str;

class TemporaryPasswordGenerator
{
    public function generate(int $length = 10): string
    {
        return Str::password($length, symbols: false);
    }
}
