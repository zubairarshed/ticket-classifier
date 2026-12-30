<?php

// app/Http/Controllers/TicketController.php
namespace App\Http\Controllers;

use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Http\Requests\CorrectTicketRequest;
use App\Http\Requests\StoreTicketRequest;
use App\Http\Resources\TicketResource;
use App\Jobs\ClassifyTicket;
use App\Models\Ticket;
use App\Support\TeamRouter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TicketController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['status', 'category', 'priority']);

        return Inertia::render('tickets/Index', [
            'tickets' => fn () => TicketResource::collection(
                Ticket::query()
                    ->when(TicketStatus::tryFrom($filters['status'] ?? ''), fn ($q, $status) => $q->where('status', $status))
                    ->when(TicketCategory::tryFrom($filters['category'] ?? ''), fn ($q, $category) => $q->where('category', $category))
                    ->when(TicketPriority::tryFrom($filters['priority'] ?? ''), fn ($q, $priority) => $q->where('priority', $priority))
                    ->latest()
                    ->paginate(15)
                    ->withQueryString()
            ),
            'counts' => fn () => Ticket::query()->toBase()
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
            'filters' => $filters,
            'options' => [
                'statuses' => TicketStatus::values(),
                'categories' => TicketCategory::values(),
                'priorities' => TicketPriority::values(),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('tickets/Create');
    }

    public function store(StoreTicketRequest $request): RedirectResponse
    {
        $ticket = Ticket::create([
            ...$request->validated(),
            'status' => TicketStatus::Pending,
        ]);

        ClassifyTicket::dispatch($ticket);

        return to_route('tickets.index')->with('success', 'Ticket submitted. Its status will update below.');
    }

    public function correct(CorrectTicketRequest $request, Ticket $ticket): RedirectResponse
    {
        $category = $request->enum('category', TicketCategory::class);
        $priority = $request->enum('priority', TicketPriority::class);

        $ticket->update([
            'category' => $category,
            'priority' => $priority,
            'assigned_team' => TeamRouter::for($category, $priority),
            'status' => TicketStatus::Classified,
            'manually_corrected' => true,
            'error' => null,
        ]);

        return back()->with('success', 'Classification corrected.');
    }

    public function retry(Ticket $ticket): RedirectResponse
    {
        abort_if(
            $ticket->manually_corrected
                || ! in_array($ticket->status, [TicketStatus::Failed, TicketStatus::NeedsReview], true),
            422,
            'Only failed or needs-review tickets can be retried.',
        );

        $ticket->update(['status' => TicketStatus::Pending, 'error' => null]);

        ClassifyTicket::dispatch($ticket);

        return back()->with('success', 'Ticket queued for classification again.');
    }
}