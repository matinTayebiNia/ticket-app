<?php

declare(strict_types=1);

namespace Modules\Dispatching\Application\Actions;

use Illuminate\Database\UniqueConstraintViolationException;
use Modules\Dispatching\Domain\Contracts\OutboxRepositoryInterface;
use Modules\Dispatching\Jobs\DeliverOutboxMessage;
use Modules\Dispatching\Models\OutboxMessage;

/**
 * Accepts an opaque payload and a caller-chosen idempotency key — this
 * module decides the target (its own configured endpoint), the caller
 * never does. Same idempotency_key always returns the existing message.
 */
final class QueueMessageAction
{
    public function __construct(
        private readonly OutboxRepositoryInterface $outbox,
    ) {}

    public function handle(
        string $idempotencyKey,
        array $payload,
        ?string $referenceType = null,
        ?string $referenceId = null,
    ): OutboxMessage {
        $existing = $this->outbox->findByIdempotencyKey($idempotencyKey);
        if ($existing !== null) {
            return $existing;
        }

        try {
            $message = $this->outbox->create(
                idempotencyKey: $idempotencyKey,
                target: (string) config('dispatching.mock_service_url'),
                payload: $payload,
                referenceType: $referenceType,
                referenceId: $referenceId,
            );
        } catch (UniqueConstraintViolationException) {
            // Two callers raced past the findByIdempotencyKey check; the
            // unique index is the real guard, this just recovers gracefully.
            return $this->outbox->findByIdempotencyKey($idempotencyKey);
        }

        DeliverOutboxMessage::dispatch($message->id);

        return $message;
    }
}
