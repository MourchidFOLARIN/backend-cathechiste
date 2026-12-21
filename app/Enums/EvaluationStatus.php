<?php

namespace App\Enums;

enum EvaluationStatus: string
{
    case Planned = 'planned';
    case Cancelled = 'cancelled';
}
