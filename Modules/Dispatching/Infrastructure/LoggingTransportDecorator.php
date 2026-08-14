<?php

declare(strict_types=1);

namespace Modules\Dispatching\Infrastructure;

use Modules\Dispatching\Domain\Contracts\MessageTransportInterface;
use Modules\Dispatching\Domain\ValueObjects\TransportResult;
use Modules\Dispatching\Models\OutboxAttempt;
use Modules\Dispatching\Models\OutboxMessage;

/**
 * Records an outbox_attempts row on every call — success or failure — as a
 * cross-cutting concern, so AttemptDeliveryAction stays free of persistence
 * code and no Log::info() calls are scattered through business logic.
 */
final class LoggingTransportDecorator implements MessageTransportInterface
{
    public function __construct(
        private readonly MessageTransportInterface $inner,
    ) {}

    public function send(OutboxMessage $message): TransportResult
    {
        $result = $this->inner->send($message);

        OutboxAttempt::query()->create([
            'outbox_message_id' => $message->id,
            'attempt_number' => $message->attempt_count + 1,
            'status_code' => $result->statusCode,
            'response_body' => $result->responseBody,
            'duration_ms' => $result->durationMs,
            'error_message' => $result->errorMessage,
            'attempted_at' => now(),
        ]);

        return $result;
    }
}
