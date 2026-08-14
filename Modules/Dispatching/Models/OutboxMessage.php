<?php

declare(strict_types=1);

namespace Modules\Dispatching\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Modules\Dispatching\Database\Factories\OutboxMessageFactory;
use Modules\Dispatching\Domain\Enums\OutboxMessageStatus;

/**
 * @property int $id
 * @property string $idempotency_key
 * @property string $target
 * @property array $payload
 * @property OutboxMessageStatus $status
 * @property int $attempt_count
 * @property Carbon|null $next_attempt_at
 * @property string|null $last_error
 * @property string|null $reference_type
 * @property string|null $reference_id
 */
class OutboxMessage extends Model
{
    use HasFactory;

    // status/attempt_count/next_attempt_at/last_error are guarded: every
    // change goes through AttemptDeliveryAction, never mass assignment.
    protected $guarded = [
        'id',
        'status',
        'attempt_count',
        'next_attempt_at',
        'last_error',
        'created_at',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'status' => OutboxMessageStatus::class,
            'attempt_count' => 'integer',
            'next_attempt_at' => 'datetime',
        ];
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(OutboxAttempt::class)->orderBy('attempt_number');
    }

    protected static function newFactory(): OutboxMessageFactory
    {
        return OutboxMessageFactory::new();
    }
}
