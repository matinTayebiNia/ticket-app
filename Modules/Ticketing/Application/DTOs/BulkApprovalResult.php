<?php

declare(strict_types=1);

namespace Modules\Ticketing\Application\DTOs;

/**
 * "3 of 10 were not eligible" — skipped tickets are reported, not silently
 * dropped and not treated as an error (CLAUDE.md §4.5).
 */
final readonly class BulkApprovalResult
{
    /**
     * @param  array<int>  $approvedTicketIds
     * @param  array<int>  $skippedTicketIds
     */
    public function __construct(
        public array $approvedTicketIds,
        public array $skippedTicketIds,
    ) {}
}
