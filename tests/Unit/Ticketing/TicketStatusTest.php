<?php

declare(strict_types=1);

namespace Tests\Unit\Ticketing;

use Modules\Ticketing\Domain\Enums\TicketStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TicketStatusTest extends TestCase
{
    /**
     * Full legal/illegal transition matrix per CLAUDE.md §4.1:
     * Pending -> Rejected, Pending -> Dispatching, Dispatching -> Dispatched,
     * Dispatching -> DispatchFailed, DispatchFailed -> Dispatching. Nothing else.
     */
    public static function transitionMatrix(): array
    {
        $all = TicketStatus::cases();
        $legal = [
            [TicketStatus::Pending, TicketStatus::Rejected],
            [TicketStatus::Pending, TicketStatus::Dispatching],
            [TicketStatus::Dispatching, TicketStatus::Dispatched],
            [TicketStatus::Dispatching, TicketStatus::DispatchFailed],
            [TicketStatus::DispatchFailed, TicketStatus::Dispatching],
        ];

        $cases = [];
        foreach ($all as $from) {
            foreach ($all as $to) {
                $isLegal = in_array([$from, $to], $legal, strict: false);
                $cases["{$from->value} -> {$to->value}"] = [$from, $to, $isLegal];
            }
        }

        return $cases;
    }

    #[DataProvider('transitionMatrix')]
    public function test_can_transition_to_matches_the_documented_matrix(
        TicketStatus $from,
        TicketStatus $to,
        bool $expectedLegal,
    ): void {
        $this->assertSame($expectedLegal, $from->canTransitionTo($to));
    }

    public function test_terminal_statuses(): void
    {
        $this->assertTrue(TicketStatus::Rejected->isTerminal());
        $this->assertTrue(TicketStatus::Dispatched->isTerminal());
        $this->assertFalse(TicketStatus::Pending->isTerminal());
        $this->assertFalse(TicketStatus::Dispatching->isTerminal());
        $this->assertFalse(TicketStatus::DispatchFailed->isTerminal());
    }

    public function test_labels_are_human_readable(): void
    {
        foreach (TicketStatus::cases() as $status) {
            $this->assertNotSame($status->value, $status->label());
        }
    }
}
