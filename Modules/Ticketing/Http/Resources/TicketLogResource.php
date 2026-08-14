<?php

declare(strict_types=1);

namespace Modules\Ticketing\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Ticketing\Models\TicketLog;

/**
 * @mixin TicketLog
 */
final class TicketLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sequence' => $this->sequence,
            'action' => $this->action->value,
            'actor_name' => $this->whenLoaded('actor', fn () => $this->actor?->name),
            'actor_role' => $this->actor_role?->value,
            'step_name' => $this->whenLoaded('approvalStep', fn () => $this->approvalStep?->name),
            'from_status' => $this->from_status?->value,
            'to_status' => $this->to_status?->value,
            'reason' => $this->reason,
            'occurred_at' => $this->occurred_at->toDateTimeString(),
        ];
    }
}
