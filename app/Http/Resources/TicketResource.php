<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'customer_email' => $this->customer_email,
            'subject' => $this->subject,
            'body' => $this->body,
            'status' => $this->status->value,
            'category' => $this->category?->value,
            'priority' => $this->priority?->value,
            'sentiment' => $this->sentiment?->value,
            'ai_confidence' => $this->ai_confidence,
            'ai_summary' => $this->ai_summary,
            'assigned_team' => $this->assigned_team,
            'error' => $this->error,
            'manually_corrected' => $this->manually_corrected,
            'classified_at' => $this->classified_at?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
