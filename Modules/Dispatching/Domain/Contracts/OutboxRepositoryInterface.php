<?php

declare(strict_types=1);

namespace Modules\Dispatching\Domain\Contracts;

use Illuminate\Support\Collection;
use Modules\Dispatching\Models\OutboxMessage;

interface OutboxRepositoryInterface
{
    public function findByIdempotencyKey(string $idempotencyKey): ?OutboxMessage;

    public function create(
        string $idempotencyKey,
        string $target,
        array $payload,
        ?string $referenceType,
        ?string $referenceId,
    ): OutboxMessage;

    /**
     * Row-locks the message for the duration of the current transaction —
     * required before any delivery attempt (mirrors Ticketing's approach).
     */
    public function lockForUpdate(int $id): OutboxMessage;

    /**
     * The scheduler query: status = 'pending' and next_attempt_at <= now().
     *
     * @return Collection<int, OutboxMessage>
     */
    public function duePending(): Collection;
}
