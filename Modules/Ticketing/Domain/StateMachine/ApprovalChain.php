<?php

declare(strict_types=1);

namespace Modules\Ticketing\Domain\StateMachine;

use Modules\Ticketing\Domain\Enums\UserRole;
use Modules\Ticketing\Domain\Exceptions\StepNotAssignableToActor;
use Modules\Ticketing\Models\ApprovalStep;
use Modules\Ticketing\Models\Ticket;

/**
 * Guards the Pending -> Dispatching transition and resolves "who may act
 * next". The chain length is data (approval_steps rows) — this class never
 * hard-codes a level count.
 */
final class ApprovalChain
{
    public function currentStep(Ticket $ticket): ?ApprovalStep
    {
        return ApprovalStep::query()
            ->where('order', $ticket->current_step_order)
            ->first();
    }

    /**
     * True once the pointer has advanced past the last configured step —
     * the guard for Pending -> Dispatching. False while steps remain.
     *
     * Takes primitives rather than querying ApprovalStep::maxOrder() itself
     * so the guard is unit-testable without a database.
     */
    public function isFullyApproved(int $currentStepOrder, int $maxStepOrder): bool
    {
        return $currentStepOrder > $maxStepOrder;
    }

    /**
     * @throws StepNotAssignableToActor
     */
    public function assertAssignable(ApprovalStep $step, UserRole $actorRole): void
    {
        if ($step->required_role !== $actorRole) {
            throw StepNotAssignableToActor::forRole($actorRole, $step->required_role);
        }
    }
}
