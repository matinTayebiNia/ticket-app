<?php

declare(strict_types=1);

namespace Modules\Dispatching\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Modules\Dispatching\Application\Actions\AttemptDeliveryAction;

/**
 * The "self-heals" half of the retry strategy: a handful of in-process
 * retries via $tries/backoff(). The `outbox:retry-pending` scheduled
 * command is the other half — it catches whatever this job's own retry
 * chain didn't (a crashed worker, a lost queue message, retries exhausted).
 * WithoutOverlapping keyed by message id is what stops the two paths from
 * ever delivering the same message twice.
 */
final class DeliverOutboxMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public readonly int $outboxMessageId,
    ) {}

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [3600, 3600, 3600];
    }

    /**
     * @return array<int, WithoutOverlapping>
     */
    public function middleware(): array
    {
        return [(new WithoutOverlapping((string) $this->outboxMessageId))->releaseAfter(30)];
    }

    public function handle(AttemptDeliveryAction $action): void
    {
        $action->handle($this->outboxMessageId);
    }
}
