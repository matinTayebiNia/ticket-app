<?php

declare(strict_types=1);

namespace Modules\Dispatching\Infrastructure\Persistence;

use Illuminate\Support\Collection;
use Modules\Dispatching\Domain\Contracts\OutboxRepositoryInterface;
use Modules\Dispatching\Domain\Enums\OutboxMessageStatus;
use Modules\Dispatching\Models\OutboxMessage;

final class EloquentOutboxRepository implements OutboxRepositoryInterface
{
    public function findByIdempotencyKey(string $idempotencyKey): ?OutboxMessage
    {
        return OutboxMessage::query()->where('idempotency_key', $idempotencyKey)->first();
    }

    public function create(
        string $idempotencyKey,
        string $target,
        array $payload,
        ?string $referenceType,
        ?string $referenceId,
    ): OutboxMessage {
        $message = new OutboxMessage;
        $message->idempotency_key = $idempotencyKey;
        $message->target = $target;
        $message->payload = $payload;
        $message->reference_type = $referenceType;
        $message->reference_id = $referenceId;
        $message->status = OutboxMessageStatus::Pending;
        $message->attempt_count = 0;
        $message->next_attempt_at = now();
        $message->save();

        return $message;
    }

    public function lockForUpdate(int $id): OutboxMessage
    {
        return OutboxMessage::query()->whereKey($id)->lockForUpdate()->firstOrFail();
    }

    public function duePending(): Collection
    {
        return OutboxMessage::query()
            ->where('status', OutboxMessageStatus::Pending)
            ->where('next_attempt_at', '<=', now())
            ->get();
    }
}
