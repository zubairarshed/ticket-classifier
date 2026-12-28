<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum TicketStatus: string
{
    use HasValues;

    case Pending = 'pending';
    case Classified = 'classified';
    case NeedsReview = 'needs_review';
    case Failed = 'failed';
}
