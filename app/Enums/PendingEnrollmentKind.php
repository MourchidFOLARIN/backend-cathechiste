<?php

namespace App\Enums;

enum PendingEnrollmentKind: string
{
    case Promotion = 'promotion';
    case Repeat = 'repeat';
}
