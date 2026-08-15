<?php

declare(strict_types=1);

namespace Modules\Ticketing\Http\Resources;

use App\Http\Resources\Api\V1\MediaFile\MediaFileResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Ticketing\Domain\Enums\TicketStatus;
use Modules\Ticketing\Models\ApprovalStep;
use Modules\Ticketing\Models\Ticket;

/**
 * @mixin Ticket
 */
final class TicketResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tracking_code' => $this->tracking_code,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status->value,
            // status.label() + currentStep.name — the presentation layer
            // composes the informative label, the database stays a plain enum.
            'display_status' => $this->displayStatus(),
            'current_step_order' => $this->current_step_order,
            'rejected_at_step_name' => $this->whenLoaded(
                'rejectedAtStep',
                fn () => $this->rejectedAtStep?->name,
            ),
            // The media service's own resource, including a short-lived
            // signed download/preview link (MediaFileController::download,
            // IP+user-agent bound, no session required). Authorisation
            // happens at exposure time, not download time: this field only
            // ever reaches a client that TicketPolicy::view() already let
            // read the ticket — an intruder never sees the link to begin with.
            'attachment' => $this->whenLoaded('mediaFiles', function () {
                $mediaFile = $this->getSingleMediaFile(Ticket::ATTACHMENT_COLLECTION);

                return $mediaFile !== null ? MediaFileResource::make($mediaFile) : null;
            }),
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
            ]),
            // Detail-only fields (gated on 'logs' being eager-loaded, which
            // only the show() endpoint does — avoids an extra policy check +
            // approval_steps query per row on the paginated list endpoint).
            'current_step_name' => $this->whenLoaded('logs', fn () => $this->currentStepName()),
            'can_decide' => $this->whenLoaded('logs', fn () => $request->user()?->can('decide', $this->resource) ?? false),
            'approval_chain' => $this->whenLoaded('logs', fn () => $this->buildApprovalChain()),
            'logs' => TicketLogResource::collection($this->whenLoaded('logs')),
            'created_at' => $this->created_at->toDateTimeString(),
        ];
    }

    private function displayStatus(): string
    {
        $stepName = $this->relationLoaded('currentStep') ? $this->currentStep?->name : null;

        return $stepName !== null
            ? "{$this->status->label()} — {$stepName}"
            : $this->status->label();
    }

    private function currentStepName(): ?string
    {
        return $this->relationLoaded('currentStep') ? $this->currentStep?->name : null;
    }

    /**
     * @return array<int, array{order: int, name: string, state: string}>
     */
    private function buildApprovalChain(): array
    {
        $rejectedStepOrder = $this->relationLoaded('rejectedAtStep') ? $this->rejectedAtStep?->order : null;

        return ApprovalStep::query()->ordered()->get()->map(function (ApprovalStep $step) use ($rejectedStepOrder) {
            $state = match (true) {
                $this->status === TicketStatus::Rejected && $rejectedStepOrder === $step->order => 'rejected',
                $this->status === TicketStatus::Rejected && $rejectedStepOrder !== null && $step->order < $rejectedStepOrder => 'done',
                $this->status === TicketStatus::Rejected => 'upcoming',
                $step->order < $this->current_step_order => 'done',
                $step->order === $this->current_step_order && $this->status === TicketStatus::Pending => 'current',
                $step->order === $this->current_step_order => 'done',
                default => 'upcoming',
            };

            return ['order' => $step->order, 'name' => $step->name, 'state' => $state];
        })->all();
    }
}
