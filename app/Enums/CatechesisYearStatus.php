<?php

namespace App\Enums;

enum CatechesisYearStatus: string
{
    case Preparee = 'preparee';
    case Ouverte = 'ouverte';
    case EnDeliberation = 'en_deliberation';
    case Cloturee = 'cloturee';

    public function isWritable(): bool
    {
        return $this !== self::Cloturee;
    }

    public function allowsEnrollment(): bool
    {
        return $this === self::Ouverte;
    }

    public function settingsAreFrozen(): bool
    {
        return $this !== self::Preparee;
    }
}
