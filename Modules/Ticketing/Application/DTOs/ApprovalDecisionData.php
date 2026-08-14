<?php

declare(strict_types=1);

namespace Modules\Ticketing\Application\DTOs;

/**
 * Carries a rejection's mandatory reason. Approval needs no payload beyond
 * the actor, so this DTO is used by RejectTicketAction only.
 */
final readonly class ApprovalDecisionData
{
    public function __construct(
        public string $reason,
    ) {}
}
