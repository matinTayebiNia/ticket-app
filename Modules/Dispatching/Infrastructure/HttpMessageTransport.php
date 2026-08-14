<?php

declare(strict_types=1);

namespace Modules\Dispatching\Infrastructure;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\Dispatching\Domain\Contracts\MessageTransportInterface;
use Modules\Dispatching\Domain\ValueObjects\TransportResult;
use Modules\Dispatching\Models\OutboxMessage;

/**
 * Adapts the external HTTP contract (status codes, response bodies,
 * connection failures) to the domain port. Nothing outside this class
 * touches an HTTP client or a status code.
 */
final class HttpMessageTransport implements MessageTransportInterface
{
    public function send(OutboxMessage $message): TransportResult
    {
        $startedAt = microtime(true);

        try {
            $response = Http::withHeaders([
                'X-Mock-Token' => config('dispatching.mock_service_token'),
            ])
                ->timeout(10)
                ->post($message->target, $message->payload);

            return new TransportResult(
                successful: $response->successful(),
                statusCode: $response->status(),
                responseBody: Str::limit($response->body(), 1000),
                durationMs: $this->elapsedMs($startedAt),
                errorMessage: $response->successful() ? null : "HTTP {$response->status()}",
            );
        } catch (ConnectionException $exception) {
            // Distinct failure class per CLAUDE.md §18.8: the service being
            // entirely unreachable is not the same fact as a clean 5xx.
            return new TransportResult(
                successful: false,
                statusCode: null,
                responseBody: null,
                durationMs: $this->elapsedMs($startedAt),
                errorMessage: 'connection_error: '.$exception->getMessage(),
            );
        }
    }

    private function elapsedMs(float $startedAt): int
    {
        return (int) round((microtime(true) - $startedAt) * 1000);
    }
}
