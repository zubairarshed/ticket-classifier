<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum TicketStatus: string
{
    use HasValues;

    case PENDING = 'pending';
    case CLASSIFIED = 'classified';
    case NEEDSREVIEW = 'needs_review';
    case FAILED = 'failed';
}
