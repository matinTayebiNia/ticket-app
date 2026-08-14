<?php

declare(strict_types=1);

namespace Modules\Dispatching\Console;

use Illuminate\Console\Command;
use Modules\Dispatching\Application\Actions\AttemptDeliveryAction;
use Throwable;

/**
 * Forces an immediate delivery attempt, bypassing next_attempt_at — removes
 * all friction from evaluating the retry mechanism without waiting an hour.
 */
final class DeliverOutboxMessageNow extends Command
{
    protected $signature = 'outbox:deliver-now {message : Outbox message ID}';

    protected $description = 'Force an immediate delivery attempt for a single outbox message';

    public function handle(AttemptDeliveryAction $action): int
    {
        $id = (int) $this->argument('message');

        try {
            $action->handle($id);
        } catch (Throwable $exception) {
            $this->error("Delivery attempt failed: {$exception->getMessage()}");

            return self::FAILURE;
        }

        $this->info("Outbox message {$id} delivered.");

        return self::SUCCESS;
    }
}
