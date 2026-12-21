<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Present = 'present';
    case Absent = 'absent';
    case Excused = 'excused';

    public function countsAsPresent(): bool
    {
        return $this === self::Present;
    }
}
