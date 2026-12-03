<?php

namespace App\Enums;

enum LessonRequestStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Cancelled = 'cancelled';
}
