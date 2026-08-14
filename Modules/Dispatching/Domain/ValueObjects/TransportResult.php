<?php

declare(strict_types=1);

namespace Modules\Dispatching\Domain\ValueObjects;

/**
 * What HttpMessageTransport adapts the raw HTTP response/exception into —
 * the domain never learns what a status code is.
 */
final readonly class TransportResult
{
    public function __construct(
        public bool $successful,
        public ?int $statusCode,
        public ?string $responseBody,
        public int $durationMs,
        public ?string $errorMessage = null,
    ) {}
}
