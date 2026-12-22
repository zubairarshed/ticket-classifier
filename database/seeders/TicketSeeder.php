<?php

namespace Database\Seeders;

use App\Models\Ticket;
use Illuminate\Database\Seeder;

class TicketSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tickets = require database_path('data/tickets.php');

        foreach ($tickets as $ticket) {
            Ticket::create([
                'customer_email' => fake()->safeEmail(),
                'subject' => $ticket['subject'],
                'body' => $ticket['body'],
            ]);
        }
    }
}
