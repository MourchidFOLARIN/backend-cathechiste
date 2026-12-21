<?php

namespace App\Enums;

enum PendingEnrollmentStatus: string
{
    case Pending = 'pending';
    case Applied = 'applied';
}
