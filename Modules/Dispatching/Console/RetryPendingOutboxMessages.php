<?php

declare(strict_types=1);

namespace Modules\Dispatching\Console;

use Illuminate\Console\Command;
use Modules\Dispatching\Domain\Contracts\OutboxRepositoryInterface;
use Modules\Dispatching\Jobs\DeliverOutboxMessage;

/**
 * Runs hourly (see Modules\Dispatching\DispatchingServiceProvider). Re-queues
 * anything still pending past its next_attempt_at — the backstop for
 * whatever DeliverOutboxMessage's own $tries/backoff() didn't catch.
 */
final class RetryPendingOutboxMessages extends Command
{
    protected $signature = 'outbox:retry-pending';

    protected $description = 'Re-queue outbox messages that are pending and due for another delivery attempt';

    public function handle(OutboxRepositoryInterface $outbox): int
    {
        $due = $outbox->duePending();

        foreach ($due as $message) {
            DeliverOutboxMessage::dispatch($message->id);
        }

        $this->info("Re-queued {$due->count()} pending outbox message(s).");

        return self::SUCCESS;
    }
}
