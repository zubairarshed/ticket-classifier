<?php

// app/Data/TicketClassification.php
namespace App\Data;

use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketSentiment;
use App\Exceptions\InvalidClassificationException;
use ArrayAccess;
use Illuminate\Support\Str;

final readonly class TicketClassification
{
    public function __construct(
        public TicketCategory $category,
        public TicketPriority $priority,
        public TicketSentiment $sentiment,
        public int $confidence,
        public string $summary,
        public string $reason,
    ) {}

    public static function fromResponse(array|ArrayAccess $data): self
    {
        $category  = TicketCategory::tryFrom((string) ($data['category'] ?? ''));
        $priority  = TicketPriority::tryFrom((string) ($data['priority'] ?? ''));
        $sentiment = TicketSentiment::tryFrom((string) ($data['sentiment'] ?? ''));

        if (! $category || ! $priority || ! $sentiment) {
            throw new InvalidClassificationException(sprintf(
                'Invalid AI output: category=%s, priority=%s, sentiment=%s',
                $data['category'] ?? 'null', $data['priority'] ?? 'null', $data['sentiment'] ?? 'null',
            ));
        }

        return new self(
            category: $category,
            priority: $priority,
            sentiment: $sentiment,
            confidence: max(0, min(100, (int) ($data['confidence'] ?? 0))), // clamp 0–100
            summary: Str::limit(trim((string) ($data['summary'] ?? '')), 250),
            reason: trim((string) ($data['reason'] ?? '')),
        );
    }

    public function needsReview(): bool
    {
        return $this->confidence < 60;
    }
}