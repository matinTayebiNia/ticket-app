<?php

declare(strict_types=1);

namespace Modules\Ticketing\Application\Actions;

use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Modules\Ticketing\Application\DTOs\BulkApprovalResult;
use Modules\Ticketing\Domain\Exceptions\InvalidTicketTransition;
use Modules\Ticketing\Domain\Exceptions\StepNotAssignableToActor;

/**
 * Reuses ApproveTicketAction's own eligibility check (role vs. current step)
 * instead of duplicating that conditional here — an ineligible ticket is
 * simply one ApproveTicketAction rejects, caught and reported as skipped.
 */
final class BulkApproveTicketsAction
{
    public function __construct(
        private readonly ApproveTicketAction $approveTicket,
    ) {}

    /**
     * @param  array<int>  $ticketIds
     */
    public function handle(array $ticketIds, User $actor): BulkApprovalResult
    {
        $approved = [];
        $skipped = [];

        foreach (array_unique($ticketIds) as $ticketId) {
            try {
                $this->approveTicket->handle($ticketId, $actor);
                $approved[] = $ticketId;
            } catch (StepNotAssignableToActor|InvalidTicketTransition|ModelNotFoundException) {
                $skipped[] = $ticketId;
            }
        }

        return new BulkApprovalResult($approved, $skipped);
    }
}
