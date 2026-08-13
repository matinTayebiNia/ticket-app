<?php

declare(strict_types=1);

namespace Tests\Unit\Ticketing;

use Modules\Ticketing\Domain\StateMachine\ApprovalChain;
use PHPUnit\Framework\TestCase;

/**
 * The Pending -> Dispatching guard: false while steps remain, true once the
 * pointer passes the last step. Pure — no database involved.
 */
final class ApprovalChainGuardTest extends TestCase
{
    public function test_guard_is_false_while_steps_remain(): void
    {
        $chain = new ApprovalChain;

        $this->assertFalse($chain->isFullyApproved(currentStepOrder: 1, maxStepOrder: 2));
        $this->assertFalse($chain->isFullyApproved(currentStepOrder: 2, maxStepOrder: 2));
    }

    public function test_guard_is_true_once_pointer_passes_the_last_step(): void
    {
        $chain = new ApprovalChain;

        $this->assertTrue($chain->isFullyApproved(currentStepOrder: 3, maxStepOrder: 2));
    }

    public function test_guard_extends_transparently_when_a_third_level_is_added(): void
    {
        $chain = new ApprovalChain;

        // Adding a level 3 row only raises maxStepOrder — no code change here.
        $this->assertFalse($chain->isFullyApproved(currentStepOrder: 3, maxStepOrder: 3));
        $this->assertTrue($chain->isFullyApproved(currentStepOrder: 4, maxStepOrder: 3));
    }
}
