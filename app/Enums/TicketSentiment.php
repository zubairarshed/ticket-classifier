<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum TicketSentiment: string
{
    use HasValues;

    case Positive = 'positive';
    case Neutral = 'neutral';
    case Negative = 'negative';
}
