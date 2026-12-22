<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketSentiment;
use App\Enums\TicketStatus;

class Ticket extends Model
{
    /** @use HasFactory<\Database\Factories\TicketFactory> */
    use HasFactory;

    protected $fillable = [
        'customer_email', 'subject', 'body',
        'status', 'category', 'priority', 'sentiment',
        'ai_confidence', 'ai_summary', 'assigned_team', 'error',
        'manually_corrected', 'classified_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'category' => TicketCategory::class,
            'priority' => TicketPriority::class,
            'sentiment' => TicketSentiment::class,
            'manually_corrected' => 'boolean',
            'classified_at' => 'datetime',
        ];
    }
}
