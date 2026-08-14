<?php

declare(strict_types=1);

namespace Modules\Dispatching\Infrastructure;

use Modules\Dispatching\Domain\Contracts\MessageTransportInterface;
use Modules\Dispatching\Domain\ValueObjects\TransportResult;
use Modules\Dispatching\Models\OutboxMessage;

/**
 * Substitutable for HttpMessageTransport everywhere, including its
 * exception-free contract — tests configure the outcome instead of hitting
 * the network.
 */
final class FakeMessageTransport implements MessageTransportInterface
{
    /** @var array<int, TransportResult> */
    private array $queuedResults = [];

    private bool $defaultSuccess = true;

    /** @var array<int, OutboxMessage> */
    public array $sent = [];

    public function alwaysSucceeds(): static
    {
        $this->defaultSuccess = true;

        return $this;
    }

    public function alwaysFails(): static
    {
        $this->defaultSuccess = false;

        return $this;
    }

    public function queueResult(TransportResult $result): static
    {
        $this->queuedResults[] = $result;

        return $this;
    }

    public function send(OutboxMessage $message): TransportResult
    {
        $this->sent[] = $message;

        if ($this->queuedResults !== []) {
            return array_shift($this->queuedResults);
        }

        return $this->defaultSuccess
            ? new TransportResult(successful: true, statusCode: 200, responseBody: 'OK', durationMs: 5)
            : new TransportResult(successful: false, statusCode: 500, responseBody: 'Internal Server Error', durationMs: 5, errorMessage: 'HTTP 500');
    }
}
