<?php

declare(strict_types=1);

namespace Modules\Ticketing\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\Ticketing\Domain\Enums\TicketLogAction;
use Modules\Ticketing\Domain\Enums\TicketStatus;
use Modules\Ticketing\Domain\Enums\UserRole;

/**
 * Append-only. Nothing in this codebase updates or soft-deletes a row here.
 *
 * @property int $id
 * @property int $ticket_id
 * @property int $sequence
 * @property TicketLogAction $action
 * @property int|null $actor_id
 * @property UserRole|null $actor_role
 * @property int|null $approval_step_id
 * @property TicketStatus|null $from_status
 * @property TicketStatus|null $to_status
 * @property string|null $reason
 * @property array|null $context
 * @property Carbon $occurred_at
 * @property string|null $approval_dedup_key
 */
class TicketLog extends Model
{
    // Every column here is written exclusively by Application/Actions with a
    // fully-controlled array — never a raw request — so nothing beyond the
    // framework columns needs guarding.
    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected function casts(): array
    {
        return [
            'action' => TicketLogAction::class,
            'actor_role' => UserRole::class,
            'from_status' => TicketStatus::class,
            'to_status' => TicketStatus::class,
            'context' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function approvalStep(): BelongsTo
    {
        return $this->belongsTo(ApprovalStep::class);
    }

    /**
     * Safe to call after the caller already holds the ticket's row lock
     * (every Action does) — that lock serialises writers, so no two callers
     * can compute the same next sequence concurrently.
     */
    public static function nextSequenceFor(int $ticketId): int
    {
        return (int) static::query()->where('ticket_id', $ticketId)->max('sequence') + 1;
    }
}
