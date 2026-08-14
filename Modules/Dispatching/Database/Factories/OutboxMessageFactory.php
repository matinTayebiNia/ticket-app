<?php

declare(strict_types=1);

namespace Modules\Dispatching\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Dispatching\Domain\Enums\OutboxMessageStatus;
use Modules\Dispatching\Models\OutboxMessage;

/**
 * @extends Factory<OutboxMessage>
 */
class OutboxMessageFactory extends Factory
{
    protected $model = OutboxMessage::class;

    public function definition(): array
    {
        return [
            'idempotency_key' => 'test:'.Str::uuid(),
            'target' => 'https://example.test/mock-external-service/deliver',
            'payload' => ['hello' => 'world'],
            'status' => OutboxMessageStatus::Pending,
            'attempt_count' => 0,
            'next_attempt_at' => now(),
            'reference_type' => 'test',
            'reference_id' => '1',
        ];
    }

    public function delivered(): static
    {
        return $this->state(fn () => ['status' => OutboxMessageStatus::Delivered]);
    }
}
