<?php

// app/Jobs/ClassifyTicket.php
namespace App\Jobs;

use App\Ai\Agents\TicketClassifier;
use App\Data\TicketClassification;
use App\Enums\TicketStatus;
use App\Exceptions\InvalidClassificationException;
use App\Models\Ticket;
use App\Support\TeamRouter;
use DateTimeInterface;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\RateLimited;
use Throwable;

class ClassifyTicket implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $maxExceptions = 3;          // real errors allowed before giving up
    public array $backoff = [10, 60, 180];  // seconds to wait between those retries

    public function __construct(public Ticket $ticket) {}

    // Don't queue the same ticket twice at once
    public function uniqueId(): string
    {
        return (string) $this->ticket->id;
    }

    // Keep retrying (e.g. while rate-limited) for up to 30 minutes
    public function retryUntil(): DateTimeInterface
    {
        return now()->addMinutes(30);
    }

    public function middleware(): array
    {
        return [new RateLimited('ai-classification')];
    }

    public function handle(): void
    {
        // Idempotency: only classify tickets that still need it
        if (! in_array($this->ticket->status, [TicketStatus::Pending, TicketStatus::Failed], true)
            || $this->ticket->manually_corrected) {
            return;
        }

        $response = (new TicketClassifier)->prompt(
            TicketClassifier::promptFor($this->ticket)
        );

        try {
            $result = TicketClassification::fromResponse($response);
        } catch (InvalidClassificationException $e) {
            // Retrying at temperature 0 would likely give the same answer: send to a human
            $this->ticket->update([
                'status' => TicketStatus::NeedsReview,
                'error' => $e->getMessage(),
            ]);

            return;
        }

        $this->ticket->update([
            'category' => $result->category,
            'priority' => $result->priority,
            'sentiment' => $result->sentiment,
            'ai_confidence' => $result->confidence,
            'ai_summary' => $result->summary,
            'assigned_team' => TeamRouter::for($result->category, $result->priority),
            'status' => $result->needsReview() ? TicketStatus::NeedsReview : TicketStatus::Classified,
            'classified_at' => now(),
            'error' => null,
        ]);
    }

    public function failed(?Throwable $e): void
    {
        $this->ticket->update([
            'status' => TicketStatus::Failed,
            'error' => $e?->getMessage(),
        ]);
    }
}