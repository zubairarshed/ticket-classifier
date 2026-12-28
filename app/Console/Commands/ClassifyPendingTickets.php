<?php

namespace App\Console\Commands;

use App\Enums\TicketStatus;
use App\Jobs\ClassifyTicket;
use App\Models\Ticket;
use Illuminate\Console\Command;

class ClassifyPendingTickets extends Command
{
    protected $signature = 'tickets:classify {--failed : Also retry tickets that failed}';

    protected $description = 'Queue AI classification for pending (and optionally failed) tickets';
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $statuses = [TicketStatus::Pending];

        if ($this->option('failed')) {
            $statuses[] = TicketStatus::Failed;
        }

        $count = 0;

        Ticket::whereIn('status', $statuses)
            ->lazyById()
            ->each(function (Ticket $ticket) use (&$count) {
                ClassifyTicket::dispatch($ticket);
                $count++;
            });

        $this->info("Queued {$count} ticket(s) for classification.");

        return self::SUCCESS;
    }
}
