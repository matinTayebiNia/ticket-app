<?php

declare(strict_types=1);

namespace Modules\Dispatching\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Append-only. Written exclusively by LoggingTransportDecorator.
 *
 * @property int $id
 * @property int $outbox_message_id
 * @property int $attempt_number
 * @property int|null $status_code
 * @property string|null $response_body
 * @property int|null $duration_ms
 * @property string|null $error_message
 * @property Carbon $attempted_at
 */
class OutboxAttempt extends Model
{
    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer',
            'status_code' => 'integer',
            'duration_ms' => 'integer',
            'attempted_at' => 'datetime',
        ];
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(OutboxMessage::class, 'outbox_message_id');
    }
}
