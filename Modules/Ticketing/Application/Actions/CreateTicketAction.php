<?php

declare(strict_types=1);

namespace Modules\Ticketing\Application\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Ticketing\Application\DTOs\CreateTicketData;
use Modules\Ticketing\Domain\Contracts\TicketRepositoryInterface;
use Modules\Ticketing\Domain\Enums\TicketLogAction;
use Modules\Ticketing\Domain\Enums\TicketStatus;
use Modules\Ticketing\Domain\Events\TicketSubmitted;
use Modules\Ticketing\Models\Ticket;
use Modules\Ticketing\Models\TicketLog;

final class CreateTicketAction
{
    public function __construct(
        private readonly TicketRepositoryInterface $tickets,
    ) {}

    public function handle(User $user, CreateTicketData $data): Ticket
    {
        $ticket = DB::transaction(function () use ($user, $data): Ticket {
            $ticket = $this->tickets->create($user->id, $data->title, $data->description);

            // The file itself was already uploaded via the media service's
            // own endpoint; here we only attach the resulting uuid.
            $ticket->addOrReplaceMediaFile($data->attachmentUuid, Ticket::ATTACHMENT_COLLECTION);

            TicketLog::query()->create([
                'ticket_id' => $ticket->id,
                'sequence' => TicketLog::nextSequenceFor($ticket->id),
                'action' => TicketLogAction::Created,
                'actor_id' => $user->id,
                'actor_role' => $user->role,
                'to_status' => TicketStatus::Pending,
                'occurred_at' => now(),
            ]);

            return $ticket;
        });

        event(new TicketSubmitted($ticket));

        return $ticket;
    }
}
