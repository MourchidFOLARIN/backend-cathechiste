<?php

namespace App\Enums;

enum EnrollmentStatus: string
{
    case Active = 'active';
    case Provisional = 'provisional';
    case Transferred = 'transferred';
    case Withdrawn = 'withdrawn';
    case Completed = 'completed';
}
