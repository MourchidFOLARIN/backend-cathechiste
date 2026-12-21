<?php

namespace App\Enums;

enum SessionStatus: string
{
    case Planned = 'planned';
    case Held = 'held';
    case Cancelled = 'cancelled';
}
