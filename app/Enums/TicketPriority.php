<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum TicketPriority: string
{
    use HasValues;

    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
    case Urgent = 'urgent';
}
