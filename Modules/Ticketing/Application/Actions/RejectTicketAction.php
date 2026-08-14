<?php

declare(strict_types=1);

namespace Modules\Ticketing\Application\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Ticketing\Application\DTOs\ApprovalDecisionData;
use Modules\Ticketing\Domain\Contracts\TicketRepositoryInterface;
use Modules\Ticketing\Domain\Enums\TicketLogAction;
use Modules\Ticketing\Domain\Enums\TicketStatus;
use Modules\Ticketing\Domain\Events\TicketRejected;
use Modules\Ticketing\Domain\Exceptions\InvalidTicketTransition;
use Modules\Ticketing\Domain\Exceptions\StepNotAssignableToActor;
use Modules\Ticketing\Domain\StateMachine\ApprovalChain;
use Modules\Ticketing\Domain\StateMachine\TicketStateMachine;
use Modules\Ticketing\Models\Ticket;
use Modules\Ticketing\Models\TicketLog;

final class RejectTicketAction
{
    public function __construct(
        private readonly TicketRepositoryInterface $tickets,
        private readonly ApprovalChain $chain,
        private readonly TicketStateMachine $stateMachine,
    ) {}

    /**
     * @throws StepNotAssignableToActor
     */
    public function handle(int $ticketId, User $actor, ApprovalDecisionData $data): Ticket
    {
        [$ticket, $step] = DB::transaction(function () use ($ticketId, $actor, $data) {
            $ticket = $this->tickets->lockForUpdate($ticketId);
            $step = $this->chain->currentStep($ticket);

            if ($step === null) {
                throw InvalidTicketTransition::fromTo($ticket->status, TicketStatus::Rejected);
            }

            $this->chain->assertAssignable($step, $actor->role);

            $fromStatus = $ticket->status;
            $ticket->rejected_at_step_id = $step->id;
            $this->stateMachine->transition($ticket, TicketStatus::Rejected);

            TicketLog::query()->create([
                'ticket_id' => $ticket->id,
                'sequence' => TicketLog::nextSequenceFor($ticket->id),
                'action' => TicketLogAction::Rejected,
                'actor_id' => $actor->id,
                'actor_role' => $actor->role,
                'approval_step_id' => $step->id,
                'from_status' => $fromStatus,
                'to_status' => $ticket->status,
                'reason' => $data->reason,
                'occurred_at' => now(),
            ]);

            $ticket->save();

            return [$ticket, $step];
        });

        event(new TicketRejected($ticket, $step, $actor, $data->reason));

        return $ticket;
    }
}
