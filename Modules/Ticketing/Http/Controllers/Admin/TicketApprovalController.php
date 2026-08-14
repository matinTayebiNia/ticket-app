<?php

declare(strict_types=1);

namespace Modules\Ticketing\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Ticketing\Application\Actions\ApproveTicketAction;
use Modules\Ticketing\Application\Actions\BulkApproveTicketsAction;
use Modules\Ticketing\Application\Actions\RejectTicketAction;
use Modules\Ticketing\Domain\Contracts\TicketRepositoryInterface;
use Modules\Ticketing\Domain\Enums\TicketStatus;
use Modules\Ticketing\Domain\Enums\UserRole;
use Modules\Ticketing\Http\Requests\ApproveTicketRequest;
use Modules\Ticketing\Http\Requests\BulkApproveRequest;
use Modules\Ticketing\Http\Requests\RejectTicketRequest;
use Modules\Ticketing\Http\Resources\TicketResource;
use Modules\Ticketing\Models\ApprovalStep;
use Modules\Ticketing\Models\Ticket;

final class TicketApprovalController extends Controller
{
    public function __construct(
        private readonly TicketRepositoryInterface $tickets,
        private readonly ApproveTicketAction $approveTicket,
        private readonly RejectTicketAction $rejectTicket,
        private readonly BulkApproveTicketsAction $bulkApprove,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $stepOrder = $this->stepOrderForRole($request->user()->role);
        $status = TicketStatus::tryFrom((string) $request->query('status'));
        $tickets = $this->tickets->paginateForStep($stepOrder, $status, 15);
        $tickets->load('currentStep', 'user', 'mediaFiles');

        return TicketResource::collection($tickets);
    }

    public function approve(ApproveTicketRequest $request, Ticket $ticket): TicketResource
    {
        $ticket = $this->approveTicket->handle($ticket->id, $request->user());
        $ticket->load('mediaFiles');

        return TicketResource::make($ticket);
    }

    public function reject(RejectTicketRequest $request, Ticket $ticket): TicketResource
    {
        $ticket = $this->rejectTicket->handle($ticket->id, $request->user(), $request->toDto());
        $ticket->load('mediaFiles');

        return TicketResource::make($ticket);
    }

    public function bulkApprove(BulkApproveRequest $request): JsonResponse
    {
        $result = $this->bulkApprove->handle($request->ticketIds(), $request->user());

        return response()->json([
            'approved_ticket_ids' => $result->approvedTicketIds,
            'skipped_ticket_ids' => $result->skippedTicketIds,
        ]);
    }

    private function stepOrderForRole(UserRole $role): int
    {
        return (int) ApprovalStep::query()->where('required_role', $role)->value('order');
    }
}
