<?php

declare(strict_types=1);

namespace Modules\Ticketing\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Ticketing\Application\Actions\CreateTicketAction;
use Modules\Ticketing\Domain\Contracts\TicketRepositoryInterface;
use Modules\Ticketing\Domain\Enums\TicketStatus;
use Modules\Ticketing\Http\Requests\StoreTicketRequest;
use Modules\Ticketing\Http\Resources\TicketResource;
use Modules\Ticketing\Models\Ticket;

final class TicketController extends Controller
{
    public function __construct(
        private readonly TicketRepositoryInterface $tickets,
        private readonly CreateTicketAction $createTicket,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $status = TicketStatus::tryFrom((string) $request->query('status'));
        $tickets = $this->tickets->paginateForUser($request->user()->id, $status, 15);
        $tickets->load('currentStep', 'rejectedAtStep', 'mediaFiles');

        return TicketResource::collection($tickets);
    }

    public function store(StoreTicketRequest $request): TicketResource
    {
        $ticket = $this->createTicket->handle($request->user(), $request->toDto());
        $ticket->load('mediaFiles');

        return TicketResource::make($ticket);
    }

    public function show(Request $request, Ticket $ticket): TicketResource
    {
        abort_unless($request->user()->can('view', $ticket), 403);

        $ticket->load('currentStep', 'rejectedAtStep', 'user', 'logs.actor', 'logs.approvalStep', 'mediaFiles');

        return TicketResource::make($ticket);
    }
}
