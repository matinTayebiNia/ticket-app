<?php

declare(strict_types=1);

namespace Modules\Ticketing\Domain\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\Ticketing\Domain\Enums\TicketStatus;
use Modules\Ticketing\Models\Ticket;

interface TicketRepositoryInterface
{
    public function findOrFail(int $id): Ticket;

    /**
     * Row-locks the ticket for the duration of the current transaction.
     * Required before any approve/reject decision — see CLAUDE.md §5.3.
     */
    public function lockForUpdate(int $id): Ticket;

    public function create(int $userId, string $title, string $description): Ticket;

    public function paginateForUser(int $userId, ?TicketStatus $status, int $perPage): LengthAwarePaginator;

    public function paginateForStep(int $stepOrder, ?TicketStatus $status, int $perPage): LengthAwarePaginator;
}
