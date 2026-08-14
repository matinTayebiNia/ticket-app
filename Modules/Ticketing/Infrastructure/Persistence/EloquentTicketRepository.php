<?php

declare(strict_types=1);

namespace Modules\Ticketing\Infrastructure\Persistence;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\Ticketing\Domain\Contracts\TicketRepositoryInterface;
use Modules\Ticketing\Domain\Enums\TicketStatus;
use Modules\Ticketing\Models\Ticket;

final class EloquentTicketRepository implements TicketRepositoryInterface
{
    public function findOrFail(int $id): Ticket
    {
        return Ticket::query()->findOrFail($id);
    }

    public function lockForUpdate(int $id): Ticket
    {
        return Ticket::query()->whereKey($id)->lockForUpdate()->firstOrFail();
    }

    public function create(int $userId, string $title, string $description): Ticket
    {
        $ticket = new Ticket;
        $ticket->user_id = $userId;
        $ticket->title = $title;
        $ticket->description = $description;
        $ticket->status = TicketStatus::Pending;
        $ticket->current_step_order = 1;
        $ticket->save();

        return $ticket;
    }

    public function paginateForUser(int $userId, ?TicketStatus $status, int $perPage): LengthAwarePaginator
    {
        return Ticket::query()
            ->forUser($userId)
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest('id')
            ->paginate($perPage);
    }

    public function paginateForStep(int $stepOrder, ?TicketStatus $status, int $perPage): LengthAwarePaginator
    {
        return Ticket::query()
            ->when(
                $status,
                fn ($query) => $query->where('status', $status)->where('current_step_order', $stepOrder),
                fn ($query) => $query->awaitingStep($stepOrder),
            )
            ->latest('id')
            ->paginate($perPage);
    }
}
