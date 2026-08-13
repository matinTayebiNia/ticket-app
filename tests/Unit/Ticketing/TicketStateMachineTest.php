<?php

declare(strict_types=1);

namespace Tests\Unit\Ticketing;

use Modules\Ticketing\Domain\Enums\TicketStatus;
use Modules\Ticketing\Domain\Exceptions\InvalidTicketTransition;
use Modules\Ticketing\Domain\StateMachine\TicketStateMachine;
use Modules\Ticketing\Models\Ticket;
use PHPUnit\Framework\TestCase;

final class TicketStateMachineTest extends TestCase
{
    public function test_it_transitions_a_ticket_to_an_allowed_status(): void
    {
        $ticket = new Ticket;
        $ticket->status = TicketStatus::Pending;

        (new TicketStateMachine)->transition($ticket, TicketStatus::Dispatching);

        $this->assertSame(TicketStatus::Dispatching, $ticket->status);
    }

    public function test_it_throws_on_an_illegal_move(): void
    {
        $ticket = new Ticket;
        $ticket->status = TicketStatus::Pending;

        $this->expectException(InvalidTicketTransition::class);

        (new TicketStateMachine)->transition($ticket, TicketStatus::Dispatched);
    }

    public function test_it_never_mutates_status_when_the_move_is_illegal(): void
    {
        $ticket = new Ticket;
        $ticket->status = TicketStatus::Rejected;

        try {
            (new TicketStateMachine)->transition($ticket, TicketStatus::Dispatching);
        } catch (InvalidTicketTransition) {
            // expected
        }

        $this->assertSame(TicketStatus::Rejected, $ticket->status);
    }
}
