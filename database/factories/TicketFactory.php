<?php

namespace Database\Factories;

use App\Models\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;
use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketSentiment;
use App\Enums\TicketStatus;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_email' => fake()->safeEmail(),
            'subject' => fake()->sentence(5),
            'body' => fake()->paragraph(),
            'status' => TicketStatus::PENDING,
        ];
    }


    public function classified(): static
    {
        return $this->state(fn () => [
            'status' => TicketStatus::CLASSIFIED,
            'category' => fake()->randomElement(TicketCategory::cases()),
            'priority' => fake()->randomElement(TicketPriority::cases()),
            'sentiment' => fake()->randomElement(TicketSentiment::cases()),
            'ai_confidence' => fake()->numberBetween(60, 99),
            'ai_summary' => fake()->sentence(),
            'classified_at' => now(),
        ]);
    }
}
