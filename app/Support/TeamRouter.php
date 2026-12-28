<?php

// app/Support/TeamRouter.php
namespace App\Support;

use App\Enums\TicketCategory;
use App\Enums\TicketPriority;

final class TeamRouter
{
    public static function for(TicketCategory $category, TicketPriority $priority): string
    {
        // A compromised account is a security issue, whatever else it is
        if ($category === TicketCategory::Account && $priority === TicketPriority::Urgent) {
            return 'security';
        }

        return match ($category) {
            TicketCategory::Billing, TicketCategory::Refund => 'finance',
            TicketCategory::Shipping => 'logistics',
            TicketCategory::Technical => 'engineering',
            TicketCategory::Account, TicketCategory::General => 'customer-success',
        };
    }
}