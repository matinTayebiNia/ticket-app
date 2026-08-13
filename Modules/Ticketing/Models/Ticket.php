<?php

declare(strict_types=1);

namespace Modules\Ticketing\Models;

use App\Contracts\HasMediaFiles;
use App\Models\User;
use App\Traits\InteractsWithMediaFiles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Ticketing\Database\Factories\TicketFactory;
use Modules\Ticketing\Domain\Enums\TicketStatus;

/**
 * @property int $id
 * @property int $user_id
 * @property string|null $tracking_code
 * @property string $title
 * @property string $description
 * @property TicketStatus $status
 * @property int $current_step_order
 * @property int|null $rejected_at_step_id
 */
class Ticket extends Model implements HasMediaFiles
{
    use HasFactory, InteractsWithMediaFiles;

    public const ATTACHMENT_COLLECTION = 'ticket_attachment';

    // status/current_step_order are guarded: every transition goes through
    // Modules\Ticketing\Domain\StateMachine\TicketStateMachine, never mass
    // assignment. tracking_code is guarded too: it's generated, never
    // client-supplied.
    protected $guarded = [
        'id',
        'status',
        'current_step_order',
        'rejected_at_step_id',
        'tracking_code',
        'created_at',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'current_step_order' => 'integer',
        ];
    }

    protected static function newFactory(): TicketFactory
    {
        return TicketFactory::new();
    }

    /**
     * A short, human-readable reference ("TCK-2026-0042") a support user can
     * quote on the phone — unrelated to current_step_order, the workflow
     * pointer. Derived from the auto-increment id, so it's assigned right
     * after insert rather than in a `creating` hook.
     */
    protected static function booted(): void
    {
        static::created(function (self $ticket) {
            if ($ticket->tracking_code === null) {
                $ticket->forceFill([
                    'tracking_code' => sprintf('TCK-%d-%04d', now()->year, $ticket->id),
                ])->saveQuietly();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(TicketLog::class)->orderBy('sequence');
    }

    public function rejectedAtStep(): BelongsTo
    {
        return $this->belongsTo(ApprovalStep::class, 'rejected_at_step_id');
    }

    public function currentStep(): BelongsTo
    {
        return $this->belongsTo(ApprovalStep::class, 'current_step_order', 'order');
    }

    public function scopeForUser(Builder $query, int $userId): void
    {
        $query->where('user_id', $userId);
    }

    public function scopeAwaitingStep(Builder $query, int $stepOrder): void
    {
        $query->where('status', TicketStatus::Pending)
            ->where('current_step_order', $stepOrder);
    }

    public function registerMediaFileCollections(): void
    {
        self::addMediaFileCollection(self::ATTACHMENT_COLLECTION)->singleFile();
    }
}
