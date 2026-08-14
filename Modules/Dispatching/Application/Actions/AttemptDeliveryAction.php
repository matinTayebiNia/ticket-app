<?php

declare(strict_types=1);

namespace Modules\Dispatching\Application\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Dispatching\Domain\Contracts\MessageTransportInterface;
use Modules\Dispatching\Domain\Contracts\OutboxRepositoryInterface;
use Modules\Dispatching\Domain\Enums\OutboxMessageStatus;
use Modules\Dispatching\Domain\Events\MessageDispatched;
use Modules\Dispatching\Domain\Events\MessageFailed;
use Modules\Dispatching\Domain\Exceptions\DeliveryFailedException;

final class AttemptDeliveryAction
{
    public function __construct(
        private readonly OutboxRepositoryInterface $outbox,
        private readonly MessageTransportInterface $transport,
    ) {}

    /**
     * @throws DeliveryFailedException to let the queued job's own
     *                                 $tries/backoff() react — the message
     *                                 row is already correctly updated by
     *                                 the time this throws.
     */
    public function handle(int $outboxMessageId): void
    {
        [$message, $delivered] = DB::transaction(function () use ($outboxMessageId) {
            $message = $this->outbox->lockForUpdate($outboxMessageId);

            // Already delivered by another worker (WithoutOverlapping should
            // prevent this, but the check is free and removes the race).
            if ($message->status === OutboxMessageStatus::Delivered) {
                return [$message, true];
            }

            $result = $this->transport->send($message);

            if ($result->successful) {
                $message->status = OutboxMessageStatus::Delivered;
                $message->save();

                return [$message, true];
            }

            $message->attempt_count++;
            $message->next_attempt_at = now()->addHour();
            $message->last_error = $result->errorMessage;
            $message->save();

            return [$message, false];
        });

        if ($delivered) {
            event(new MessageDispatched($message));

            return;
        }

        event(new MessageFailed($message));

        throw new DeliveryFailedException($message->last_error ?? 'Delivery failed');
    }
}
