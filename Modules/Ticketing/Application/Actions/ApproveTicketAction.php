<?php

declare(strict_types=1);

namespace Modules\Ticketing\Application\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Ticketing\Domain\Contracts\TicketRepositoryInterface;
use Modules\Ticketing\Domain\Enums\TicketLogAction;
use Modules\Ticketing\Domain\Enums\TicketStatus;
use Modules\Ticketing\Domain\Events\TicketApproved;
use Modules\Ticketing\Domain\Events\TicketFullyApproved;
use Modules\Ticketing\Domain\Exceptions\InvalidTicketTransition;
use Modules\Ticketing\Domain\Exceptions\StepNotAssignableToActor;
use Modules\Ticketing\Domain\StateMachine\ApprovalChain;
use Modules\Ticketing\Domain\StateMachine\TicketStateMachine;
use Modules\Ticketing\Models\ApprovalStep;
use Modules\Ticketing\Models\Ticket;
use Modules\Ticketing\Models\TicketLog;

/**
 * Approves. Nothing else — it does not notify or dispatch; it raises events
 * and lets listeners (Modules\Ticketing\Listeners, HandOffToDispatch) react.
 */
final class ApproveTicketAction
{
    public function __construct(
        private readonly TicketRepositoryInterface $tickets,
        private readonly ApprovalChain $chain,
        private readonly TicketStateMachine $stateMachine,
    ) {}

    /**
     * @throws StepNotAssignableToActor
     */
    public function handle(int $ticketId, User $actor): Ticket
    {
        /** @var array{0: Ticket, 1: ApprovalStep, 2: bool} $result */
        $result = DB::transaction(function () use ($ticketId, $actor) {
            $ticket = $this->tickets->lockForUpdate($ticketId);
            $step = $this->chain->currentStep($ticket);

            // No step at this order means the chain is already exhausted for
            // this ticket (fully approved or past it) — not a valid target
            // for a further approval.
            if ($step === null) {
                throw InvalidTicketTransition::fromTo($ticket->status, TicketStatus::Dispatching);
            }

            $this->chain->assertAssignable($step, $actor->role);

            $fromStatus = $ticket->status;
            $ticket->current_step_order++;

            $fullyApproved = $this->chain->isFullyApproved($ticket->current_step_order, ApprovalStep::maxOrder());
            if ($fullyApproved) {
                $this->stateMachine->transition($ticket, TicketStatus::Dispatching);
            }

            TicketLog::query()->create([
                'ticket_id' => $ticket->id,
                'sequence' => TicketLog::nextSequenceFor($ticket->id),
                'action' => TicketLogAction::Approved,
                'actor_id' => $actor->id,
                'actor_role' => $actor->role,
                'approval_step_id' => $step->id,
                'from_status' => $fromStatus,
                'to_status' => $ticket->status,
                'occurred_at' => now(),
                'approval_dedup_key' => "{$ticket->id}:{$step->id}",
            ]);

            $ticket->save();

            return [$ticket, $step, $fullyApproved];
        });

        [$ticket, $step, $fullyApproved] = $result;

        event(new TicketApproved($ticket, $step, $actor));

        if ($fullyApproved) {
            event(new TicketFullyApproved($ticket));
        }

        return $ticket;
    }
}
