<?php

namespace App\Enums;

enum ExcusedAbsenceRule: string
{
    case Excluded = 'excluded';
    case Present = 'present';
    case Absent = 'absent';
}
