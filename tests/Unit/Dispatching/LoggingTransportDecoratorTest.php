<?php

declare(strict_types=1);

namespace Tests\Unit\Dispatching;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Dispatching\Domain\ValueObjects\TransportResult;
use Modules\Dispatching\Infrastructure\FakeMessageTransport;
use Modules\Dispatching\Infrastructure\LoggingTransportDecorator;
use Modules\Dispatching\Models\OutboxAttempt;
use Modules\Dispatching\Models\OutboxMessage;
use Tests\TestCase;

/**
 * Records an attempt on both the success and failure paths, per CLAUDE.md
 * §11's explicit unit-test requirement. Needs a database (the whole point
 * is verifying persistence), so it rides on RefreshDatabase like the
 * scaffold's other "Unit" tests already do.
 */
final class LoggingTransportDecoratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_records_an_attempt_on_the_success_path(): void
    {
        $message = OutboxMessage::factory()->create();
        $fake = (new FakeMessageTransport)->queueResult(
            new TransportResult(successful: true, statusCode: 200, responseBody: 'OK', durationMs: 42),
        );
        $decorator = new LoggingTransportDecorator($fake);

        $result = $decorator->send($message);

        $this->assertTrue($result->successful);
        $this->assertSame(1, OutboxAttempt::query()->count());

        $attempt = OutboxAttempt::first();
        $this->assertSame($message->id, $attempt->outbox_message_id);
        $this->assertSame(1, $attempt->attempt_number);
        $this->assertSame(200, $attempt->status_code);
        $this->assertSame(42, $attempt->duration_ms);
        $this->assertNull($attempt->error_message);
    }

    public function test_it_records_an_attempt_on_the_failure_path(): void
    {
        $message = OutboxMessage::factory()->create(['attempt_count' => 2]);
        $fake = (new FakeMessageTransport)->queueResult(
            new TransportResult(successful: false, statusCode: 500, responseBody: 'Internal Server Error', durationMs: 17, errorMessage: 'HTTP 500'),
        );
        $decorator = new LoggingTransportDecorator($fake);

        $result = $decorator->send($message);

        $this->assertFalse($result->successful);
        $this->assertSame(1, OutboxAttempt::query()->count());

        $attempt = OutboxAttempt::first();
        // attempt_number reflects the message's attempt_count at call time,
        // not a fresh sequence per decorator instance.
        $this->assertSame(3, $attempt->attempt_number);
        $this->assertSame(500, $attempt->status_code);
        $this->assertSame('HTTP 500', $attempt->error_message);
    }

    public function test_it_returns_the_inner_transports_result_unchanged(): void
    {
        $message = OutboxMessage::factory()->create();
        $expected = new TransportResult(successful: true, statusCode: 201, responseBody: 'Created', durationMs: 9);
        $decorator = new LoggingTransportDecorator((new FakeMessageTransport)->queueResult($expected));

        $result = $decorator->send($message);

        $this->assertSame($expected, $result);
    }
}
