<?php

namespace App\Enums;

enum Decision: string
{
    case Admis = 'admis';
    case Refuse = 'refuse';

    public function label(): string
    {
        return match ($this) {
            self::Admis => 'Admis',
            self::Refuse => 'Refusé',
        };
    }
}
