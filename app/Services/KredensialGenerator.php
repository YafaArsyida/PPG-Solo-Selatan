<?php

namespace App\Services;

use Illuminate\Support\Str;

class KredensialGenerator
{
    public function password(int $length = 10): string
    {
        return Str::password($length, true, true, false, false);
    }
}
