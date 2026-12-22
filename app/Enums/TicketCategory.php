<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum TicketCategory: string
{
    use HasValues;

    case Billing = 'billing';
    case Shipping = 'shipping';
    case Technical = 'technical';
    case Account = 'account';
    case Refund = 'refund';
    case General = 'general';
}
